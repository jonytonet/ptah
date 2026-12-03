<?php

declare(strict_types=1);

namespace Ptah\Livewire\BaseCrud\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Ptah\Contracts\GuardsDeletion;
use Ptah\Exceptions\CrudHookAbort;
use Ptah\Support\ServerOnly;
use Ptah\Traits\HasAuditFields;

/**
 * Handles record deletion, restoration and soft-delete count.
 *
 * Every delete — single, bulk, force — goes through attemptDelete(), which
 * can say no: the model's GuardsDeletion reason, the `beforeDelete` hook, a
 * `deleting` event that returns false or throws. A refused delete reports its
 * reason and leaves nothing behind — no "Deleted" toast, no Undo, no
 * `crud-deleted`, no `deleted_by` on a row that is still active.
 */
trait HasCrudDeletion
{
    // ── Delete confirmation ──────────────────────────────────────────────────

    public function confirmDelete(int $id): void
    {
        // The same gate as deleteRecord(), BEFORE the dialog: a screen with
        // showDeleteButton false (or no delete permission) opened it on a
        // direct call and then refused silently (1.58.6).
        if (! $this->authorizeCrudAction('delete') || ! $this->crudConfigAllows('delete')) {
            $this->dispatch('ptah-toast', title: trans('ptah::ui.crud_permission_denied'), color: 'danger');

            return;
        }

        // Pergunta ao model ANTES da confirmacao: o usuario sabe o motivo na
        // hora, em vez de confirmar e ser recusado.
        $record = $this->scopedQuery()?->find($id);
        if ($record && ($reason = $this->deletionBlockedReason($record)) !== null) {
            $this->dispatch('ptah-toast', title: $reason, color: 'danger');

            return;
        }

        $this->deletingId = $id;
        $this->showDeleteConfirm = true;
    }

    public function cancelDelete(): void
    {
        $this->deletingId = null;
        $this->showDeleteConfirm = false;
    }

    public function deleteRecord(): void
    {
        if (! $this->deletingId) {
            return;
        }

        // Ptah permission check — fail-closed (see HasCrudForm::authorizeCrudAction).
        if (! $this->authorizeCrudAction('delete') || ! $this->crudConfigAllows('delete')) {
            $this->cancelDelete();
            $this->dispatch('ptah-toast', title: trans('ptah::ui.crud_permission_denied'), color: 'danger');

            return;
        }

        // Scoped by company / master-detail lock so a client-supplied id cannot
        // delete a record outside the current scope (IDOR).
        $record = $this->scopedQuery()?->find($this->deletingId);
        $this->cancelDelete();

        if (! $record) {
            return;
        }

        $refused = $this->attemptDelete($record);

        if ($refused !== null) {
            $this->dispatch('ptah-toast', title: $refused, color: 'danger');

            return;
        }

        $this->cacheService->invalidateModel($this->model);
        $this->updateTrashedCount();

        $this->dispatch('crud-deleted', model: $this->model);
        // Soft deletes are reversible: offer an inline Undo on the toast.
        $this->dispatch(
            'ptah-toast',
            title: trans('ptah::ui.toast_deleted'),
            // Excluiu como pedido: e um sucesso, nao um alerta (1.61.0).
            color: 'success',
            undoId: $this->usesSoftDeletes($record) ? $record->getKey() : null,
        );
    }

    /**
     * Deletes one record, or says why it did not. Null means deleted.
     */
    protected function attemptDelete(Model $record, bool $force = false): ?string
    {
        if (($reason = $this->deletionBlockedReason($record)) !== null) {
            return $reason;
        }

        try {
            // Um beforeDelete e uma barreira: qualquer falha dele barra a
            // exclusao (hookIsCritical), ao contrario dos hooks do save.
            $data = $record->attributesToArray();
            $this->executeDynamicHook('beforeDelete', $data, $record);

            $deleted = $force ? $record->forceDelete() : $record->delete();
        } catch (ValidationException $e) {
            return (string) (collect($e->errors())->flatten()->first() ?? $e->getMessage());
        } catch (CrudHookAbort $e) {
            // Lancada pelo hook: a mensagem dele e o motivo. Embrulhando outra
            // falha (hook quebrado), segue o caminho do erro abaixo.
            if ($e->getPrevious() === null) {
                return $e->getMessage();
            }

            return $this->deleteFailed($record, $e->getPrevious());
        } catch (\Throwable $e) {
            return $this->deleteFailed($record, $e);
        }

        // Um evento `deleting` que devolve false cancela a exclusao em silencio.
        if ($deleted === false || $deleted === null) {
            return trans('ptah::ui.crud_delete_not_done');
        }

        $this->stampDeletedBy($record, $force);

        $this->runAfterDelete($data, $record);

        return null;
    }

    /**
     * `afterDelete` (1.55.0) — cache invalidation, an audit line, a sync. The
     * record is already gone: a failure cannot undo it, so it is reported as a
     * warning and the delete still counts as done. Like the other after-hooks,
     * a failure is swallowed (and logged) unless the hook throws CrudHookAbort
     * or is declared critical.
     *
     * @param  array<string, mixed>  $data
     */
    protected function runAfterDelete(array $data, Model $record): void
    {
        try {
            $this->executeDynamicHook('afterDelete', $data, $record);
        } catch (ValidationException|CrudHookAbort $e) {
            $message = $e instanceof ValidationException
                ? (string) (collect($e->errors())->flatten()->first() ?? $e->getMessage())
                : $e->getMessage();

            $this->dispatch('ptah-toast', title: trans('ptah::ui.crud_hook_after_delete_failed', ['message' => $message]), color: 'warn');
        }
    }

    private function deleteFailed(Model $record, \Throwable $e): string
    {
        Log::warning('[BaseCrud] delete refused', [
            'model' => $this->model,
            'id' => $record->getKey(),
            'exception' => $e::class,
            'message' => $e->getMessage(),
        ]);

        // Erro de banco carrega SQL, tabela e valores (ex.: violacao de FK): so em debug.
        if ($e instanceof \PDOException && ! config('app.debug')) {
            return trans('ptah::ui.crud_delete_error_generic');
        }

        return trans('ptah::ui.crud_delete_refused', ['message' => $e->getMessage()]);
    }

    /**
     * The model's own reason not to be deleted (GuardsDeletion), if any.
     */
    protected function deletionBlockedReason(Model $record): ?string
    {
        if (! $record instanceof GuardsDeletion) {
            return null;
        }

        $reason = $record->deletionBlockedReason();

        return is_string($reason) && trim($reason) !== '' ? trim($reason) : null;
    }

    /**
     * deleted_by only once the soft delete happened — stamping it first left
     * an active row marked as deleted whenever the delete was refused.
     * HasAuditFields stamps it on its own `deleted` event.
     */
    private function stampDeletedBy(Model $record, bool $force): void
    {
        if ($force || ! Auth::id() || ! $this->usesSoftDeletes($record)
            || ! in_array('deleted_by', $record->getFillable(), true)
            || in_array(HasAuditFields::class, class_uses_recursive($record), true)) {
            return;
        }

        $record->deleted_by = Auth::id();
        $record->saveQuietly();
    }

    /**
     * Deleting on this screen can be undone (1.61.0): the model has
     * SoftDeletes, so the record goes to the deleted list and the toast offers
     * "Undo". The confirmation said "this cannot be undone" right before it.
     */
    #[ServerOnly]
    public function deleteIsUndoable(): bool
    {
        $model = $this->resolveEloquentModel();

        return $model !== null && $this->usesSoftDeletes($model);
    }

    private function usesSoftDeletes(Model $record): bool
    {
        return in_array(SoftDeletes::class, class_uses_recursive($record), true);
    }

    public function restoreRecord(int $id): void
    {
        // Ptah permission check — restore requires update permission (fail-closed).
        // Restaurar e `update` para o RBAC, mas `showTrashButton` +
        // `permissions.restore` para a config.
        if (! $this->authorizeCrudAction('update') || ! $this->crudConfigAllows('restore')) {
            return;
        }

        $modelInstance = $this->resolveEloquentModel();

        if (! $modelInstance) {
            return;
        }

        // Restore needs withTrashed(), so fetch first and apply the company /
        // master-detail scope to the loaded record (IDOR guard).
        $record = $modelInstance->newQuery()->withTrashed()->find($id);

        if ($record && $this->recordInScope($record) && method_exists($record, 'restore')) {
            $record->restore();
            // As the delete and the bulk restore do (1.67.6): a single restore
            // was the only one of the four that said nothing.
            $this->dispatch('ptah-toast', title: trans('ptah::ui.toast_restored'), color: 'success');
        }

        $this->dispatch('crud-restored', model: $this->model);
    }

    // ── Soft-delete toggle & count ───────────────────────────────────────────

    public function toggleTrashed(): void
    {
        if (! $this->showTrashed && ! $this->crudConfigAllows('restore')) {
            return;
        }

        $this->showTrashed = ! $this->showTrashed;
        $this->resetPage();
    }

    public function updateTrashedCount(): void
    {
        $modelInstance = $this->resolveEloquentModel();

        if (! $modelInstance) {
            return;
        }

        $usesSoftDeletes = in_array(SoftDeletes::class, class_uses_recursive($modelInstance));

        if (! $usesSoftDeletes) {
            $this->trashedCount = 0;

            return;
        }

        try {
            // Pelo escopo da tela: sem ele, o contador revelava quantos
            // excluidos as OUTRAS empresas tinham (1.41.11).
            $this->trashedCount = (int) ($this->scopedQuery()?->onlyTrashed()->count() ?? 0);
        } catch (\Throwable) {
            $this->trashedCount = 0;
        }
    }
}
