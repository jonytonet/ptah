<?php

declare(strict_types=1);

namespace Ptah\Livewire\BaseCrud\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PDOException;
use Ptah\Exceptions\CrudHookAbort;
use Ptah\Models\RecordHistory;
use Ptah\Support\CrudHookTarget;
use Ptah\Support\CrudPermission;
use Ptah\Support\ManyToMany;
use Ptah\Support\PtahMask;
use Ptah\Support\Repeater;
use Ptah\Support\RichText;
use Ptah\Support\Scalar;
use Ptah\Support\SearchDropdownMask;
use Ptah\Support\ServerOnly;
use Ptah\Support\UploadDisk;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;

/**
 * Handles CRUD form modal: open, edit, close and save.
 */
trait HasCrudForm
{
    // ── Form modal ─────────────────────────────────────────────────────────────

    /**
     * Resets the create form state — called by the Alpine "New" button, which
     * opens the modal on the client at once. The server confirms it open too
     * (1.61.0): closing and clicking "New" right away, the answer of the
     * close arrived after the click and shut the new form.
     */
    public function prepareCreate(): void
    {
        $this->showModal = true;
        $this->formData = [];
        $this->formErrors = [];
        $this->editingId = null;
        $this->sdSearches = [];
        $this->sdResults = [];
        $this->sdLabels = [];
        $this->imageUploads = [];
        $this->resetConflicts();
        $this->formInstanceKey = ($this->formInstanceKey + 1) % 999;

        // Uma chave por campo, na ordem do formulario (1.60.1). Vazio, o
        // formData ia ao navegador como array JSON `[]`; o Livewire funde a
        // resposta campo a campo so quando os dois lados sao objetos com as
        // mesmas chaves na mesma ordem — senao troca o objeto inteiro. Um campo
        // escolhido com outra requisicao em voo era apagado pela resposta dela
        // (yelll, varios selects escolhidos em sequencia). Null aqui e "nao
        // informado": save() nao grava esses campos num registro novo.
        foreach ($this->getFormCols() as $col) {
            $field = (string) ($col['colsNomeFisico'] ?? '');
            if ($field !== '' && ! str_contains($field, '.')) {
                $this->formData[$field] = null;
            }
        }

        // O padrao declarado na coluna. Era gravado pelo wizard e lido por
        // ninguem: o "Novo" abria vazio e, numa coluna NOT NULL sem default no
        // banco, salvar so com os obrigatorios dava erro SQL cru (achado #4).
        foreach ($this->getFormCols() as $col) {
            $field = (string) ($col['colsNomeFisico'] ?? '');
            $default = $col['colsDefaultValue'] ?? null;

            // A switch has no "not informed": without a declared default it
            // opened OFF and saved 0, even on a column whose DEFAULT is 1 —
            // a new category was born inactive and left every list filtered
            // by is_active = 1 (1.59.2, PetPlace). The column's own default
            // fills that gap; a declared colsDefaultValue still wins.
            if (($default === null || $default === '') && $field !== '' && $this->isBooleanToggle($col)) {
                $fromColumn = $this->columnDefault($field);
                if ($fromColumn !== null) {
                    $this->formData[$field] = self::defaultIsOn($fromColumn);
                }

                continue;
            }

            if ($field === '' || $default === null || $default === '') {
                continue;
            }

            $this->formData[$field] = ($col['colsTipo'] ?? '') === 'boolean'
                ? in_array(is_string($default) ? strtolower($default) : $default, [true, 1, '1', 'true', 's', 'sim', 'yes', 'on'], true)
                : $default;
        }

        $this->dispatch('ptah:form-ready');
        $this->announceFormDraft('new');
    }

    /**
     * Legacy alias — kept for backward compatibility.
     * Prefer the Alpine approach: @click="$wire.showModal = true; $wire.prepareCreate()"
     */
    public function openCreate(): void
    {
        $this->prepareCreate();
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        // Scoped by company / master-detail lock so a client-supplied id cannot
        // open a record outside the current scope (IDOR).
        $record = $this->scopedQuery()?->find($id);

        if (! $record) {
            return;
        }

        $this->editingId = $id;
        $this->formData = $this->formValuesFrom($record);
        $this->trackConflicts($record);

        $this->formErrors = [];
        $this->sdSearches = [];
        $this->sdResults = [];
        $this->imageUploads = [];
        $this->formInstanceKey = ($this->formInstanceKey + 1) % 999;

        // Pre-populate searchdropdown labels
        $this->preloadSdLabels($record);

        $this->showModal = true;
        $this->dispatch('ptah:form-ready');
        $this->announceFormDraft('edit');
    }

    /**
     * A record as the form shows it.
     *
     * @return array<string, mixed>
     */
    protected function formValuesFrom(Model $record): array
    {
        $before = $this->formData;

        // So o que a tela configurou: toArray() mandava ao navegador TODO
        // atributo nao-$hidden (custo, limite de credito...) de uma tela que
        // nem o mostra (auditoria de 28/09/2026, 1.41.10). Coluna de relacao
        // (`cliente.nome`) leva a relacao carregada, como antes.
        $configured = [$record->getKeyName() => true];
        foreach ($this->crudConfig['cols'] ?? [] as $col) {
            $field = (string) ($col['colsNomeFisico'] ?? '');
            if ($field !== '') {
                $configured[explode('.', $field)[0]] = true;
            }
        }
        $this->formData = array_intersect_key($record->toArray(), $configured);

        // formData is a public property (part of the Livewire payload sent
        // to the browser) — a denied column (see ColumnPermissionService)
        // must never reach it, even though it is not in getFormCols().
        foreach ($this->deniedColumns as $denied) {
            unset($this->formData[$denied]);
        }

        $this->temporalFormValues($record);
        $this->linkFormValues($record);
        $this->tidyFormData();

        // A password field opens EMPTY: the stored hash never goes to the
        // browser, and empty on save means "keep it" (1.48.0).
        foreach ($this->passwordFields() as $field) {
            $this->formData[$field] = '';
        }

        // A select over a boolean cast gets the option's string ('1'/'0'),
        // so the select marks it and save compares like for like (1.58.6).
        foreach ($this->crudConfig['cols'] ?? [] as $col) {
            $field = (string) ($col['colsNomeFisico'] ?? '');
            if (($col['colsTipo'] ?? '') === 'select' && is_bool($this->formData[$field] ?? null)) {
                $this->formData[$field] = Scalar::text($this->formData[$field]);
            }
        }

        $values = $this->formData;
        $this->formData = $before;

        return $values;
    }

    /**
     * Opens the create modal pre-filled with another record's savable fields
     * ("copy record"). Guarded/audit fields are never copied; saving creates
     * a brand-new row.
     */
    public function duplicateRecord(int $id): void
    {
        if (! $this->authorizeCrudAction('create') || ! $this->crudConfigAllows('create')) {
            return;
        }

        // Scoped find (company / master-detail lock) — see openEdit.
        $record = $this->scopedQuery()?->find($id);

        if (! $record) {
            return;
        }

        $this->formDraftSuppressed = true;
        $this->prepareCreate();
        $this->formDraftSuppressed = false;

        $savable = array_column($this->getFormCols(), 'colsNomeFisico');
        $data = array_intersect_key($record->toArray(), array_flip($savable));

        foreach ([...$this->guardedFormFields(), ...$this->passwordFields()] as $forbidden) {
            unset($data[$forbidden]);
        }

        $this->formData = $data;
        $this->temporalFormValues($record);
        $this->linkFormValues($record);
        $this->tidyFormData();
        $this->preloadSdLabels($record);
        $this->showModal = true;
        // Uma copia nao e o rascunho do "Novo": sem rascunho nesta abertura,
        // para nao restaurar por cima da copia nem gravar a copia como rascunho.
        $this->announceFormDraft('off');
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->editingId = null;
        $this->formData = [];
        $this->formErrors = [];
        $this->imageUploads = [];
        $this->resetConflicts();
    }

    public function save(): void
    {
        if ($this->creating) {
            return;
        }

        // Ptah permission check — fail-closed (anonymous users are denied when a
        // permissionIdentifier is configured and the module is active).
        if (! $this->authorizeCrudAction($this->editingId ? 'update' : 'create')
            || ! $this->crudConfigAllows($this->editingId ? 'update' : 'create')) {
            $this->formErrors['_general'] = trans('ptah::ui.crud_permission_denied');

            return;
        }

        $this->creating = true;
        $this->formErrors = [];
        $this->tidyFormData();

        // What another person changed since the form opened comes first: the
        // rules below must see the record as it will be (1.72.0).
        $current = $this->editingId ? $this->scopedQuery()?->find($this->editingId) : null;
        if ($this->editingId && $this->conflictCheckEnabled() && ! $this->reconcileForm($current)) {
            $this->creating = false;
            $this->dispatch('ptah:form-invalid');

            return;
        }

        // Rich validation via FormValidatorService (required, email, min, max, regex, CPF, etc.)
        $formCols = $this->getFormCols();

        // 1.48.0: an untouched switch is off, not "empty"; and on an edit an
        // empty password means "keep it", so it is not required there.
        foreach ($formCols as $i => $col) {
            $field = (string) ($col['colsNomeFisico'] ?? '');
            if ($this->isBooleanToggle($col) && in_array($this->formData[$field] ?? null, [null, ''], true)) {
                $this->formData[$field] = false;
            }
            if (($col['colsTipo'] ?? '') === 'password' && $this->editingId) {
                $formCols[$i]['colsRequired'] = false;
            }
        }

        // Build a validation copy where pending file-uploads satisfy the required check
        $formDataForValidation = $this->formData;
        foreach ($formCols as $col) {
            if (($col['colsTipo'] ?? '') !== 'image') {
                continue;
            }
            $imgField = $col['colsNomeFisico'] ?? null;
            $imgUpload = $imgField ? ($this->imageUploads[$imgField] ?? null) : null;
            if ($imgField && $imgUpload && is_object($imgUpload) && method_exists($imgUpload, 'store')
                && empty($this->formData[$imgField])) {
                $formDataForValidation[$imgField] = '__upload_pending__';
            }
        }

        $this->formErrors = $this->formValidator->validate($formDataForValidation, array_filter($formCols, static fn (array $col): bool => ! Repeater::is($col) && ! ManyToMany::is($col)));
        $this->formErrors = array_merge($this->formErrors, $this->linkErrors($formCols, $current));
        foreach (array_filter($formCols, Repeater::is(...)) as $col) {
            $field = (string) ($col['colsNomeFisico'] ?? '');
            $problem = Repeater::problem($col, Repeater::rows($col, $this->formData[$field] ?? null), $this->ptahBool($col['colsRequired'] ?? false));
            if ($problem !== null) {
                $this->formErrors[$field] = $problem;
            }
        }

        // Validate file size / type for each uploaded image
        $uploadErrors = $this->validateImageUploads($formCols);
        if (! empty($uploadErrors)) {
            $this->formErrors = array_merge($this->formErrors, $uploadErrors);
        }

        // Select: o valor precisa ser uma das opcoes. So era conferido com uma
        // regra `in:` explicita, e o formData e do cliente (1.41.11).
        foreach ($formCols as $col) {
            $field = (string) ($col['colsNomeFisico'] ?? '');
            $value = $this->formData[$field] ?? null;
            $options = $col['colsSelect'] ?? null;
            if (($col['colsTipo'] ?? '') !== 'select' || ! is_array($options) || $options === [] || $value === null || $value === '') {
                continue;
            }
            // Scalar::text: a boolean cast arrives as false, and (string) false
            // is '' — "Não" was refused as "not an option" (1.58.6).
            if (! in_array(Scalar::text($value), array_map([Scalar::class, 'text'], array_values($options)), true)) {
                $this->formErrors[$field] = trans('ptah::ui.sd_value_not_allowed');
            }
        }

        // Valor de searchdropdown escolhido pelo cliente: precisa ser um que o
        // dropdown ofereceria (mesma empresa, mesmos filtros). Num update, o
        // valor que o registro ja tinha segue valendo (1.41.7).
        foreach ($formCols as $col) {
            $field = (string) ($col['colsNomeFisico'] ?? '');
            $value = $this->formData[$field] ?? null;
            if (($col['colsTipo'] ?? '') !== 'searchdropdown' || $value === null || $value === '') {
                continue;
            }
            if ($current && (string) Scalar::of($current->getAttribute($field)) === (string) $value) {
                continue;
            }
            if (! $this->sdValueInScope($col, $value)) {
                $this->formErrors[$field] = trans('ptah::ui.sd_value_not_allowed');
            }
        }

        $typed = $this->typedFormValues($formCols);

        if (! empty($this->formErrors)) {
            $this->creating = false;
            $this->dispatch('ptah:form-invalid');

            return;
        }

        // Build data from only columns with colsGravar == 'S'
        $savableFields = array_column(array_filter($formCols, static fn (array $col): bool => ! ManyToMany::is($col)), 'colsNomeFisico');
        $data = array_intersect_key(array_replace($this->formData, $typed), array_flip($savableFields));

        // Num registro novo, null e o campo que ninguem preencheu (prepareCreate
        // cria a chave so para o formData ir como objeto, 1.60.1). Fora do
        // INSERT, como antes: vale o DEFAULT da coluna.
        if (! $this->editingId) {
            $data = array_filter($data, static fn (mixed $value): bool => $value !== null);
        }

        // Hard guard against mass assignment of sensitive/audit fields, regardless
        // of what the CRUD config marks as savable. These are set by the framework
        // or auditing logic, never by user-submitted form data.
        foreach ($this->guardedFormFields() as $forbidden) {
            unset($data[$forbidden]);
        }

        $data = $this->hashPasswords($data);

        // Apply mask transforms before persisting (money→float, CPF→digits, etc.)
        $data = $this->applyMaskTransforms($data, $formCols);

        // Process file uploads — stores files and injects paths into $data
        $this->processImageUploads($data, $formCols);

        try {
            $modelInstance = $this->resolveEloquentModel();
            $fillable = $modelInstance->getFillable();
            $userId = Auth::id();
            $data = $this->blanksToNull($data, $modelInstance);
            foreach (array_filter($formCols, Repeater::is(...)) as $col) {
                $field = (string) ($col['colsNomeFisico'] ?? '');
                if (is_array($data[$field] ?? null)) {
                    $data[$field] = Repeater::stored($data[$field], $field, $modelInstance, $this->columnIsNullable($field) ?? true);
                }
            }

            if ($this->editingId) {
                // Re-scope: editingId is a public (client-settable) property, so an
                // update must not trust it — confine it to the tenant / lock scope.
                $record = $this->scopedQuery()?->find($this->editingId);
                if (! $record) {
                    $this->formErrors['_general'] = trans('ptah::ui.crud_permission_denied');
                    $this->creating = false;

                    return;
                }
                // Hook: permite mutação dos dados antes de atualizar
                $this->beforeUpdate($data, $record);
                // Execute dynamic lifecycle hook from config
                $this->executeDynamicHook('beforeUpdate', $data, $record);
                // Record who updated
                if ($userId && in_array('updated_by', $fillable, true)) {
                    $data['updated_by'] = $userId;
                }
                // Depois dos hooks: o formData pode trazer company_id ou a FK do
                // detalhe (se forem colunas do form) e movia o registro para outra
                // empresa ou outro pai (auditoria de 28/09/2026, 1.41.7).
                $data = $this->applyWriteScope($data, $modelInstance);
                // Once more, right before writing: the rules, the uploads and the
                // hooks above took time. What changed in between is not written.
                $merged = $this->formMerged;
                if ($this->conflictCheckEnabled() && ! $this->reconcileForm($this->scopedQuery()?->find($this->editingId))) {
                    $this->creating = false;
                    $this->dispatch('ptah:form-invalid');

                    return;
                }
                $this->writeWithLinks($record, $formCols, fn (): bool => $record->update(array_diff_key($data, array_diff_key($this->formMerged, $merged))));
                // Hook: ação após atualizar (pode retornar redirect)
                $redirect = $this->afterUpdate($record);
                // Execute dynamic lifecycle hook from config
                $this->executeDynamicHook('afterUpdate', $data, $record);
            } else {
                // Hook: permite mutação dos dados antes de criar
                $this->beforeCreate($data);
                // Execute dynamic lifecycle hook from config
                $this->executeDynamicHook('beforeCreate', $data);
                // Record who created
                if ($userId && in_array('created_by', $fillable, true)) {
                    $data['created_by'] = $userId;
                }
                if ($userId && in_array('updated_by', $fillable, true)) {
                    $data['updated_by'] = $userId;
                }
                $data = $this->applyWriteScope($data, $modelInstance);
                $record = $this->writeWithLinks(null, $formCols, static fn (): Model => $modelInstance->newQuery()->create($data));
                // Hook: ação após criar (pode retornar redirect)
                $redirect = $this->afterCreate($record);
                // Execute dynamic lifecycle hook from config
                $this->executeDynamicHook('afterCreate', $data, $record);
            }

            // Invalidate cache
            $this->cacheService->invalidateModel($this->model);

            $this->forgetFormDraftAfterSave();
            $this->dispatch('crud-saved', model: $this->model);
            $this->dispatch('ptah-toast', title: trans('ptah::ui.toast_saved'), color: 'success');
            $this->announceMerged();
            $this->closeModal();

            // Se o hook retornou um RedirectResponse, executa o redirect.
            // Precisa ser $this->redirect() (Livewire) — o helper global redirect()
            // aqui era descartado e a navegação nunca acontecia.
            if (isset($redirect) && $redirect instanceof RedirectResponse) {
                $this->creating = false;
                $this->redirect($redirect->getTargetUrl());

                return;
            }
        } catch (ValidationException $e) {
            // Vinda de um hook que valida. Devolvida ao Livewire ela ia para o
            // error bag, que o modal nao desenha — o modal so mostra
            // $formErrors, e o erro sumia (1.55.0). Cada mensagem vai para o
            // campo dela; uma chave que nao e campo do formulario vai para a
            // faixa geral, em vez de desaparecer.
            $this->formErrors = array_merge($this->formErrors, $this->hookValidationErrors($e));
        } catch (CrudHookAbort $e) {
            $this->formErrors['_general'] = trans(
                $e->persisted() ? 'ptah::ui.crud_hook_after_failed' : 'ptah::ui.crud_hook_aborted',
                ['message' => $e->getMessage()]
            );
        } catch (\Throwable $e) {
            // A NOT NULL column the screen does not mark as required: the
            // database refuses the row. That is a field left blank, not a
            // crash — it goes to that field, like colsRequired would (1.60.5).
            // Before, the person got raw SQL (debug) or "could not save".
            $blank = $this->notNullViolationField($e, $formCols);
            if ($blank !== null) {
                $this->formErrors[$blank['colsNomeFisico']] = trans('ptah::ui.validation_required', [
                    'label' => $blank['colsNomeLogico'] ?? $blank['colsNomeFisico'],
                ]);
            } else {
                report($e);
                $this->formErrors['_general'] = $this->saveErrorMessage($e);
            }
        }

        $this->creating = false;
        // Erro vindo do banco ou de um hook: o modal leva a pessoa ate ele (1.61.0).
        if (! empty($this->formErrors)) {
            $this->dispatch('ptah:form-invalid');
        }
    }

    /**
     * The form column a NOT NULL violation names, or null when the error is
     * something else or names a column the form does not show. Reads the
     * message of the three drivers ptah supports.
     *
     * @param  list<array<string, mixed>>  $formCols
     * @return array<string, mixed>|null
     */
    protected function notNullViolationField(\Throwable $e, array $formCols): ?array
    {
        if (! $e instanceof PDOException) {
            return null;
        }

        $message = $e->getMessage();
        $patterns = [
            '/NOT NULL constraint failed: (?:[\w"`]+\.)?["`]?(\w+)/i',     // SQLite
            "/Column '(\w+)' cannot be null/i",                           // MySQL 1048
            "/Field '(\w+)' doesn't have a default value/i",              // MySQL 1364
            '/null value in column "(\w+)"/i',                              // PostgreSQL
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $message, $m) === 1) {
                foreach ($formCols as $col) {
                    if (($col['colsNomeFisico'] ?? null) === $m[1]) {
                        return $col;
                    }
                }

                return null;
            }
        }

        return null;
    }

    /**
     * Saves the record and, on success, immediately reopens a blank create
     * form — for users registering several records in sequence.
     * Only meaningful on create; on edit it behaves exactly like save().
     */
    public function saveAndNew(): void
    {
        $wasEditing = (bool) $this->editingId;

        $this->save();

        if (empty($this->formErrors) && ! $wasEditing) {
            $this->prepareCreate();
            $this->showModal = true;
        }
    }

    // ── Lifecycle Hooks ────────────────────────────────────────────────────────

    /**
     * Chamado antes de inserir um novo registro.
     * Sobrescreva para mutate de $data ou disparar lógica pré-criação.
     *
     * @param  array<string, mixed>  $data  Dados do formulário (por referência)
     */
    protected function beforeCreate(array &$data): void {}

    /**
     * Chamado antes de atualizar um registro existente.
     * Sobrescreva para mutate de $data ou disparar lógica pré-atualização.
     *
     * @param  array<string, mixed>  $data  Dados do formulário (por referência)
     * @param  Model  $record  Registro que será atualizado
     */
    protected function beforeUpdate(array &$data, Model $record): void {}

    /**
     * Chamado após a criação bem-sucedida de um novo registro.
     * Retorne um RedirectResponse para redirecionar o usuário após o save.
     *
     * @param  Model  $record  Registro recém-criado
     * @return RedirectResponse|null
     */
    protected function afterCreate(Model $record): mixed
    {
        return null;
    }

    /**
     * Chamado após a atualização bem-sucedida de um registro existente.
     * Retorne um RedirectResponse para redirecionar o usuário após o save.
     *
     * @param  Model  $record  Registro atualizado
     * @return RedirectResponse|null
     */
    protected function afterUpdate(Model $record): mixed
    {
        return null;
    }

    /**
     * Executa lógica dinâmica definida no CrudConfig (lifecycle hooks).
     * Suporta duas sintaxes:
     * 1. Classe PHP (recomendado): @App\CrudHooks\ProductHooks::beforeCreate ou @ProductHooks::beforeCreate
     * 2. Expressão inline (Symfony ExpressionLanguage): merge(data, {'status': 'pending'})
     *
     * IMPORTANTE: hooks inline NÃO executam PHP arbitrário (sem eval()). São uma
     * única expressão segura avaliada via symfony/expression-language. A expressão
     * recebe as variáveis `data`, `record` e `user`, e — se retornar um array —
     * esse array substitui os dados do formulário. Funções seguras disponíveis:
     * merge(), now(), upper(), lower(), slug(), uuid(). Lógica complexa deve usar
     * hooks por classe.
     *
     * Com tratamento de erro robusto para não quebrar o save().
     *
     * @param  string  $hookName  Nome do hook: 'beforeCreate', 'afterCreate', 'beforeUpdate', 'afterUpdate'
     * @param  array  $data  Dados do formulário (referência mutável)
     * @param  Model|null  $record  Registro (para update hooks)
     */
    protected function executeDynamicHook(string $hookName, array &$data, ?Model $record = null): void
    {
        $declaration = $this->crudConfig['lifecycleHooks'][$hookName] ?? null;
        $hookCode = $this->hookHandler($declaration);

        if ($hookCode === null) {
            return;
        }

        try {
            // Detect syntax: @Class::method or @Class@method = class-based, otherwise = inline expression
            if (str_starts_with(trim($hookCode), '@')) {
                $this->executeClassBasedHook($hookCode, $hookName, $data, $record);
            } else {
                $this->executeInlineHook($hookCode, $hookName, $data, $record);
            }

        } catch (ValidationException $e) {
            // Laravel's canonical "reject this input", and the one exception
            // that swallowing can never be right for: a hook that validates
            // and is ignored lets the save proceed with the data it refused.
            // Propagated untouched so `save()` can hand it to Livewire, which
            // renders it as field errors like any other rule.
            $this->logHookFailure($hookName, $hookCode, $e);

            throw $e;
        } catch (\Throwable $e) {
            $this->logHookFailure($hookName, $hookCode, $e);

            // Swallowing is still the DEFAULT, and deliberately so: a hook
            // that sends a notification or writes an audit line must not take
            // the form down with it. But the same swallow applied to a hook
            // that is a BARRIER, and there the silence IS the defect — a
            // `beforeUpdate` guarding a password hash, or a `beforeCreate`
            // generating a temporary password, would fail and the row would be
            // written anyway, reporting success with only a log line.
            //
            // Two ways out, both explicit: the hook throws CrudHookAbort, or
            // the config declares the hook critical.
            if ($e instanceof CrudHookAbort || $this->hookIsCritical($hookName, $declaration)) {
                throw $this->asAbort($e, $hookName);
            }
        }
    }

    /**
     * The handler string of a hook declaration.
     *
     * A declaration is normally the code itself, as a string. The inline
     * object form — `{"handler": "@Class::method", "critical": true}` — is
     * tolerated because a host WILL write it after reading about criticality,
     * and an array reaching the editor's `public string` property is a
     * TypeError that takes the whole config modal down. Note that the visual
     * editor writes hooks back as plain strings, so `lifecycleHooksCritical`
     * is the form that survives a round trip through it.
     */
    private function hookHandler(mixed $declaration): ?string
    {
        if (is_array($declaration)) {
            $declaration = $declaration['handler'] ?? $declaration['code'] ?? null;
        }

        return is_string($declaration) && trim($declaration) !== '' ? $declaration : null;
    }

    /**
     * Must a failure of this hook abort the save?
     *
     * Declared in a SIBLING key rather than inside the hook value, because
     * `CrudConfig::buildConfigArray()` rebuilds `lifecycleHooks` wholesale on
     * every save from the visual editor (it merges what it did not build, so a
     * top-level key survives untouched while a nested one would be dropped):
     *
     *     "lifecycleHooksCritical": { "beforeCreate": true }
     *     "lifecycleHooksCritical": [ "beforeCreate" ]
     */
    private function hookIsCritical(string $hookName, mixed $declaration): bool
    {
        if (is_array($declaration) && array_key_exists('critical', $declaration)) {
            return (bool) $declaration['critical'];
        }

        // beforeDelete e barreira por natureza: se falhar, nao exclui (falhar
        // em excluir e seguro; excluir apesar da guarda quebrada, nao).
        $default = $hookName === 'beforeDelete';
        $critical = $this->crudConfig['lifecycleHooksCritical'] ?? [];

        if (! is_array($critical)) {
            return $default;
        }

        if (array_key_exists($hookName, $critical)) {
            return (bool) $critical[$hookName];
        }

        return in_array($hookName, $critical, true) || $default;
    }

    /**
     * The failure, as an abort that carries which half of the cycle it hit.
     *
     * `after*` hooks run once the row is committed, and there is no
     * transaction around the save — so the abort reports the failure but the
     * record stays. The user-facing message has to say so.
     */
    private function asAbort(\Throwable $e, string $hookName): CrudHookAbort
    {
        $persisted = str_starts_with($hookName, 'after');

        return $e instanceof CrudHookAbort
            ? $e->mergeContext(['hook' => $hookName, 'persisted' => $persisted])
            : CrudHookAbort::from($e, $hookName, $persisted);
    }

    /**
     * @param  string  $hookCode  the hook source, logged so a failure can be traced to what ran
     */
    private function logHookFailure(string $hookName, string $hookCode, \Throwable $e): void
    {
        Log::error(
            "[BaseCrud] Lifecycle hook '{$hookName}' failed for model {$this->model}",
            [
                'hook' => $hookName,
                'model' => $this->model,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
                'code' => $hookCode,
            ]
        );
    }

    /**
     * A hook's ValidationException as form errors: the first message of each
     * key on its field (`formData.email` and `email` alike), anything that is
     * not a field of the form in `_general`.
     *
     * @return array<string, string>
     */
    protected function hookValidationErrors(ValidationException $e): array
    {
        $fields = array_map(
            fn (array $col): string => (string) ($col['colsNomeFisico'] ?? ''),
            (array) ($this->crudConfig['cols'] ?? [])
        );
        $errors = [];
        $general = [];

        foreach ($e->errors() as $key => $messages) {
            $field = str_starts_with((string) $key, 'formData.') ? substr((string) $key, 9) : (string) $key;
            $message = (string) (is_array($messages) ? ($messages[0] ?? '') : $messages);

            if ($message === '') {
                continue;
            }

            if ($field !== '' && in_array($field, $fields, true)) {
                $errors[$field] ??= $message;
            } else {
                $general[] = $message;
            }
        }

        if ($general !== []) {
            $errors['_general'] = implode(' ', array_unique($general));
        }

        return $errors;
    }

    /**
     * Executa hook baseado em classe PHP.
     * Sintaxes suportadas:
     * - @App\CrudHooks\ProductHooks::methodName
     * - @App\CrudHooks\ProductHooks@methodName
     * - @ProductHooks::methodName (usa namespace default App\CrudHooks)
     * - @ProductHooks@methodName (usa namespace default App\CrudHooks)
     *
     * @throws \RuntimeException Se classe ou método não existir
     */
    protected function executeClassBasedHook(string $hookCode, string $hookName, array &$data, ?Model $record): void
    {
        // One rule with the doctor (1.50.0) — see CrudHookTarget.
        ['class' => $className, 'method' => $methodName, 'permitted' => $permitted, 'allowed' => $allowedNamespaces]
            = CrudHookTarget::resolve($hookCode, $hookName);

        if (! $permitted) {
            throw new \RuntimeException(
                "Hook class not allowed: {$className} — it must live under one of: ".implode(', ', $allowedNamespaces)
            );
        }

        // Validate class existence
        if (! class_exists($className)) {
            throw new \RuntimeException("Hook class not found: {$className}");
        }

        // Validate method existence
        if (! method_exists($className, $methodName)) {
            throw new \RuntimeException("Hook method not found: {$className}::{$methodName}");
        }

        // Through the container (1.55.0): it was `new`, so a hook could not
        // receive a service in its constructor and had to call app() inside.
        $hookInstance = app($className);
        $hookInstance->{$methodName}($data, $record, $this);
    }

    /**
     * Field-level onChange formula (ScriptCase-style calculated fields).
     *
     * When the column that just changed declares `colsOnChange`, the expression
     * is evaluated in the same closed sandbox used by inline lifecycle hooks
     * (variables: `data`, `value`; functions: merge/now/upper/lower/slug/uuid).
     * An array result replaces the form data — e.g. quantity recalculating a
     * total: merge(data, {'total': data['qty'] * data['price']}).
     *
     * Errors are logged and never break the form.
     */
    /**
     * What the user reads when saving failed with something that is not a
     * validation or a hook's own message. A database error carries the SQL,
     * table and column names and the values: it goes to the log (the caller
     * reports it), not to the screen — unless the app is in debug.
     */
    protected function saveErrorMessage(\Throwable $e): string
    {
        // PDOException covers Laravel's QueryException, which extends it.
        if ($e instanceof PDOException && ! config('app.debug')) {
            return trans('ptah::ui.crud_save_error_generic');
        }

        return trans('ptah::ui.crud_save_error', ['message' => $e->getMessage()]);
    }

    public function applyFieldOnChange(string $field): void
    {
        $col = $this->findColByField($field);
        $expr = $col['colsOnChange'] ?? null;

        if (empty($expr) || ! is_string($expr)) {
            return;
        }

        try {
            $el = new ExpressionLanguage;
            $this->registerHookFunctions($el);

            $result = $el->evaluate($expr, [
                'data' => $this->formData,
                'value' => $this->formData[$field] ?? null,
            ]);

            if (is_array($result)) {
                $this->formData = $result;
            }
        } catch (\Throwable $e) {
            Log::warning("[BaseCrud] onChange formula failed for field {$field}", [
                'model' => $this->model,
                'expression' => $expr,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Executa hook inline como uma expressão segura (symfony/expression-language).
     *
     * Diferente de eval(), NÃO executa PHP arbitrário: avalia uma única expressão
     * num sandbox que só conhece as variáveis e funções expostas explicitamente.
     * Isso elimina o risco de RCE caso a configuração do CRUD seja adulterada.
     *
     * Variáveis disponíveis: `data` (array do formulário), `record` (model|null),
     * `user` (usuário autenticado|null). Se a expressão retornar um array, ele
     * substitui os dados do formulário. Ex.: `merge(data, {'status': 'pending'})`.
     */
    protected function executeInlineHook(string $hookCode, string $hookName, array &$data, ?Model $record): void
    {
        $expression = new ExpressionLanguage;
        $this->registerHookFunctions($expression);

        // `record` e `user` entram como DADOS, nunca como objetos: o
        // ExpressionLanguage chama metodo de objeto, e o `__call` do Eloquent
        // repassa tudo ao query builder — `record.newQuery().update({...})`,
        // `record.getConnection().select(...)` e `user.forceFill({...}).save()`
        // rodavam SQL a partir da config (auditoria de 28/09/2026, 1.41.7).
        // Um stdClass so com os atributos mantem `record.campo` funcionando e
        // nao tem metodo nenhum para chamar.
        $result = $expression->evaluate($hookCode, [
            'data' => $data,
            'record' => self::expressionData($record?->attributesToArray()),
            'user' => self::expressionData(self::expressionUser()),
        ]);

        // Se a expressão retornar um array, ele passa a ser o novo conjunto de dados.
        if (is_array($result)) {
            $data = $result;
        }
    }

    /**
     * Attributes as a method-less object: `x.field` reads, `x.method()` has
     * nothing to call. Nested arrays stay arrays (read with `x.list['k']`).
     */
    private static function expressionData(?array $attributes): ?object
    {
        return $attributes === null ? null : (object) $attributes;
    }

    /**
     * The signed-in user as data — id, name and e-mail, never the model.
     *
     * @return array<string, mixed>|null
     */
    private static function expressionUser(): ?array
    {
        $user = Auth::user();

        if ($user === null) {
            return null;
        }

        return [
            'id' => $user->getAuthIdentifier(),
            'name' => $user->name ?? null,
            'email' => $user->email ?? null,
        ];
    }

    /**
     * Forces the screen's scope onto a write: the active company and every
     * locked filter (the master-detail FK among them). A record the screen can
     * only SEE inside that scope must not be WRITTEN outside it — the form data
     * is client-writable, and a scope column that is also a form field let a
     * save move the row to another company or another parent.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function applyWriteScope(array $data, Model $model): array
    {
        $companyField = (string) ($this->crudConfig['companyField'] ?? 'company_id');

        if ($this->companyFilter > 0 && Schema::hasColumn($model->getTable(), $companyField)) {
            $data[$companyField] = $this->companyFilter;
        }

        foreach ($this->lockedFilters as $column => $value) {
            if (is_scalar($value) || $value === null) {
                $data[(string) $column] = $value;
            }
        }

        return $data;
    }

    /**
     * Registra as funções seguras disponíveis nas expressões de hook inline.
     * Apenas estas funções podem ser chamadas — qualquer outra resulta em erro,
     * mantendo o sandbox fechado por padrão.
     */
    protected function registerHookFunctions(ExpressionLanguage $el): void
    {
        $el->register(
            'merge',
            fn (...$args) => sprintf('array_merge(%s)', implode(', ', $args)),
            fn (array $values, ...$arrays) => array_merge(...array_map(fn ($a) => (array) $a, $arrays)),
        );
        // Texto, nao Carbon: um objeto devolvido aqui teria os metodos dele
        // chamaveis pela expressao (inclusive estaticos como setTestNow()).
        $el->register('now', fn () => 'now()', fn () => now()->format('Y-m-d H:i:s'));
        $el->register('upper', fn ($s) => "mb_strtoupper({$s})", fn (array $v, $s) => mb_strtoupper((string) $s));
        $el->register('lower', fn ($s) => "mb_strtolower({$s})", fn (array $v, $s) => mb_strtolower((string) $s));
        $el->register('slug', fn ($s) => "Str::slug({$s})", fn (array $v, $s) => Str::slug((string) $s));
        $el->register('uuid', fn () => 'Str::uuid()', fn () => (string) Str::uuid());
    }

    // ── Helpers ────────────────────────────────────────────────────────────────

    /**
     * What the CRUD config itself allows, independently of the RBAC module.
     *
     * The config carries two kinds of access control of its own: the
     * `show*Button` flags, and Laravel Gate names in `permissions.create`,
     * `.edit`, `.delete`, `.export` and `.restore`. Until 1.34.8 only the
     * INTERFACE read them — `getEffectivePermissions()` hid the button — while
     * the actions consulted `ptah_can()` alone. A host that configured
     * `permissions.delete = 'delete-products'` or `showDeleteButton = false`,
     * and no `permissionIdentifier`, believed deletion was protected; a forged
     * `deleteRecord()` or `bulkForceDelete()` went through. `export` and
     * `restore` were written by the editor and read by nothing at all.
     *
     * One function now decides this part, and BOTH the interface and every
     * action call it, so the two cannot drift apart again.
     *
     * `$intent` is what the user is trying to do, which is finer than the RBAC
     * verb: restoring is `update` to `ptah_can()` but `showTrashButton` here,
     * exporting is `read` there and `permissions.export` here. It is a separate
     * method, not a new parameter on `authorizeCrudAction()`, because adding a
     * parameter to a protected method is a fatal error for any host subclass
     * that overrides it with the old signature.
     */
    protected function crudConfigAllows(string $intent): bool
    {
        $p = $this->crudConfig['permissions'] ?? [];

        [$flag, $gate] = match ($intent) {
            'create' => ['showCreateButton', 'create'],
            'update' => ['showEditButton', 'edit'],
            'delete' => ['showDeleteButton', 'delete'],
            'restore' => ['showTrashButton', 'restore'],
            'export' => [null, 'export'],
            'import' => [null, 'import'],
            'history' => [null, 'history'],
            'attachments' => [null, 'attachments'],
            default => [null, null],
        };

        if ($flag !== null && ! self::permissionFlagOn($p[$flag] ?? null)) {
            return false;
        }

        $gateName = $gate !== null ? ($p[$gate] ?? null) : null;

        if (is_string($gateName) && $gateName !== '') {
            return Auth::check() && Auth::user()->can($gateName);
        }

        return true;
    }

    /**
     * A `show*Button` flag, read strictly.
     *
     * Absent means on. Before 1.34.2, `ptah:config --permission=showX=false`
     * stored the STRING "false", and `(bool) "false"` is true in PHP — so rows
     * written then still carry a flag that says off and reads as on. Both the
     * interface and the actions now read it the same, correct way.
     */
    private static function permissionFlagOn(mixed $value): bool
    {
        if ($value === null) {
            return true;
        }

        if (is_bool($value)) {
            return $value;
        }

        return ! in_array(strtolower(trim((string) $value)), ['false', '0', 'no', 'off'], true);
    }

    /**
     * Centralised, fail-closed authorization for CRUD write actions
     * (create/update/delete/restore). Used by save() and the deletion concern.
     *
     * Rules:
     *  - Permissions module disabled → allowed (feature is off).
     *  - No permissionIdentifier configured → allowed (CRUD opts out of gating).
     *  - Identifier configured but no authenticated user → DENIED (fail-closed).
     *  - Otherwise → delegated to ptah_can().
     *
     * `permissionIdentifier` may itself be a QUALIFIED key
     * (`page::obj_key` / `page::section::obj_key`, see
     * `PermissionService::KEY_QUALIFIER`) — it passes through unchanged to
     * `ptah_can()`/`check()`, which already knows how to resolve it.
     */
    protected function authorizeCrudAction(string $action): bool
    {
        // ptah's ACL, or Laravel's Gate (ptah.permissions.driver, 1.56.0).
        if (! CrudPermission::active()) {
            return true;
        }

        $key = $this->crudConfig['permissions']['permissionIdentifier'] ?? null;

        if (! $key) {
            return true;
        }

        if (! Auth::check()) {
            return false;
        }

        return CrudPermission::allows((string) $key, $action);
    }

    /**
     * A field the person cleared arrives as '' — the inputs have no null. On a
     * nullable column that is what it means, and a strict MySQL refuses ''
     * for an integer or a timestamp (1.47.0, Engepecas: the optional branch
     * and the display window of an announcement could not be saved). Only
     * nullable columns, read from the schema; a NOT NULL text column keeps ''.
     * A schema that cannot be read changes nothing.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function blanksToNull(array $data, Model $model): array
    {
        $nullable = self::columnNullability($model);

        foreach ($data as $field => $value) {
            if ($value === '' && ($nullable[$field] ?? false)) {
                $data[$field] = null;
            }
        }

        return $data;
    }

    /**
     * Whether an emptied masked field saves null (1.59.2). `colsMaskEmpty`
     * decides when set — `null` or `zero` —; otherwise the column does: a
     * nullable column saves null (empty there means "not informed": no
     * free-delivery threshold, no discount cap, the product's general price),
     * a NOT NULL one keeps what the mask makes of it (0 for money), as before.
     * The money input follows the same answer: empty stays empty instead of
     * showing R$ 0,00.
     *
     * @param  array<string, mixed>  $col
     */
    protected function maskEmptyIsNull(array $col): bool
    {
        $choice = strtolower(trim(Scalar::text($col['colsMaskEmpty'] ?? '')));

        if ($choice === 'null') {
            return true;
        }
        if ($choice === 'zero') {
            return false;
        }

        $field = (string) ($col['colsNomeFisico'] ?? '');

        return $field !== '' && $this->columnIsNullable($field) === true;
    }

    /**
     * Is this column of the screen's table nullable? Null when the schema
     * cannot be read or has no such column.
     */
    /**
     * Whether the form marks this field with * (1.61.0): colsRequired, or a
     * NOT NULL column without a DEFAULT — the database refuses the row
     * without it, and the person only found out after saving. Only the mark:
     * validation still follows colsRequired, because a hook (beforeCreate) or
     * the company scope may fill such a column on save.
     *
     * @param  array<string, mixed>  $col
     */
    #[ServerOnly]
    public function fieldIsRequired(array $col): bool
    {
        if (in_array($col['colsRequired'] ?? false, [true, 'S', 1, '1'], true)) {
            return true;
        }

        $field = (string) ($col['colsNomeFisico'] ?? '');
        $tipo = (string) ($col['colsTipo'] ?? '');
        if ($field === '' || str_contains($field, '.') || in_array($tipo, ['image', 'password', 'boolean'], true)
            || in_array($field, $this->guardedFormFields(), true)) {
            return false;
        }

        return $this->columnIsNullable($field) === false && $this->columnDefault($field) === null;
    }

    protected function columnIsNullable(string $field): ?bool
    {
        $model = $this->resolveEloquentModel();

        return $model ? (self::columnNullability($model)[$field] ?? null) : null;
    }

    /** @return array<string, bool> column => nullable; [] when unreadable */
    private static function columnNullability(Model $model): array
    {
        return array_map(fn (array $column) => $column['nullable'], self::columnInfo($model));
    }

    /**
     * The DEFAULT the database declares for this column of the screen's
     * table, as the schema reports it (`1`, `'1'`, `true`, `'1'::integer`), or
     * null when there is none or the schema cannot be read.
     */
    protected function columnDefault(string $field): ?string
    {
        $model = $this->resolveEloquentModel();
        $default = $model ? (self::columnInfo($model)[$field]['default'] ?? null) : null;

        return is_scalar($default) ? (string) $default : null;
    }

    /** Whether a column default reads as "on" (`1`, `'1'`, `true`, `b'1'`, `'1'::integer`). */
    protected static function defaultIsOn(string $default): bool
    {
        $value = strtolower(trim($default));
        $value = preg_replace('/::[a-z ]+$/', '', $value) ?? $value;
        $value = trim($value, " ()'\"");
        $value = preg_replace("/^b'?/", '', $value) ?? $value;
        $value = trim($value, "'");

        return in_array($value, ['1', 'true', 't', 'y', 'yes', 'on', 's', 'sim'], true);
    }

    /** @return array<string, array{nullable: bool, default: mixed}> column => info; [] when unreadable */
    private static function columnInfo(Model $model): array
    {
        static $memo = [];

        $key = $model->getConnectionName().'|'.$model->getTable();
        if (! array_key_exists($key, $memo)) {
            $memo[$key] = [];
            try {
                foreach ($model->getConnection()->getSchemaBuilder()->getColumns($model->getTable()) as $column) {
                    $memo[$key][(string) $column['name']] = ['nullable' => (bool) $column['nullable'], 'default' => $column['default'] ?? null];
                }
            } catch (\Throwable) {
                $memo[$key] = [];
            }
        }

        return $memo[$key];
    }

    /**
     * `colsTipo: password` on save (1.48.0): empty → the field is left out
     * (keep the current one); filled → hashed. Hash::make, unless the model
     * casts the attribute `hashed` — then Laravel hashes it, and hashing here
     * too would store a hash of a hash. Never stored as typed.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function hashPasswords(array $data): array
    {
        $fields = $this->passwordFields();
        if ($fields === []) {
            return $data;
        }

        $casts = $this->resolveEloquentModel()?->getCasts() ?? [];
        foreach ($fields as $field) {
            if (! array_key_exists($field, $data)) {
                continue;
            }
            $value = $data[$field];
            if ($value === null || $value === '') {
                unset($data[$field]);
            } elseif (($casts[$field] ?? null) !== 'hashed') {
                $data[$field] = Hash::make((string) $value);
            }
        }

        return $data;
    }

    /**
     * Fields that must never be set from user-submitted form data, even if the
     * CRUD config marks them as savable. Primary keys, timestamps and audit
     * columns are managed by the framework / auditing layer.
     *
     * @return array<int, string>
     */
    protected function guardedFormFields(): array
    {
        return [
            'id',
            'created_at',
            'updated_at',
            'deleted_at',
            'created_by',
            'updated_by',
            'deleted_by',
            'remember_token',
        ];
    }

    protected function getFormCols(): array
    {
        return array_values(
            array_filter(
                $this->crudConfig['cols'] ?? [],
                fn ($c) => $this->ptahBool($c['colsGravar'] ?? false)
                       && $this->ptahBool($c['colsEditableForm'] ?? true)
                       && ! $this->ptahBool($c['colsReadonly'] ?? false)
            )
        );
    }

    /**
     * The columns the form SHOWS: the editable ones plus `colsReadonly`, in
     * config order (1.48.0). A read-only column is displayed and never saved
     * — `colsEditableForm: false` removes the field, which is not the same
     * thing (Engepecas: what the buyer wrote, shown to whoever handles it).
     *
     * @return list<array<string, mixed>>
     */
    protected function getFormViewCols(): array
    {
        return array_values(array_filter(
            $this->crudConfig['cols'] ?? [],
            fn ($c) => $this->ptahBool($c['colsReadonly'] ?? false)
                || ($this->ptahBool($c['colsGravar'] ?? false) && $this->ptahBool($c['colsEditableForm'] ?? true))
        ));
    }

    /** Columns of `colsTipo: password` (1.48.0). @return list<string> */
    protected function passwordFields(): array
    {
        return array_values(array_map(
            fn ($c) => (string) $c['colsNomeFisico'],
            array_filter($this->crudConfig['cols'] ?? [], fn ($c) => ($c['colsTipo'] ?? '') === 'password' && ! empty($c['colsNomeFisico']))
        ));
    }

    /**
     * A `boolean` column drawn as an on/off switch: only when the column is
     * NOT NULL — a switch cannot say "not informed", so a nullable boolean
     * keeps the Yes/No select (1.48.0).
     */
    protected function isBooleanToggle(array $col): bool
    {
        return ($col['colsTipo'] ?? '') === 'boolean'
            && $this->columnIsNullable((string) ($col['colsNomeFisico'] ?? '')) === false;
    }

    protected function findColByField(string $field): ?array
    {
        $action = null;
        foreach ($this->crudConfig['cols'] ?? [] as $col) {
            if (($col['colsNomeFisico'] ?? null) === $field) {
                // The button of an action may use the `id`: the column comes first.
                if (($col['colsTipo'] ?? '') !== 'action') {
                    return $col;
                }
                $action ??= $col;
            }
        }

        return $action;
    }

    protected function getCellValue(array $col, mixed $row): mixed
    {
        $field = $col['colsNomeFisico'] ?? '';

        if ($row instanceof Model && ManyToMany::is($col)) {
            return ManyToMany::text(ManyToMany::linked($row, $col));
        }

        if ($row instanceof Model) {
            return $row->getAttribute($field);
        }

        return $row[$field] ?? null;
    }

    /**
     * Date, datetime and time fields in the format the native input reads
     * (1.60.5). toArray() serialises a date cast as ISO-8601 in UTC
     * ("2026-03-15T00:00:00.000000Z"), which <input type="date"> rejects: the
     * edit form opened with the date blank. The cast's own Carbon is used, so
     * the value is in the app's timezone, not shifted to UTC. A masked field
     * is a text input and keeps what it had.
     */
    /**
     * The value of each unmasked number and date field as the column takes it
     * (1.67.6). A number field took any text: "2,50" (typed the Brazilian way)
     * was saved as is, and the next read of a `decimal` cast threw
     * MathException — the whole listing answered 500 until the row was fixed
     * by hand (PostgreSQL and MySQL refused the INSERT with an SQL error
     * instead). A date the parser cannot read ("ontem") reached the INSERT and
     * came back as the generic save error. Now "1.234,56" becomes "1234.56",
     * and a value that is not a number or a date is the field's error, as in
     * the Rust port. A masked field keeps its mask's transform.
     *
     * @param  array<int, array<string, mixed>>  $formCols
     * @return array<string, string> the normalised numbers, by field
     */
    protected function typedFormValues(array $formCols): array
    {
        $typed = [];
        foreach ($formCols as $col) {
            $field = (string) ($col['colsNomeFisico'] ?? '');
            $value = $this->formData[$field] ?? null;
            if ($field === '' || ! is_string($value) || trim($value) === '' || isset($this->formErrors[$field])
                || ! empty($col['colsMask']) || ! empty($col['colsMaskTransform'])) {
                continue;
            }
            $label = (string) ($col['colsNomeLogico'] ?? $field);
            $type = (string) ($col['colsTipo'] ?? '');

            if ($type === 'number') {
                $text = trim($value);
                $number = str_contains($text, ',') ? str_replace(',', '.', str_replace('.', '', $text)) : $text;
                if (! is_numeric($number)) {
                    $this->formErrors[$field] = trans('ptah::ui.validation_numeric', ['label' => $label]);
                } elseif ($number !== $value) {
                    $typed[$field] = $number;
                }
            } elseif (in_array($type, ['date', 'datetime', 'datetime-local'], true)) {
                try {
                    Carbon::parse($value);
                } catch (\Throwable) {
                    $this->formErrors[$field] = trans('ptah::ui.validation_date_invalid', ['label' => $label]);
                }
            }
        }

        return $typed;
    }

    /**
     * The formatted texts of the form as RichText writes them, and the lines
     * of a repeater as Repeater reads them (1.73.0): on opening, since another
     * person or an import wrote the record, and on saving, since the browser
     * wrote the field.
     */
    private function tidyFormData(): void
    {
        foreach ($this->crudConfig['cols'] ?? [] as $col) {
            $field = (string) ($col['colsNomeFisico'] ?? '');
            if (($col['colsTipo'] ?? '') === 'richtext' && is_scalar($this->formData[$field] ?? null)) {
                $this->formData[$field] = RichText::clean((string) $this->formData[$field]);
            }
            // On a new record null is a field nobody filled in.
            if (ManyToMany::is($col) && ($this->formData[$field] ?? null) !== null) {
                $this->formData[$field] = ManyToMany::items($this->formData[$field]);
            }
            if (Repeater::is($col) && array_key_exists($field, $this->formData) && ($this->editingId || $this->formData[$field] !== null)) {
                $this->formData[$field] = Repeater::rows($col, $this->formData[$field]);
            }
        }
    }

    /** The links of the record in each many-to-many field of the form, and nowhere else. */
    private function linkFormValues(Model $record): void
    {
        $shown = array_column($this->getFormViewCols(), 'colsNomeFisico');
        foreach (array_filter($this->crudConfig['cols'] ?? [], ManyToMany::is(...)) as $col) {
            $field = (string) ($col['colsNomeFisico'] ?? '');
            unset($this->formData[$field]);
            if (in_array($field, $shown, true)) {
                $this->formData[$field] = ManyToMany::linked($record, $col);
            }
        }
    }

    /**
     * Writes the record and its many-to-many links as one: a link that the
     * database refuses undoes the record too.
     *
     * @template T
     *
     * @param  list<array<string, mixed>>  $formCols
     * @param  callable(): T  $write
     * @return T
     */
    private function writeWithLinks(?Model $record, array $formCols, callable $write): mixed
    {
        if (array_filter($formCols, ManyToMany::is(...)) === []) {
            return $write();
        }

        $last = $record !== null && $this->recordsLinkHistory($record) ? RecordHistory::forSubject($record, 1)->first()?->id : null;

        return ($record ?? $this->resolveEloquentModel())->getConnection()->transaction(function () use ($record, $formCols, $write, $last): mixed {
            $written = $write();
            $this->saveLinks($record ?? $written, $formCols, $last);

            return $written;
        });
    }

    protected function temporalFormValues(Model $record): void
    {
        foreach ($this->crudConfig['cols'] ?? [] as $col) {
            $field = (string) ($col['colsNomeFisico'] ?? '');
            $format = match ($col['colsTipo'] ?? '') {
                'date' => 'Y-m-d',
                'datetime', 'datetime-local' => 'Y-m-d\TH:i',
                'time' => 'H:i',
                default => null,
            };
            if ($format === null || ! empty($col['colsMask']) || ! array_key_exists($field, $this->formData)) {
                continue;
            }

            $raw = $record->getAttribute($field);
            if ($raw === null || $raw === '') {
                continue;
            }

            try {
                $date = $raw instanceof \DateTimeInterface ? $raw : Carbon::parse((string) $raw);
                $this->formData[$field] = $date->format($format);
            } catch (\Throwable) {
                // Not a date the parser reads: the field keeps the raw value.
            }
        }
    }

    protected function preloadSdLabels(Model $record): void
    {
        foreach ($this->crudConfig['cols'] ?? [] as $col) {
            if (($col['colsTipo'] ?? '') !== 'searchdropdown') {
                continue;
            }

            $field = $col['colsNomeFisico'] ?? '';
            $rel = $col['colsRelacao'] ?? null;
            $exibe = $col['colsRelacaoExibe'] ?? null;

            // The label always comes from THIS record: a label left from the
            // previous form showed one name over another value (1.60.5).
            unset($this->sdLabels[$field]);

            // Model mode without colsRelacao (what the editor writes by
            // default): the label is the row of colsSDModel itself. Nothing
            // filled it, so the field opened blank — or with a stale label.
            if (! ($rel && $exibe) && $this->sdSettings($col)['tipo'] === 'model') {
                $label = $this->sdModelLabel($col, $record->getAttribute($field));
                if ($label !== null) {
                    $this->sdLabels[$field] = $label;
                }

                continue;
            }

            if (! ($rel && $exibe) && $this->sdSettings($col)['tipo'] === 'service') {
                $label = $this->sdServiceLabel($col, $record->getAttribute($field));
                if ($label !== null) {
                    $mask = $col['colsSDMaskOne'] ?? 'defaultMask';
                    $this->sdLabels[$field] = $mask !== 'defaultMask' ? SearchDropdownMask::format($label, $mask) : $label;
                }

                continue;
            }

            if ($rel && $exibe && $record->{$rel}) {
                $label = $record->{$rel}->{$exibe} ?? '';

                // Same mask applied to the search results themselves
                // (HasCrudSearchDropdown::sdApplyMask) — without this, editing
                // a record opens with a raw value (e.g. an unmasked CPF) while
                // a fresh selection shows it masked.
                $mask = $col['colsSDMaskOne'] ?? 'defaultMask';
                $this->sdLabels[$field] = $mask !== 'defaultMask'
                    ? SearchDropdownMask::format($label, $mask)
                    : $label;
            }
        }
    }

    /**
     * Applies mask transforms to form data before persisting to DB.
     * e.g. money_brl → float, CPF/CNPJ → digits only, uppercase, etc.
     */
    protected function applyMaskTransforms(array $data, array $formCols): array
    {
        // An emptied masked field on a column where empty means "not
        // informed" saves null, never through the mask: money_to_float and the
        // `decimal` store rule turn '' into 0.0, and "free delivery above"
        // empty (never) became 0 (always) — 1.59.2, PetPlace. See
        // maskEmptyIsNull() for who decides.
        $blank = [];
        foreach ($formCols as $col) {
            $field = $col['colsNomeFisico'] ?? null;
            if (! is_string($field) || $field === '' || ! array_key_exists($field, $data)) {
                continue;
            }
            $masked = ! empty($col['colsMask']) || ! empty($col['colsMaskTransform']);
            $value = $data[$field];
            if ($masked && ($value === null || (is_string($value) && trim($value) === '')) && $this->maskEmptyIsNull($col)) {
                $data[$field] = null;
                $blank[$field] = true;
            }
        }

        // A regra de gravacao da MASCARA vem primeiro, e e a razao de a mascara
        // ser declarativa: `colsMask: "cpf"` sozinho ja normaliza, sem exigir um
        // `colsMaskTransform` combinando ao lado. Antes disto, quem configurava
        // a mascara e esquecia o transform gravava a pontuacao no banco — e a
        // mascara nem chegava a aparecer no input.
        //
        // Um `colsMaskTransform` explicito continua ganhando: e o que os configs
        // existentes usam, e mudar o que eles gravam seria alterar dados em
        // producao por causa de um upgrade de pacote.
        foreach ($formCols as $col) {
            $field = $col['colsNomeFisico'] ?? null;
            $maskName = $col['colsMask'] ?? null;

            if ($field
                && ! isset($blank[$field])
                && $maskName
                && empty($col['colsMaskTransform'])
                && array_key_exists($field, $data)
                && PtahMask::has($maskName)) {
                $data[$field] = PtahMask::store($maskName, $data[$field]);
            }
        }

        foreach ($formCols as $col) {
            $field = $col['colsNomeFisico'] ?? null;
            $transform = $col['colsMaskTransform'] ?? null;

            if (! $field || ! $transform || ! array_key_exists($field, $data) || isset($blank[$field])) {
                continue;
            }

            $val = $data[$field];

            $data[$field] = match ($transform) {
                // "R$ 1.253,08" → 1253.08  |  "25.5" → 25.5  |  "25,50" → 25.5
                'money_to_float' => (function () use ($val): float {
                    $s = trim((string) $val);
                    $clean = preg_replace('/[^0-9.,]/', '', $s);
                    if ($clean === '') {
                        return 0.0;
                    }
                    $dotPos = strrpos($clean, '.');
                    $commaPos = strrpos($clean, ',');
                    // Both separators present → whichever is last is the decimal
                    if ($dotPos !== false && $commaPos !== false) {
                        if ($commaPos > $dotPos) {
                            // BR format: "1.234,56" → 1234.56
                            return (float) str_replace(['.', ','], ['', '.'], $clean);
                        }

                        // EN format: "1,234.56" → 1234.56
                        return (float) str_replace(',', '', $clean);
                    }
                    // Only comma: "25,50" (decimal) or "1,000" (thousands)
                    if ($commaPos !== false) {
                        $decimals = substr($clean, $commaPos + 1);

                        return strlen($decimals) <= 2
                            ? (float) str_replace(',', '.', $clean)
                            : (float) str_replace(',', '', $clean);
                    }

                    // Only dot or no separator: plain float "25.50" or integer "25550"
                    return (float) $clean;
                })(),
                // "055.465.309-52" → "05546530952"
                'digits_only' => preg_replace('/\D/', '', (string) $val),
                // Uppercase + alphanumeric only (license plate)
                'plate_clean' => preg_replace('/[^A-Z0-9]/', '', mb_strtoupper((string) $val)),
                // "01/12/2024" → "2024-12-01"
                'date_br_to_iso' => (function () use ($val): string {
                    $d = \DateTime::createFromFormat('d/m/Y', (string) $val);

                    return $d ? $d->format('Y-m-d') : (string) $val;
                })(),
                // "2024-12-01" → "01/12/2024"
                'date_iso_to_br' => (function () use ($val): string {
                    $d = \DateTime::createFromFormat('Y-m-d', (string) $val);

                    return $d ? $d->format('d/m/Y') : (string) $val;
                })(),
                'uppercase' => mb_strtoupper((string) $val),
                'lowercase' => mb_strtolower((string) $val),
                'trim' => trim((string) $val),
                default => $val,
            };
        }

        return $data;
    }

    // ── Image upload helpers ───────────────────────────────────────────────────

    /**
     * Validates file size and allowed types for every pending image upload.
     * Returns an array of field => error-message pairs (empty = no errors).
     */
    protected function validateImageUploads(array $formCols): array
    {
        $errors = [];

        foreach ($formCols as $col) {
            if (($col['colsTipo'] ?? '') !== 'image') {
                continue;
            }

            $field = $col['colsNomeFisico'] ?? null;
            $upload = $field ? ($this->imageUploads[$field] ?? null) : null;

            if (! $field || ! $upload || ! is_object($upload) || ! method_exists($upload, 'store')) {
                continue;
            }

            // File size in KB
            $maxKb = (int) ($col['colsUploadMaxSize'] ?? 2048);
            if (method_exists($upload, 'getSize') && $upload->getSize() > $maxKb * 1024) {
                $errors[$field] = trans('ptah::ui.image_error_size', ['max' => $maxKb]);

                continue;
            }

            // Real MIME check — authoritative, since the client extension is
            // spoofable. An image column must receive an actual raster image and
            // NEVER an SVG (scriptable → stored XSS once served from the public
            // disk). This runs regardless of colsUploadAllowedTypes.
            if (method_exists($upload, 'getMimeType')) {
                $mime = strtolower((string) $upload->getMimeType());
                if (! str_starts_with($mime, 'image/') || $mime === 'image/svg+xml') {
                    $errors[$field] = trans('ptah::ui.image_error_mime');

                    continue;
                }
            }

            // Allowed extensions
            $allowedRaw = $col['colsUploadAllowedTypes'] ?? null;
            if ($allowedRaw) {
                $allowed = is_array($allowedRaw) ? $allowedRaw : array_map('trim', explode(',', $allowedRaw));
                $ext = method_exists($upload, 'getClientOriginalExtension')
                    ? strtolower($upload->getClientOriginalExtension())
                    : '';
                if ($ext && ! in_array($ext, $allowed, true)) {
                    $errors[$field] = trans('ptah::ui.image_error_type', ['types' => implode(', ', $allowed)]);
                }
            }
        }

        return $errors;
    }

    /**
     * Stores every pending TemporaryUploadedFile and injects the stored path
     * into $data, overwriting any URL value the user may have typed.
     */
    protected function processImageUploads(array &$data, array $formCols): void
    {
        foreach ($formCols as $col) {
            if (($col['colsTipo'] ?? '') !== 'image') {
                continue;
            }

            $field = $col['colsNomeFisico'] ?? null;
            $upload = $field ? ($this->imageUploads[$field] ?? null) : null;

            if (! $field || ! $upload || ! is_object($upload) || ! method_exists($upload, 'store')) {
                continue;
            }

            $path = $this->resolveUploadPath($col);
            // colsUploadDisk (1.55.0) — it was always the `public` disk.
            $stored = $upload->store($path, UploadDisk::name($col));

            if ($stored !== false) {
                $data[$field] = $stored;
                $this->imageUploads[$field] = null;
            }
        }
    }

    /**
     * Derives the storage path for an image column.
     * Priority: colsUploadPath config → auto-derived from model name.
     *
     * Examples (auto-derived):
     *   App\Models\Product             → images/product
     *   App\Models\Product\ProductStock → images/product/product-stock
     */
    protected function resolveUploadPath(array $col): string
    {
        if (! empty($col['colsUploadPath'])) {
            return (string) $col['colsUploadPath'];
        }

        $modelStr = $this->model ?? '';
        // Strip namespace prefixes
        $modelStr = str_replace(['App\\Models\\', 'App/Models/'], '', $modelStr);
        // Split on \ or /
        $segments = preg_split('/[\\\\\/]/', $modelStr) ?: [$modelStr];
        // Convert each segment to kebab-case
        $segments = array_map(
            fn ($s) => Str::kebab($s),
            array_filter($segments)
        );

        return 'images/'.implode('/', $segments);
    }
}
