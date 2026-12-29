<?php

declare(strict_types=1);

namespace Ptah\Livewire\BaseCrud\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Ptah\Contracts\SearchDropdownLabelSource;
use Ptah\Contracts\SearchDropdownSource;
use Ptah\Support\ManyToMany;
use Ptah\Support\Scalar;
use Ptah\Support\SearchDropdownMask;
use Ptah\Support\SqlIdentifier;

/**
 * Handles searchable-dropdown logic: inline modal search &
 * filter-panel dropdown searches.
 */
trait HasCrudSearchDropdown
{
    // ── Inline modal search dropdown ───────────────────────────────────────────

    /**
     * Called in real time as the user types in a searchdropdown field.
     * Populates $this->sdResults[fieldName].
     */
    public function searchDropdown(string $field, string $query): void
    {
        $this->sdSearches[$field] = $query;

        if (strlen($query) < 1) {
            $this->sdResults[$field] = [];

            // Apagar o texto de um searchdropdown escolhido desfaz a escolha
            // (1.60.3): antes o valor ficava gravado com o campo em branco, e
            // salvar levava o item que a pessoa tinha acabado de apagar.
            if (array_key_exists($field, $this->formData) && $this->formData[$field] !== null && $this->formData[$field] !== ''
                && strtolower((string) ($this->findColByField($field)['colsTipo'] ?? '')) === 'searchdropdown') {
                $this->formData[$field] = null;
                unset($this->sdLabels[$field]);
                $this->resetSdDependents($field);
            }

            return;
        }

        $col = $this->findColByField($field);

        if (! $col) {
            return;
        }

        $settings = $this->sdSettings($col);

        if (! $settings['model']) {
            return;
        }

        // Cascading dropdown: blocked until the parent field has a value.
        [$gateClosed, $filterColumn, $filterValue] = $this->sdCascade($col, $this->formData);
        if ($gateClosed) {
            $this->sdResults[$field] = [];

            return;
        }

        $this->sdResults[$field] = $this->resolveSearchDropdownResults(
            $settings, $query, false, $filterColumn, $filterValue
        );
    }

    /**
     * Called on focus/click of a field: loads the first items without a filter.
     */
    public function openDropdown(string $field): void
    {
        // Do not reload if results already exist
        if (! empty($this->sdResults[$field])) {
            return;
        }

        $col = $this->findColByField($field);

        if (! $col) {
            return;
        }

        $settings = $this->sdSettings($col);

        if (! $settings['model']) {
            return;
        }

        // Cascading dropdown: blocked until the parent field has a value.
        [$gateClosed, $filterColumn, $filterValue] = $this->sdCascade($col, $this->formData);
        if ($gateClosed) {
            $this->sdResults[$field] = [];

            return;
        }

        // Use the term the user already typed (if any), or load all
        $currentQuery = $this->sdSearches[$field] ?? '';

        // colsSDInitWithData === false: don't preload the list on focus while
        // there is no search term yet (mirrors SearchDropdown.php's own
        // initWithData semantics). A term already typed still reactivates it.
        if ($settings['initWithData'] === false && $currentQuery === '') {
            $this->sdResults[$field] = [];

            return;
        }

        $this->sdResults[$field] = $this->resolveSearchDropdownResults(
            $settings, $currentQuery, true, $filterColumn, $filterValue
        );
    }

    public function selectDropdownOption(string $field, mixed $value, string $label): void
    {
        $this->formData[$field] = $value;
        $this->sdLabels[$field] = $label;
        $this->sdResults[$field] = [];
        $this->sdSearches[$field] = '';

        // Cascading dropdowns: a new parent value invalidates every descendant.
        $this->resetSdDependents($field);
    }

    /**
     * Livewire hook: fires when any formData entry changes through wire:model
     * (e.g. the parent is a plain select instead of a searchdropdown).
     *
     * `$key` is NULLABLE and that is load-bearing. Livewire passes the changed
     * sub-key ("formData.status" arrives as "status"), but when the WHOLE
     * `formData` array is replaced at once it passes null. With a non-nullable
     * signature that threw a TypeError — which Livewire converts to a bare
     * HTTP 419 "This page has expired" once APP_DEBUG is off. So the bug only
     * appeared in production, on every plain `<x-forge-select>` in every
     * BaseCrud form, while dev showed a TypeError nobody connected to it.
     * Reported from a production host running 1.28.0.
     *
     * Searchdropdowns never hit this: they write through
     * selectDropdownOption(), which always passes an explicit string field.
     */
    public function updatedFormData(mixed $value, ?string $key = null): void
    {
        // Whole-array update with no sub-key: there is no single field whose
        // dependents could be reset or whose formula could run.
        if ($key === null) {
            return;
        }

        $this->resetSdDependents($key);

        // Calculated fields: run this column's onChange formula (HasCrudForm).
        $this->applyFieldOnChange($key);
    }

    // ── Cascading (dependent) dropdown helpers ─────────────────────────────────

    /**
     * Resolves the cascade state for a column with colsSDDependsOn.
     *
     * @param  array  $col  Column config
     * @param  array  $source  Current values: formData (modal) or filters (panel)
     * @return array{0: bool, 1: ?string, 2: mixed} [gateClosed, filterColumn, filterValue]
     */
    protected function sdCascade(array $col, array $source): array
    {
        $dependsOn = $col['colsSDDependsOn'] ?? null;

        if (! $dependsOn) {
            return [false, null, null];
        }

        $parentValue = $source[$dependsOn] ?? null;

        if ($parentValue === null || $parentValue === '') {
            return [true, null, null];
        }

        // Column on the child model used to filter by the parent value.
        // Defaults to the parent field name (city.state_id ← state_id).
        $filterColumn = $col['colsSDFilterColumn'] ?? $dependsOn;

        return [false, $filterColumn, $parentValue];
    }

    /**
     * Recursively clears every searchdropdown that depends on $parentField
     * (value, label, search term and cached results) — modal form scope.
     */
    protected function resetSdDependents(string $parentField): void
    {
        foreach ($this->crudConfig['cols'] ?? [] as $col) {
            if (($col['colsSDDependsOn'] ?? null) !== $parentField) {
                continue;
            }

            $child = $col['colsNomeFisico'] ?? null;

            if (! $child || ! array_key_exists($child, $this->formData)) {
                // Still clear stale UI state even when no value was set yet.
                if ($child) {
                    unset($this->sdLabels[$child], $this->sdSearches[$child]);
                    $this->sdResults[$child] = [];
                    $this->resetSdDependents($child);
                }

                continue;
            }

            unset($this->formData[$child], $this->sdLabels[$child], $this->sdSearches[$child]);
            $this->sdResults[$child] = [];

            // Grandchildren and deeper levels follow.
            $this->resetSdDependents($child);
        }
    }

    /**
     * Same cascade reset for the filter-panel scope ($filters).
     */
    protected function resetSdFilterDependents(string $parentField): void
    {
        foreach ($this->crudConfig['cols'] ?? [] as $col) {
            if (($col['colsSDDependsOn'] ?? null) !== $parentField) {
                continue;
            }

            $child = $col['colsNomeFisico'] ?? null;

            if (! $child) {
                continue;
            }

            unset($this->filters[$child], $this->filterOperators[$child], $this->sdFilterLabels[$child]);
            $this->sdResults['filter_'.$child] = [];

            $this->resetSdFilterDependents($child);
        }
    }

    // ── Filter-panel searchable dropdown ──────────────────────────────────────

    public function filterSearchDropdown(string $field, string $query): void
    {
        $col = $this->findColByField($field);

        if (! $col) {
            return;
        }

        $settings = $this->sdSettings($col);

        if (! $settings['model']) {
            return;
        }

        // If the user cleared the text, reset the active filter
        if ($query === '') {
            unset($this->filters[$field], $this->sdFilterLabels[$field]);
            $this->sdResults['filter_'.$field] = [];
            $this->resetSdFilterDependents($field);

            return;
        }

        // Cascading dropdown: panel scope depends on the parent FILTER value.
        [$gateClosed, $filterColumn, $filterValue] = $this->sdCascade($col, $this->filters);
        if ($gateClosed) {
            $this->sdResults['filter_'.$field] = [];

            return;
        }

        $this->sdResults['filter_'.$field] = $this->resolveSearchDropdownResults(
            $settings, $query, false, $filterColumn, $filterValue
        );
    }

    /**
     * Loads the first items for a filter-panel SD on focus.
     */
    public function openFilterDropdown(string $field): void
    {
        if (! empty($this->sdResults['filter_'.$field])) {
            return;
        }

        $col = $this->findColByField($field);

        if (! $col) {
            return;
        }

        $settings = $this->sdSettings($col);

        if (! $settings['model']) {
            return;
        }

        // Cascading dropdown: panel scope depends on the parent FILTER value.
        [$gateClosed, $filterColumn, $filterValue] = $this->sdCascade($col, $this->filters);
        if ($gateClosed) {
            $this->sdResults['filter_'.$field] = [];

            return;
        }

        // colsSDInitWithData === false: the filter panel has no persisted
        // search term to reactivate on focus (unlike the modal), so this
        // always short-circuits to an empty list until the user types.
        if ($settings['initWithData'] === false) {
            $this->sdResults['filter_'.$field] = [];

            return;
        }

        $this->sdResults['filter_'.$field] = $this->resolveSearchDropdownResults(
            $settings, '', true, $filterColumn, $filterValue
        );
    }

    /**
     * Confirms the selection of an item in the filter-panel SD.
     * Stores the ID in $filters[$field] and closes the dropdown.
     */
    public function selectFilterDropdownOption(string $field, mixed $value, string $label): void
    {
        // Mais de um (colsFilterMultiple, 1.63.0): cada escolha entra na lista,
        // com o seu rotulo, em vez de trocar a anterior.
        if ($this->filterAllowsMultiple($this->findColByField($field)) && is_scalar($value)) {
            $this->addFilterValue($field, (string) $value, $label);
            $this->sdResults['filter_'.$field] = [];
            $this->resetSdFilterDependents($field);

            return;
        }

        $this->filters[$field] = $value;
        // Preserve a user-chosen operator (e.g. "!=" — different from); only
        // default to "=" when none was set. Lets searchdropdown filters do
        // "status different from finalised" via the FK-id != path.
        if (empty($this->filterOperators[$field])) {
            $this->filterOperators[$field] = '=';
        }
        $this->sdFilterLabels[$field] = $label;
        $this->sdResults['filter_'.$field] = [];
        $this->resetSdFilterDependents($field);
        $this->resetPage();
    }

    /**
     * Takes one value out of a multiple filter (1.63.0) — the ✕ of its chip.
     * The last one out clears the filter.
     */
    public function removeFilterValue(string $field, string $value): void
    {
        $current = $this->filters[$field] ?? null;
        if (! is_array($current)) {
            if ((string) $current === $value) {
                $this->clearFilterDropdownSelection($field);
            }

            return;
        }

        $list = array_values(array_filter($this->filterValueList($current), fn (string $v) => $v !== $value));
        $labels = is_array($this->sdFilterLabels[$field] ?? null) ? $this->sdFilterLabels[$field] : [];
        unset($labels[$value]);

        if ($list === []) {
            $this->clearFilterDropdownSelection($field);

            return;
        }

        $this->filters[$field] = $list;
        $this->sdFilterLabels[$field] = $labels;
        $this->resetSdFilterDependents($field);
        $this->updatedFilters();
    }

    /**
     * A select option of a multiple filter: on when off, off when on (1.63.0).
     * Only values the column offers.
     */
    public function toggleFilterValue(string $field, string $value): void
    {
        $col = $this->findColByField($field);
        if (! $this->filterAllowsMultiple($col) || ! $this->fieldIsFilterable($field)) {
            return;
        }

        $options = array_map('strval', array_values(is_array($col['colsSelect'] ?? null) ? $col['colsSelect'] : []));
        if (! in_array($value, $options, true)) {
            return;
        }

        $current = $this->filterValueList((array) ($this->filters[$field] ?? []));
        if (in_array($value, $current, true)) {
            $this->removeFilterValue($field, $value);

            return;
        }

        $this->addFilterValue($field, $value, (string) array_search($value, array_map('strval', $col['colsSelect']), true));
    }

    /** Adds one value (and its label) to a multiple filter. */
    protected function addFilterValue(string $field, string $value, string $label): void
    {
        if (! $this->fieldIsFilterable($field)) {
            return;
        }

        $current = $this->filters[$field] ?? [];
        $list = $this->filterValueList(is_array($current) ? $current : [$current]);
        if (! in_array($value, $list, true) && count($list) < self::FILTER_LIST_MAX) {
            $list[] = $value;
        }

        $labels = $this->sdFilterLabels[$field] ?? [];
        if (! is_array($labels)) {
            // A single choice made before the column turned multiple.
            $labels = is_scalar($current) && $current !== '' ? [(string) $current => (string) $labels] : [];
        }
        $labels[$value] = $label;

        $this->filters[$field] = $list;
        $this->sdFilterLabels[$field] = $labels;
        if (empty($this->filterOperators[$field])) {
            $this->filterOperators[$field] = '=';
        }
        $this->resetPage();
        $this->updatedFilters();
    }

    /**
     * Clears the active selection of a filter-panel SD.
     */
    public function clearFilterDropdownSelection(string $field): void
    {
        unset($this->filters[$field], $this->filterOperators[$field], $this->sdFilterLabels[$field]);
        $this->sdResults['filter_'.$field] = [];
        $this->resetSdFilterDependents($field);
        $this->resetPage();
    }

    // ── Config resolver ──────────────────────────────────────────────────────

    /**
     * Resolves a normalised settings array for a searchdropdown column,
     * reading the canonical runtime keys first and falling back — in this
     * order — to the visual-editor dialect, then the CLI-wizard dialect, then
     * a hard default. This is the single place the three historical dialects
     * (see class docblock references in HasCrudSearchDropdown callers) are
     * reconciled, so a config authored by any of them behaves identically.
     *
     * colsSDMode is only treated as an alias for colsSDTipo when its value is
     * literally 'model' or 'service' — some configs following an earlier,
     * incorrect doc example set it to 'both', which must never hijack colsSDTipo.
     *
     * @param  array<string, mixed>  $col
     * @return array{
     *     model: ?string,
     *     tipo: string,
     *     value: string,
     *     label: string,
     *     labelTwo: ?string,
     *     labelThree: ?string,
     *     order: string,
     *     limit: int,
     *     initWithData: bool,
     *     placeholder: ?string,
     *     startList: string,
     *     filters: list<array{0: string, 1: string, 2: mixed}>,
     *     arraySearch: list<string>,
     *     masks: array{one: string, two: string, three: string}
     * }
     */
    /*
     * protected, NOT public: the only production callers are this component's
     * own Blade partials, and Livewire binds the compiled view closure to the
     * component instance (ExtendedCompilerEngine::bind), so protected resolves
     * there. Public would make it wire-callable — needless surface on a
     * component that manages real data (review finding).
     */
    protected function sdSettings(array $col): array
    {
        $mode = $col['colsSDMode'] ?? null;
        $tipo = $col['colsSDTipo'] ?? (in_array($mode, ['model', 'service'], true) ? $mode : 'model');

        $label = $col['colsSDLabel'] ?? $col['colsSDLabelField'] ?? $col['colsSdSelectColumn'] ?? 'name';
        $value = $col['colsSDValor'] ?? $col['colsSDValueField'] ?? $col['colsSdValueColumn'] ?? 'id';
        $order = $col['colsSDOrder'] ?? $col['colsSDOrderBy'] ?? $col['colsSdOrderBy'] ?? "{$label} ASC";
        $limit = (int) ($col['colsSDLimit'] ?? $col['colsSdLimit'] ?? 15);

        $model = $col['colsSDModel'] ?? $col['colsSdTable'] ?? null;

        // Service mode composes "Service\Class\methodName" from the split
        // editor fields when colsSDModel was never assembled (e.g. a config
        // authored by the CLI, which stores colsSDService/colsSDServiceMethod
        // separately and never runs the editor's save-time composer).
        if (
            $model === null
            && $tipo === 'service'
            && ! empty($col['colsSDService'])
            && ! empty($col['colsSDServiceMethod'])
        ) {
            $model = rtrim((string) $col['colsSDService'], '\\/').'\\'.$col['colsSDServiceMethod'];
        }

        // A many-to-many field may take both from the relation of the model.
        if (ManyToMany::is($col)) {
            $tipo = 'model';
            $screen = $this->resolveEloquentModel();
            $source = empty($model) && $screen !== null ? ManyToMany::source($screen, $col) : null;
            $model = $source['model'] ?? $model;
            $value = $source['value'] ?? $value;
        }

        return [
            'model' => $model,
            'tipo' => $tipo,
            'value' => $value,
            'label' => $label,
            'labelTwo' => $col['colsSDLabelTwo'] ?? null,
            'labelThree' => $col['colsSDLabelThree'] ?? null,
            'order' => $order,
            'limit' => $limit,
            'initWithData' => array_key_exists('colsSDInitWithData', $col)
                ? (bool) $col['colsSDInitWithData']
                : true,
            'placeholder' => $col['colsSDPlaceholder'] ?? null,
            'startList' => $col['colsSDStartList'] ?? 'bottom',
            'filters' => $this->sdNormalizeFilters($col['colsSDFilters'] ?? null),
            'arraySearch' => $this->sdNormalizeArraySearch($col['colsSDArraySearch'] ?? null),
            'masks' => [
                'one' => $col['colsSDMaskOne'] ?? 'defaultMask',
                'two' => $col['colsSDMaskTwo'] ?? 'defaultMask',
                'three' => $col['colsSDMaskThree'] ?? 'defaultMask',
            ],
        ];
    }

    /**
     * Normalises colsSDFilters into a flat list of [column, operator, value]
     * triples, accepting any of the shapes a config may store:
     *   - a JSON string of objects: '[{"field":"active","value":"S","op":"="}]'
     *   - a plain list of triples: [['active', '=', 'S'], ...]
     *   - an associative map: ['active' => 'S', 'status' => 'inactive']
     *
     * Every column is checked against SqlIdentifier::isSafe() and every
     * operator against a fixed allow-list — anything else is silently
     * dropped (config-driven WHERE fragments are a SQL-injection surface if
     * ever tampered with).
     *
     * @return list<array{0: string, 1: string, 2: mixed}>
     */
    protected function sdNormalizeFilters(mixed $raw): array
    {
        if (is_string($raw)) {
            if (trim($raw) === '') {
                return [];
            }

            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }

        if (! is_array($raw) || $raw === []) {
            return [];
        }

        $triples = [];

        if (! array_is_list($raw)) {
            // Associative map: ['col' => 'val', ...] → op defaults to '='.
            foreach ($raw as $col => $val) {
                $triples[] = [$col, '=', $val];
            }
        } else {
            foreach ($raw as $item) {
                if (! is_array($item)) {
                    continue;
                }

                if (array_key_exists('field', $item)) {
                    $triples[] = [$item['field'] ?? '', $item['op'] ?? '=', $item['value'] ?? null];
                } elseif (array_is_list($item) && count($item) === 3) {
                    $triples[] = [$item[0], $item[1], $item[2]];
                }
            }
        }

        $allowedOps = ['=', '!=', '>', '>=', '<', '<=', 'LIKE'];
        $safe = [];

        foreach ($triples as [$col, $op, $val]) {
            $col = (string) $col;
            $op = strtoupper((string) $op) === 'LIKE' ? 'LIKE' : (string) $op;

            if (! SqlIdentifier::isSafe($col) || ! in_array($op, $allowedOps, true)) {
                continue;
            }

            $safe[] = [$col, $op, $val];
        }

        return $safe;
    }

    /**
     * Normalises colsSDArraySearch (a CSV string or an array) into a flat
     * list of column names, discarding anything SqlIdentifier::isSafe()
     * rejects.
     *
     * @return list<string>
     */
    protected function sdNormalizeArraySearch(mixed $raw): array
    {
        if ($raw === null || $raw === '') {
            return [];
        }

        $cols = is_array($raw) ? $raw : explode(',', (string) $raw);

        $safe = [];
        foreach ($cols as $col) {
            $col = trim((string) $col);
            if (SqlIdentifier::isSafe($col)) {
                $safe[] = $col;
            }
        }

        return $safe;
    }

    // ── Result resolver ────────────────────────────────────────────────────────

    /**
     * Queries the model or service and returns [{value, label}] pairs (plus
     * labelTwo/labelThree when configured).
     *
     * @param  array<string, mixed>  $settings  Resolved by sdSettings()
     * @param  string  $query  Search term (empty = all when $allowEmpty is true)
     * @param  bool  $allowEmpty  When true, returns results even with an empty query
     * @return array<int, array{value: mixed, label: string}>
     */
    /**
     * Confines a searchdropdown query to the active company, when the related
     * table has the screen's company column. Rows with no company (shared
     * catalogues) stay visible.
     */
    protected function sdCompanyScope(Builder $q): void
    {
        if ($this->companyFilter <= 0) {
            return;
        }

        $model = $q->getModel();
        $column = (string) ($this->crudConfig['companyField'] ?? 'company_id');

        if (! SqlIdentifier::isSafe($column) || ! Schema::hasColumn($model->getTable(), $column)) {
            return;
        }

        $qualified = $model->getTable().'.'.$column;
        $q->where(fn (Builder $w) => $w->where($qualified, $this->companyFilter)->orWhereNull($qualified));
    }

    /**
     * Whether a value chosen in a searchdropdown is one the dropdown could
     * have offered: same model, same static filters, same company.
     * `selectDropdownOption()` takes the value from the client, so without
     * this a save could point a foreign key at another company's record.
     * Service-mode dropdowns cannot be re-queried and are trusted.
     */
    protected function sdValueInScope(array $col, mixed $value): bool
    {
        $settings = $this->sdSettings($col);

        if ($settings['tipo'] !== 'model' || ! $settings['model']) {
            return true;
        }

        $class = str_replace('/', '\\', (string) $settings['model']);
        $fullClass = class_exists($class) ? $class : 'App\\Models\\'.$class;

        if (! class_exists($fullClass) || ! SqlIdentifier::isSafe((string) $settings['value'])) {
            return true;
        }

        try {
            $q = app($fullClass)->newQuery()->where($settings['value'], $value);

            foreach ($settings['filters'] as [$fcol, $op, $val]) {
                $q->where($fcol, $op, $val);
            }

            $this->sdCompanyScope($q);

            return $q->exists();
        } catch (\Throwable $e) {
            // SQLSTATE 22: PostgreSQL cannot read the value as the key ("x" for
            // a number), so no record has it.
            return ! ($e instanceof QueryException && str_starts_with((string) $e->getCode(), '22'));
        }
    }

    protected function resolveSearchDropdownResults(
        array $settings,
        string $query,
        bool $allowEmpty = false,
        ?string $filterColumn = null,
        mixed $filterValue = null
    ): array {
        if (! $allowEmpty && strlen($query) < 1) {
            return [];
        }

        $sdModel = (string) $settings['model'];
        $sdLabel = $settings['label'];
        $sdValue = $settings['value'];
        $sdOrder = $settings['order'];
        $tipo = $settings['tipo'];
        $limit = $settings['limit'];
        $arraySearch = $settings['arraySearch'];

        // Normalise model path (/ → \)
        $modelClass = str_replace('/', '\\', $sdModel);

        try {
            if ($tipo === 'model') {
                $fullClass = class_exists($modelClass)
                    ? $modelClass
                    : 'App\\Models\\'.$modelClass;

                if (! class_exists($fullClass)) {
                    return [];
                }

                // colsSDLabel supports dot-notation for a relation column
                // (e.g. "user.name"). The last segment is the column on the
                // related model; everything before it is the relation path
                // (nested relations such as "a.b.name" are supported too).
                $labelIsRelation = str_contains($sdLabel, '.');
                $relPath = null;
                $relColumn = $sdLabel;

                if ($labelIsRelation) {
                    $lastDot = strrpos($sdLabel, '.');
                    $relPath = substr($sdLabel, 0, $lastDot);
                    $relColumn = substr($sdLabel, $lastDot + 1);
                }

                [$orderCol, $orderDir] = array_pad(explode(' ', $sdOrder, 2), 2, 'ASC');

                // A relation column can't be ordered by directly without a JOIN.
                // Fall back to the value column (default "{label} ASC" would
                // otherwise become "user.name ASC" and break the query). Only
                // applies when the label itself is a relation — a table-qualified
                // column on the base model (e.g. "items.name") is valid and must
                // keep ordering exactly as before.
                if ($labelIsRelation && str_contains($orderCol, '.')) {
                    $orderCol = $sdValue;
                }

                $q = app($fullClass)
                    ->newQuery()
                    ->orderBy($orderCol, $orderDir)
                    ->limit($limit);

                // A lista respeita a empresa ativa quando a tabela relacionada
                // tem a coluna: antes listava (com label, labelTwo, CPF...) os
                // registros de TODAS as empresas (auditoria de 28/09/2026, 1.41.7).
                $this->sdCompanyScope($q);

                if ($labelIsRelation) {
                    $q->with($relPath);
                }

                // Cascading dropdown: restrict the child list to the parent value.
                // Column name is config-driven → guard it like every dynamic identifier.
                if ($filterColumn !== null && SqlIdentifier::isSafe($filterColumn)) {
                    // A parent filter with more than one value (1.63.0): any of them.
                    is_array($filterValue)
                        ? $q->whereIn($filterColumn, $this->filterValueList($filterValue))
                        : $q->where($filterColumn, $filterValue);
                }

                // Static filters (colsSDFilters) — already normalised (and
                // column/operator-guarded) by sdNormalizeFilters().
                foreach ($settings['filters'] as [$col, $op, $val]) {
                    $q->where($col, $op, $val);
                }

                // Case-insensitive filter via LOWER() for MySQL/SQLite compatibility.
                // arraySearch columns join the label in an OR'd group so any of
                // them matching the term is enough. Column names are guarded
                // against SQL injection before raw interpolation.
                if ($query !== '') {
                    $like = 'LOWER(%s) LIKE ?';
                    $bind = ['%'.mb_strtolower($query).'%'];

                    if ($labelIsRelation && SqlIdentifier::isSafe($relColumn)) {
                        $q->where(function (Builder $sub) use ($relPath, $relColumn, $like, $bind, $arraySearch) {
                            $sub->orWhereHas($relPath, function (Builder $r) use ($relColumn, $like, $bind) {
                                $r->whereRaw(sprintf($like, $r->getQuery()->getGrammar()->wrap($relColumn)), $bind);
                            });

                            foreach ($arraySearch as $col) {
                                if (SqlIdentifier::isSafe($col)) {
                                    $sub->orWhereRaw(sprintf($like, $sub->getQuery()->getGrammar()->wrap($col)), $bind);
                                }
                            }
                        });
                    } elseif (! $labelIsRelation && SqlIdentifier::isSafe($sdLabel)) {
                        $q->where(function (Builder $sub) use ($sdLabel, $like, $bind, $arraySearch) {
                            $sub->orWhereRaw(sprintf($like, $sub->getQuery()->getGrammar()->wrap($sdLabel)), $bind);

                            foreach ($arraySearch as $col) {
                                if (SqlIdentifier::isSafe($col)) {
                                    $sub->orWhereRaw(sprintf($like, $sub->getQuery()->getGrammar()->wrap($col)), $bind);
                                }
                            }
                        });
                    }
                }

                return $q->get()
                    ->map(function ($item) use ($settings, $sdValue, $sdLabel) {
                        $row = [
                            'value' => $item->{$sdValue},
                            'label' => $this->sdApplyMask(data_get($item, $sdLabel), $settings['masks']['one']),
                        ];

                        if ($settings['labelTwo'] !== null) {
                            $row['labelTwo'] = $this->sdApplyMask(
                                data_get($item, $settings['labelTwo']),
                                $settings['masks']['two']
                            );
                        }

                        if ($settings['labelThree'] !== null) {
                            $row['labelThree'] = $this->sdApplyMask(
                                data_get($item, $settings['labelThree']),
                                $settings['masks']['three']
                            );
                        }

                        return $row;
                    })
                    ->toArray();
            }

            if ($tipo === 'service') {
                // Calls a static or instance method on a Service class
                if (str_contains($modelClass, '\\')) {
                    $parts = explode('\\', $modelClass);
                    $methodName = array_pop($parts);
                    $class = implode('\\', $parts);

                    $fullClass = class_exists($class)
                        ? $class
                        : 'App\\Services\\'.$class;

                    // 1.49.0: only a class that opted in, and the method segment is a
                    // KEY passed to it — never a name ptah calls. See SearchDropdownSource.
                    if (is_a($fullClass, SearchDropdownSource::class, true)) {
                        $result = app($fullClass)->searchDropdown($query, $methodName);

                        return is_array($result) ? $result : [];
                    }

                    Log::warning('Ptah searchdropdown: service-mode class does not implement '.SearchDropdownSource::class.' — returning no results (1.49.0).', ['class' => $fullClass]);
                }
            }
        } catch (\Throwable) {
            // Fail silently
        }

        return [];
    }

    /**
     * The label of a stored value in model mode (1.60.5): the colsSDModel row
     * whose colsSDValor is $value, read like a search result (dot-notation
     * label, colsSDMaskOne). Static filters are not applied — a stored value
     * that a filter would no longer offer still has a name. Null when the row
     * is gone or the config cannot be read.
     */
    protected function sdModelLabel(array $col, mixed $value): ?string
    {
        $value = Scalar::of($value);
        if ($value === null || $value === '') {
            return null;
        }

        $settings = $this->sdSettings($col);
        $class = str_replace('/', '\\', (string) $settings['model']);
        $fullClass = class_exists($class) ? $class : 'App\\Models\\'.$class;
        $label = (string) $settings['label'];

        if ($class === '' || ! class_exists($fullClass) || ! SqlIdentifier::isSafe((string) $settings['value'])) {
            return null;
        }

        try {
            $q = app($fullClass)->newQuery()->where($settings['value'], $value);
            if (str_contains($label, '.')) {
                $q->with(substr($label, 0, (int) strrpos($label, '.')));
            }
            $this->sdCompanyScope($q);
            $item = $q->first();
        } catch (\Throwable) {
            return null;
        }

        if ($item === null) {
            return null;
        }

        $text = $this->sdApplyMask(data_get($item, $label), $settings['masks']['one']);

        return is_scalar($text) ? (string) $text : null;
    }

    /**
     * The label of a stored value in service mode (1.48.0) — see
     * SearchDropdownLabelSource. Without it, the service's searchDropdown()
     * (SearchDropdownSource, 1.49.0 — no name from the config is ever called)
     * is asked with the value as the term, and only an item whose `value`
     * matches exactly counts. Null when nothing answers.
     */
    protected function sdServiceLabel(array $col, mixed $value): ?string
    {
        $value = Scalar::of($value);
        if ($value === null || $value === '') {
            return null;
        }

        $target = (string) ($this->sdSettings($col)['model'] ?? '');
        if (! str_contains($target, '\\')) {
            return null;
        }

        $parts = explode('\\', $target);
        array_pop($parts);
        $class = implode('\\', $parts);
        $fullClass = class_exists($class) ? $class : 'App\\Services\\'.$class;

        try {
            if (is_a($fullClass, SearchDropdownLabelSource::class, true)) {
                return app($fullClass)->searchDropdownLabel($value);
            }

            foreach ($this->resolveSearchDropdownResults($this->sdSettings($col), (string) $value, true) as $item) {
                if (is_array($item) && (string) Scalar::of($item['value'] ?? null) === (string) $value) {
                    $label = $item['label'] ?? null;

                    return is_scalar($label) ? (string) $label : null;
                }
            }
        } catch (\Throwable) {
            // Same as the search itself: a failing service leaves the field as before.
        }

        return null;
    }

    /**
     * Applies a colsSDMask* value to a label, but ONLY when it is a real
     * (non-default) mask — otherwise returns $value untouched, including its
     * original type/null-ness. This keeps a pre-existing config (no
     * colsSDMask* set → 'defaultMask') byte-identical to before masks
     * existed: raw data_get() output, never coerced to a string.
     */
    protected function sdApplyMask(mixed $value, string $mask): mixed
    {
        if ($mask === 'defaultMask') {
            return $value;
        }

        return SearchDropdownMask::format($value, $mask);
    }
}
