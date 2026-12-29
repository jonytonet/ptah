<?php

declare(strict_types=1);

namespace Ptah\Livewire\BaseCrud\Concerns;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Ptah\Contracts\BulkActionHandler;

/**
 * Handles bulk selection, bulk delete and custom bulk actions.
 */
trait HasCrudBulkActions
{
    // ── Selection ──────────────────────────────────────────────────────────────

    public function toggleSelectAll(): void
    {
        $this->selectAll = ! $this->selectAll;

        if ($this->selectAll) {
            $keyName = $this->resolveEloquentModel()?->getKeyName() ?? 'id';
            $this->selectedRows = $this->rows->pluck($keyName)->map(fn ($id) => (string) $id)->toArray();
        } else {
            $this->selectedRows = [];
        }
    }

    public function toggleSelectRow(int|string $id): void
    {
        $idStr = (string) $id;

        if (in_array($idStr, $this->selectedRows, true)) {
            $this->selectedRows = array_values(array_filter(
                $this->selectedRows,
                fn ($r) => $r !== $idStr
            ));
            $this->selectAll = false;
        } else {
            $this->selectedRows[] = $idStr;
        }
    }

    /** Most a "select all N results" may select (1.61.0): one bulk action, one request. */
    public const SELECT_ALL_MATCHING_CAP = 1000;

    /**
     * Selects every record of the current listing — all pages, same search,
     * filters and company scope (1.61.0). Marking the header only takes the
     * page; this takes the rest, up to SELECT_ALL_MATCHING_CAP. The ids come
     * from the server's own query, so every bulk action keeps working on
     * selectedRows as before.
     */
    public function selectAllMatching(): void
    {
        $model = $this->resolveEloquentModel();
        if (! $model) {
            return;
        }

        $keyName = $model->getKeyName();
        [$query] = $this->buildBaseQuery($model);
        $this->selectedRows = $query->limit(self::SELECT_ALL_MATCHING_CAP)
            ->pluck($model->qualifyColumn($keyName))
            ->map(fn ($id) => (string) $id)
            ->all();
        $this->selectAll = true;
    }

    public function clearSelection(): void
    {
        $this->selectedRows = [];
        $this->selectAll = false;
    }

    // ── Bulk delete ────────────────────────────────────────────────────────────

    public function bulkDelete(): void
    {
        if (empty($this->selectedRows) || $this->bulkActionInProgress) {
            return;
        }

        // Ptah permission check — fail-closed (see HasCrudForm::authorizeCrudAction).
        if (! $this->authorizeCrudAction('delete') || ! $this->crudConfigAllows('delete')) {
            return;
        }

        $this->runBulkDelete(force: false);
    }

    public function bulkRestore(): void
    {
        if (empty($this->selectedRows) || $this->bulkActionInProgress) {
            return;
        }

        // Ptah permission check — restore requires update permission (fail-closed).
        if (! $this->authorizeCrudAction('update') || ! $this->crudConfigAllows('restore')) {
            return;
        }

        $this->bulkActionInProgress = true;

        // withTrashed() is chained onto the SCOPED query (never a raw
        // newQuery()) so restoring a soft-deleted row still respects the
        // company / master-detail lock (IDOR guard).
        $query = $this->scopedQuery();

        if ($query) {
            // Match on the model's actual primary key, not a hardcoded 'id' —
            // same as bulkExport() (HasCrudExport.php).
            $keyName = $this->resolveEloquentModel()?->getKeyName() ?? 'id';

            DB::transaction(function () use ($query, $keyName) {
                $query->withTrashed()
                    ->whereIn($keyName, $this->selectedRows)
                    ->each(fn ($record) => $record->restore());
            });
            $this->cacheService->invalidateModel($this->model);
            $this->updateTrashedCount();
        }

        $restoredCount = count($this->selectedRows);
        $this->selectedRows = [];
        $this->selectAll = false;
        $this->bulkActionInProgress = false;

        $this->dispatch('ptah-toast', title: trans('ptah::ui.bulk_toast_restored', ['n' => $restoredCount]), color: 'success');
    }

    public function bulkForceDelete(): void
    {
        if (empty($this->selectedRows) || $this->bulkActionInProgress) {
            return;
        }

        // Ptah permission check — fail-closed (see HasCrudForm::authorizeCrudAction).
        if (! $this->authorizeCrudAction('delete') || ! $this->crudConfigAllows('delete')) {
            return;
        }

        $this->runBulkDelete(force: true);
    }

    /**
     * Deletes the selection one record at a time through attemptDelete(), so
     * each row answers to the same guards as a single delete. A refused row is
     * skipped — and stays selected — and the toast counts what really went,
     * instead of the size of the selection.
     */
    private function runBulkDelete(bool $force): void
    {
        $this->bulkActionInProgress = true;

        // Scoped by company / master-detail lock (scopedQuery()) so a
        // client-supplied id in selectedRows cannot delete a record outside the
        // current scope (IDOR) — same guard as the single-record deleteRecord().
        // withTrashed() for force delete: it also empties the trash.
        $query = $this->scopedQuery();
        $deleted = 0;
        $refused = [];

        if ($query) {
            // Match on the model's actual primary key, not a hardcoded 'id' —
            // same as bulkExport() (HasCrudExport.php) — so CRUDs with a
            // non-default key name are matched correctly.
            $keyName = $this->resolveEloquentModel()?->getKeyName() ?? 'id';

            // Exclusao definitiva so do que ja esta na lixeira: com withTrashed()
            // quem so podia mandar para a lixeira apagava para sempre linhas
            // ATIVAS, sem Desfazer (auditoria de 28/09/2026, 1.41.10).
            if ($force && method_exists($query->getModel(), 'bootSoftDeletes')) {
                $query->onlyTrashed();
            }

            // Uma transacao por registro, nao uma so: um registro barrado nao
            // pode desfazer os outros, nem envenenar a transacao dos seguintes.
            foreach ($query->whereIn($keyName, $this->selectedRows)->get() as $record) {
                $reason = DB::transaction(fn () => $this->attemptDelete($record, $force));

                if ($reason === null) {
                    $deleted++;
                } else {
                    $refused[(string) $record->getKey()] = $reason;
                }
            }

            if ($deleted > 0) {
                $this->cacheService->invalidateModel($this->model);
                $this->updateTrashedCount();
            }
        }

        $this->selectedRows = array_keys($refused);
        $this->selectAll = false;
        $this->bulkActionInProgress = false;

        if ($deleted > 0) {
            $this->dispatch('crud-bulk-deleted', model: $this->model, count: $deleted);
            $this->dispatch('ptah-toast',
                title: trans($force ? 'ptah::ui.bulk_toast_force_deleted' : 'ptah::ui.bulk_toast_deleted', ['n' => $deleted]),
                color: $force ? 'danger' : 'warn');
        }

        if ($refused !== []) {
            $reasons = array_count_values($refused);
            arsort($reasons);
            $this->dispatch('ptah-toast',
                title: trans('ptah::ui.bulk_toast_delete_refused', ['n' => count($refused), 'reason' => (string) array_key_first($reasons)])
                    .(count($reasons) > 1 ? ' '.trans('ptah::ui.bulk_toast_delete_refused_more', ['n' => count($reasons) - 1]) : ''),
                color: 'danger');
        }
    }

    // ── Custom bulk actions ────────────────────────────────────────────────────

    /**
     * The configured bulk actions this user may run on the current view.
     *
     * The bar never drew them (1.55.0): executeBulkAction() existed and no
     * button reached it. Not in the trash view, where the bar is restore and
     * permanent delete.
     *
     * @return list<array<string, mixed>>
     */
    protected function availableBulkActions(): array
    {
        if ($this->showTrashed) {
            return [];
        }

        return array_values(array_filter(
            (array) ($this->crudConfig['bulkActions'] ?? []),
            fn ($ba) => is_array($ba) && (string) ($ba['action'] ?? '') !== '' && $this->bulkActionAllowed($ba)
        ));
    }

    /**
     * Who may run one bulk action. Reading the screen is always required. An
     * action that names a `permission` (a Gate ability) is gated by it alone —
     * "activate in bulk" no longer needs the edit permission (1.55.0); without
     * one, it needs edit, as before, since a bulk action changes records.
     *
     * @param  array<string, mixed>  $ba
     */
    protected function bulkActionAllowed(array $ba): bool
    {
        if (! $this->authorizeCrudAction('read')) {
            return false;
        }

        $gate = $ba['permission'] ?? null;

        if (is_string($gate) && $gate !== '') {
            return Auth::check() && Gate::forUser(Auth::user())->allows($gate);
        }

        return $this->authorizeCrudAction('update') && $this->crudConfigAllows('update');
    }

    /**
     * Whether the row checkboxes are drawn: delete or restore in bulk, comparing
     * records, or any bulk action this user may run. They were tied to the delete permission
     * alone, so a screen whose only bulk action was "activate" had to allow
     * deleting to show them (1.55.0).
     *
     * @param  array<string, bool>  $effectivePerms
     */
    protected function canSelectRows(array $effectivePerms): bool
    {
        return ($effectivePerms['canDelete'] ?? false) || $this->availableBulkActions() !== [] || $this->compareEnabled();
    }

    /**
     * Executes a custom bulk action defined in crudConfig.
     * Config example: "bulkActions": [{"label": "Approve", "action": "approve", "method": "App\\Services\\ProductService@bulkApprove", "permission": "products.approve", "confirm": "Approve the selected?"}]
     */
    public function executeBulkAction(string $action): void
    {
        if (empty($this->selectedRows) || $this->bulkActionInProgress) {
            return;
        }

        $config = null;

        foreach ($this->availableBulkActions() as $ba) {
            if (($ba['action'] ?? '') === $action) {
                $config = $ba;
                break;
            }
        }

        // Fail-closed: an action that is not configured, or that this user may
        // not run (bulkActionAllowed — the same rule that draws the button).
        if (! $config) {
            return;
        }

        // The handler receives ids chosen by the CLIENT (selectedRows is a public
        // wire:model property), so they must be re-resolved through scopedQuery()
        // — company + master-detail lock — before leaving this component, exactly
        // like bulkDelete/bulkRestore/bulkForceDelete above. Otherwise a forged
        // selection reaches the configured service with out-of-scope ids.
        // 1.50.0: resolveEloquentModel(), not `new ($this->model)` — the model
        // key is usually "Product" / "Catalog/Product", not a class name, and
        // every bulk action died with "Class not found" on such a screen.
        $modelInstance = $this->resolveEloquentModel();
        if (! $modelInstance) {
            return;
        }
        $keyName = $modelInstance->getKeyName();
        $scopedIds = $this->scopedQuery()
            ?->whereIn($keyName, $this->selectedRows)
            ->pluck($keyName)
            ->all() ?? [];

        if (empty($scopedIds)) {
            return;
        }

        $this->bulkActionInProgress = true;

        // Dispatch event for host to handle, or call method via service
        $methodStr = $config['method'] ?? null;

        if ($methodStr && str_contains($methodStr, '@')) {
            [$class, $key] = explode('@', $methodStr, 2);

            try {
                // 1.49.0: only a class that opted in, and the part after `@` is a
                // KEY passed to it — never a name ptah calls. See BulkActionHandler.
                if (is_a($class, BulkActionHandler::class, true)) {
                    app($class)->handleBulkAction($scopedIds, $this->model, $key);
                } else {
                    Log::warning('Ptah bulk action: handler does not implement '.BulkActionHandler::class.' — not called (1.49.0).', ['action' => $action, 'class' => $class]);
                }
            } catch (\Throwable $e) {
                Log::error('Ptah bulk action failed', ['action' => $action, 'error' => $e->getMessage()]);
            }
        }

        // Os ids escopados, nao a selecao crua do cliente: um listener do host
        // recebia ids de outra empresa (1.41.10).
        $this->dispatch('crud-bulk-action', model: $this->model, action: $action, ids: $scopedIds);

        $this->selectedRows = [];
        $this->selectAll = false;
        $this->bulkActionInProgress = false;
        $this->cacheService->invalidateModel($this->model);
    }
}
