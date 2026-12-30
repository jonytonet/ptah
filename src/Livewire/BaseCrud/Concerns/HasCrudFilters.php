<?php

declare(strict_types=1);

namespace Ptah\Livewire\BaseCrud\Concerns;

use Carbon\Carbon;
use Ptah\DTO\FilterDTO;
use Ptah\Services\Crud\FilterService;
use Ptah\Support\ManyToMany;
use Ptah\Support\MoneyInput;
use Ptah\Support\Scalar;
use Ptah\Support\ServerOnly;

/**
 * Handles all filter-related functionality: sort, search, date filters,
 * advanced search, search history, named filters and filter badge summary.
 */
trait HasCrudFilters
{
    /**
     * Operators accepted from the URL query string (?f[field][op]=...). Anything
     * outside this allowlist falls back to '=' — matches what the filter
     * strategies (src/Services/Crud/Filters/*Strategy.php) actually support.
     */
    private const URL_FILTER_OPERATORS = ['=', '!=', '>', '>=', '<', '<=', 'LIKE', 'NOT LIKE', 'IN', 'NOT IN', 'BETWEEN'];
    // ── Table sorting ──────────────────────────────────────────────────────────

    public function sortBy(string $column): void
    {
        // A allowlist do updatedSort() so roda quando a PROPRIEDADE e
        // atualizada pelo cliente; um valor que entra por este metodo nao
        // dispara o hook. Sem esta guarda, `sortBy('password')` ordenava por uma
        // coluna fora da config — o oraculo que o comentario do updatedSort()
        // descreve e que so estava fechado pela outra porta.
        if (! $this->sortColumnIsAllowed($column)) {
            return;
        }

        if ($this->sort === $column) {
            $this->direction = $this->direction === 'ASC' ? 'DESC' : 'ASC';
        } else {
            $this->sort = $column;
            $this->direction = 'ASC';
        }

        $this->resetPage();
        $this->savePreferences();
    }

    /**
     * The one allowlist both entry points to `$sort` go through.
     */
    protected function sortColumnIsAllowed(string $column): bool
    {
        // Ordenar por um atributo `$hidden` revela o valor pela ordem das linhas.
        if (in_array($column, $this->hiddenModelAttributes(), true)) {
            return false;
        }

        return $column === 'id'
            || in_array($column, array_column($this->sortableColumns(), 'sortBy'), true);
    }

    /**
     * Livewire hook for the card view's sort select (`wire:model.live="sort"`).
     *
     * sortBy() cannot serve a select: it TOGGLES direction when the same column
     * comes back, which is right for a clickable table header and wrong for a
     * dropdown — re-picking the option you already have would silently reverse
     * the listing. Choosing a column here keeps the current direction and only
     * carries the side effects a new ordering needs.
     *
     * The value arrives from the client, so it is validated against the same
     * allowlist the select was built from; anything else falls back to the key.
     * Without this, `$wire.set('sort', ...)` could name a column the user is
     * not allowed to read and use the ordering as an oracle for it.
     */
    public function updatedSort(): void
    {
        if (! $this->sortColumnIsAllowed($this->sort)) {
            $this->sort = $this->defaultSort()[0];
        }

        $this->resetPage();
        $this->savePreferences();
    }

    /**
     * Flips ASC/DESC without changing the column — the card view's counterpart
     * to clicking an already-sorted table header.
     */
    public function toggleSortDirection(): void
    {
        $this->direction = $this->direction === 'ASC' ? 'DESC' : 'ASC';

        $this->resetPage();
        $this->savePreferences();
    }

    /**
     * Guards the direction against a client write. `$direction` is bound in the
     * view and interpolated into ORDER BY; Laravel's orderBy() throws on
     * anything but asc/desc, so an unchecked value turns a listing into a 500.
     */
    public function updatedDirection(): void
    {
        $this->direction = strtoupper($this->direction) === 'ASC' ? 'ASC' : 'DESC';

        $this->resetPage();
        $this->savePreferences();
    }

    // ── Watchers ───────────────────────────────────────────────────────────────

    public function updatedSearch(): void
    {
        $this->resetPage();
        $this->savePreferences();
    }

    public function updatedFilters(): void
    {
        // Touching the filter panel discards any active URL filters — the
        // panel takes over from that point on (URL filters are not persisted).
        if (! empty($this->urlFilters)) {
            $this->urlFilters = [];
        }
        $this->resetPage();
        $this->buildTextFilter();
        $this->savePreferences();
    }

    public function updatedFilterOperators(mixed $value = null, ?string $key = null): void
    {
        // "between" (1.64.1) holds a pair [from, to]: switching to it keeps the
        // value typed as "from"; switching away keeps "from" as the value.
        if (is_string($key) && $key !== '' && ! str_contains($key, '.')) {
            $current = $this->filters[$key] ?? null;
            if (strtoupper((string) $value) === 'BETWEEN') {
                if (! is_array($current)) {
                    $this->filters[$key] = [is_scalar($current) ? (string) $current : '', ''];
                }
            } elseif (is_array($current) && ! $this->filterAllowsMultiple($this->findColByField($key))) {
                $first = array_values($current)[0] ?? '';
                $this->filters[$key] = is_scalar($first) ? (string) $first : '';
            }
            $this->buildTextFilter();
        }
        $this->resetPage();
        $this->savePreferences();
    }

    public function updatedDateRanges(): void
    {
        if (! empty($this->urlFilters)) {
            $this->urlFilters = [];
        }
        $this->resetPage();
        $this->buildTextFilter();
        $this->savePreferences();
    }

    public function updatedDateRangeOperators(): void
    {
        $this->resetPage();
        $this->savePreferences();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
        $this->savePreferences();
    }

    // ── Filter panel ───────────────────────────────────────────────────────────

    public function toggleFilters(): void
    {
        $this->showFilters = ! $this->showFilters;
    }

    public function clearFilters(): void
    {
        if (! empty($this->urlFilters)) {
            $this->urlFilters = [];
        }
        $this->filters = [];
        $this->filterOperators = [];
        $this->dateRanges = [];
        $this->dateRangeOperators = [];
        $this->sdSearches = [];
        $this->sdResults = [];
        $this->sdLabels = [];
        $this->sdFilterLabels = [];
        $this->quickDateFilter = '';
        $this->textFilter = [];
        $this->advancedSearchActive = false;
        $this->search = '';
        $this->chartFilters = [];
        $this->resetPage();
        $this->savePreferences();
    }

    public function setViewDensity(string $density): void
    {
        $allowed = ['global', 'compact', 'comfortable', 'spacious'];
        if (! in_array($density, $allowed, true)) {
            return;
        }
        $this->viewDensity = $density;
        $this->savePreferences();
    }

    /**
     * Switches the listing layout: 'auto' (follow the viewport), or an explicit
     * 'table'/'cards' pin that holds on every screen size.
     */
    public function setViewMode(string $mode): void
    {
        $allowed = ['auto', 'table', 'cards'];
        if ($this->kanbanEnabled()) {
            $allowed[] = 'kanban';
        }
        if ($this->calendarEnabled()) {
            $allowed[] = 'calendar';
        }

        if (! in_array($mode, $allowed, true)) {
            return;
        }
        $this->viewMode = $mode;
        $this->savePreferences();
    }

    // ── Active filter badge summary ────────────────────────────────────────────

    /**
     * Builds the badge array for active filter display.
     * Called whenever filters / dateRanges / quickDateFilter changes.
     */
    public function buildTextFilter(): void
    {
        $badges = [];
        $cols = $this->crudConfig['cols'] ?? [];

        // Map field → label
        $labelMap = [];
        foreach ($cols as $col) {
            $labelMap[$col['colsNomeFisico'] ?? ''] = $col['colsNomeLogico'] ?? $col['colsNomeFisico'] ?? '';
        }

        foreach ($this->filters as $field => $value) {
            if ($value === null || $value === '' || $value === []) {
                continue;
            }
            $label = $labelMap[$field] ?? $field;
            $shown = match ($value) {
                self::FILTER_EMPTY => trans('ptah::ui.filters_op_is_null'),
                self::FILTER_FILLED => trans('ptah::ui.filters_op_is_not_null'),
                default => $this->filterChipValue((string) $field, $value),
            };
            // An empty "between" pair (1.64.1) is no filter.
            if ($shown === '') {
                continue;
            }
            $badges[] = ['label' => $label, 'field' => $field, 'value' => $shown];
        }

        // "vazio" / "tem valor" escolhido no operador (texto, numero,
        // searchdropdown): sem valor digitado, e antes nao virava etiqueta.
        foreach ($this->filterOperators as $field => $op) {
            if (FilterService::isNullOperator(is_string($op) ? $op : null) && ($this->filters[$field] ?? '') === '') {
                $badges[] = [
                    'label' => $labelMap[$field] ?? $field,
                    'field' => $field,
                    'value' => trans(strtoupper((string) $op) === 'IS NULL' || strtoupper((string) $op) === 'NULL' ? 'ptah::ui.filters_op_is_null' : 'ptah::ui.filters_op_is_not_null'),
                ];
            }
        }

        foreach ($this->dateRanges as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            // Determine base field (_start/_end/_from/_to)
            $field = preg_replace('/_(start|end|from|to)$/', '', $key);
            $label = $labelMap[$field] ?? $field;
            $suffix = str_ends_with($key, '_start') || str_ends_with($key, '_from')
                ? trans('ptah::ui.date_range_from_label')
                : trans('ptah::ui.date_range_to_label');
            $badges[] = ['label' => "{$label} {$suffix}", 'field' => $key, 'value' => $value];
        }

        if ($this->quickDateFilter !== '') {
            $labels = [
                'today' => trans('ptah::ui.date_today'),
                'yesterday' => trans('ptah::ui.date_yesterday'),
                'last7' => trans('ptah::ui.date_last7'),
                'last30' => trans('ptah::ui.date_last30'),
                'week' => trans('ptah::ui.date_week'),
                'month' => trans('ptah::ui.date_month'),
                'lastMonth' => trans('ptah::ui.date_last_month'),
                'quarter' => trans('ptah::ui.date_quarter'),
                'year' => trans('ptah::ui.date_year'),
            ];
            $badges[] = [
                'label' => trans('ptah::ui.filter_period_label'),
                'field' => 'quickDate',
                'value' => $labels[$this->quickDateFilter] ?? $this->quickDateFilter,
            ];
        }

        $this->textFilter = $badges;
    }

    /**
     * "Filtrar por este valor" (botao da celula, 1.46.0). O valor vem do
     * REGISTRO, nao do texto da celula: "R$ 1.234,56" filtra 1234.56, "Ativo"
     * filtra `active`, um nome de cliente filtra o id dele. Sem valor, filtra
     * os vazios. So colunas filtraveis, e o registro e buscado pela mesma
     * consulta da listagem (empresa, escopos, filtros travados).
     */
    public function filterByCell(int|string $rowId, string $field): void
    {
        $col = $this->findColByField($field);
        if (! $col || in_array($field, $this->deniedColumns, true) || ! $this->fieldIsFilterable($field)
            || ! in_array($col['colsIsFilterable'] ?? false, [true, 'S', 1, '1'], true)
            || in_array($col['colsTipo'] ?? '', ['action', 'manytomany'], true)) {
            return;
        }

        $model = $this->resolveEloquentModel();
        if (! $model) {
            return;
        }

        try {
            [$query] = $this->buildBaseQuery($model);
            $record = $query->where($model->getQualifiedKeyName(), $rowId)->first();
        } catch (\Throwable) {
            return;
        }

        if (! $record) {
            return;
        }

        $raw = Scalar::of($record->getAttribute($field));
        $type = (string) ($col['colsTipo'] ?? 'text');

        unset($this->filters[$field], $this->filterOperators[$field]);

        if ($raw === null || $raw === '') {
            $this->filterOperators[$field] = 'IS NULL';
        } elseif (in_array($type, ['date', 'datetime', 'datetime-local'], true)) {
            $day = \Illuminate\Support\Carbon::parse($raw)->toDateString();
            $this->dateRanges[$field.'_start'] = $day;
            $this->dateRanges[$field.'_end'] = $day;
        } elseif ($type === 'select') {
            $this->filters[$field] = (string) $raw;
            $this->filterOperators[$field] = '=';
        } elseif ($this->isCentsColumn($col) && is_numeric($raw)) {
            // Em reais (1.62.0): o filtro converte reais em centavos, e o chip
            // mostra "2160.00", nao 216000.
            $this->filters[$field] = MoneyInput::fromCents((int) $raw);
            $this->filterOperators[$field] = '=';
        } elseif (is_scalar($raw)) {
            $this->filters[$field] = (string) $raw;
            $this->filterOperators[$field] = '=';
        } else {
            return;
        }

        $this->updatedFilters();
    }

    /**
     * What a filter chip shows (1.61.0): the name the person chose, not the
     * stored id or code — "Categoria: Vacinação", not "Categoria: 8"; "Situação:
     * Aberto", not "open".
     */
    protected function filterChipValue(string $field, mixed $value): mixed
    {
        // "entre" (1.64.1): "100 – 500", or one side, "≥ 100" / "≤ 500".
        if (is_array($value) && strtoupper((string) ($this->filterOperators[$field] ?? '')) === 'BETWEEN') {
            $pair = array_values($value);
            $from = is_scalar($pair[0] ?? null) ? trim((string) $pair[0]) : '';
            $to = is_scalar($pair[1] ?? null) ? trim((string) $pair[1]) : '';

            return match (true) {
                $from !== '' && $to !== '' => $from.' – '.$to,
                $from !== '' => '≥ '.$from,
                $to !== '' => '≤ '.$to,
                default => '',
            };
        }

        // Mais de um valor (1.63.0): "Agro Vida, Mundo Animal".
        if (is_array($value)) {
            $labels = is_array($this->sdFilterLabels[$field] ?? null) ? $this->sdFilterLabels[$field] : [];

            return implode(', ', array_map(
                fn (string $v) => (string) ($labels[$v] ?? $this->filterChipValue($field, $v)),
                $this->filterValueList($value),
            ));
        }

        $label = $this->sdFilterLabels[$field] ?? null;
        if (is_scalar($label) && (string) $label !== '') {
            return $label;
        }

        $options = $this->findColByField($field)['colsSelect'] ?? null;
        if (is_array($options) && is_scalar($value)) {
            $found = array_search((string) $value, array_map('strval', $options), true);
            if (is_string($found)) {
                return $found;
            }
        }

        return $value;
    }

    /**
     * Whether a field of the panel is filtering (1.64.2) — a value, a pair of
     * "between", "is empty / has value", or (a date) one edge of its range.
     * The filter dialog lights its block up and offers its own "clear".
     */
    #[ServerOnly]
    public function filterFieldActive(string $field): bool
    {
        $value = $this->filters[$field] ?? null;
        if (is_array($value)) {
            foreach ($value as $v) {
                if (is_scalar($v) && trim((string) $v) !== '') {
                    return true;
                }
            }
        } elseif (is_scalar($value) && trim((string) $value) !== '') {
            return true;
        }
        $op = $this->filterOperators[$field] ?? null;
        if (FilterService::isNullOperator(is_string($op) ? $op : null)) {
            return true;
        }

        return trim((string) ($this->dateRanges[$field.'_start'] ?? '')) !== ''
            || trim((string) ($this->dateRanges[$field.'_end'] ?? '')) !== '';
    }

    /**
     * Clears one field of the panel (1.64.2, the "clear" of its block): its
     * value, operator, date range and searchdropdown label — and the filters
     * that depend on it.
     */
    public function clearFilterField(string $field): void
    {
        unset(
            $this->filters[$field],
            $this->filterOperators[$field],
            $this->dateRanges[$field.'_start'],
            $this->dateRanges[$field.'_end'],
            $this->dateRangeOperators[$field.'_start'],
            $this->dateRangeOperators[$field.'_end'],
            $this->sdFilterLabels[$field],
        );
        $this->resetSdFilterDependents($field);
        $this->buildTextFilter();
        $this->resetPage();
        $this->savePreferences();
    }

    public function removeTextFilterBadge(string $field): void
    {
        // Check if it is a date range key
        if (preg_match('/_(start|end|from|to)$/', $field)) {
            unset($this->dateRanges[$field]);
        } elseif ($field === 'quickDate') {
            $this->quickDateFilter = '';
        } else {
            unset($this->filters[$field]);

            // A chip of "is empty" / "has value" is the operator alone: left
            // behind, the chip and the filter stayed after the click.
            $operator = $this->filterOperators[$field] ?? null;
            if (FilterService::isNullOperator(is_string($operator) ? $operator : null)) {
                unset($this->filterOperators[$field]);
            }
        }

        $this->buildTextFilter();
        $this->resetPage();
    }

    // ── Quick date filter ──────────────────────────────────────────────────────

    public function applyQuickDateFilter(string $period): void
    {
        if (! empty($this->urlFilters)) {
            $this->urlFilters = [];
        }
        $this->quickDateFilter = ($this->quickDateFilter === $period) ? '' : $period;
        $this->resetPage();
        $this->buildTextFilter();
        $this->savePreferences();
    }

    public function updatedQuickDateFilter(): void
    {
        $this->resetPage();
        $this->buildTextFilter();
    }

    /**
     * Returns [from, to] date strings for the selected period.
     *
     * @return array{0: string, 1: string}
     */
    protected function getQuickDateRange(string $period): array
    {
        $now = Carbon::now();
        $copy = $now->copy();

        return match ($period) {
            'today' => [$now->startOfDay()->toDateTimeString(),             $copy->endOfDay()->toDateTimeString()],
            'yesterday' => [$now->subDay()->startOfDay()->toDateTimeString(),   $now->copy()->endOfDay()->toDateTimeString()],
            'last7' => [$now->subDays(7)->startOfDay()->toDateTimeString(), $copy->endOfDay()->toDateTimeString()],
            'last30' => [$now->subDays(30)->startOfDay()->toDateTimeString(), $copy->endOfDay()->toDateTimeString()],
            'week' => [$now->startOfWeek()->toDateTimeString(),            $copy->endOfWeek()->toDateTimeString()],
            'month' => [$now->startOfMonth()->toDateTimeString(),           $copy->endOfMonth()->toDateTimeString()],
            'lastMonth' => [$now->subMonth()->startOfMonth()->toDateTimeString(), $now->copy()->endOfMonth()->toDateTimeString()],
            'quarter' => [$now->startOfQuarter()->toDateTimeString(),         $copy->endOfQuarter()->toDateTimeString()],
            'year' => [$now->startOfYear()->toDateTimeString(),            $copy->endOfYear()->toDateTimeString()],
            default => ['', ''],
        };
    }

    // ── Advanced search ────────────────────────────────────────────────────────

    public function toggleAdvancedSearch(): void
    {
        $this->advancedSearchActive = ! $this->advancedSearchActive;

        if (! $this->advancedSearchActive) {
            $this->advancedSearchFields = [];
        }

        $this->savePreferences();
    }

    public function addAdvancedSearchField(string $field, string $operator, mixed $value, string $logic = 'AND'): void
    {
        $this->advancedSearchFields[] = compact('field', 'operator', 'value', 'logic');
        $this->resetPage();
        $this->buildTextFilter();
    }

    public function removeAdvancedSearchField(int $index): void
    {
        array_splice($this->advancedSearchFields, $index, 1);
        $this->resetPage();
        $this->buildTextFilter();
    }

    // ── Search history ─────────────────────────────────────────────────────────

    protected function addToSearchHistory(string $term): void
    {
        $term = trim($term);

        if ($term === '') {
            return;
        }

        // Remove duplicates and put at beginning
        $this->searchHistory = array_values(array_filter(
            $this->searchHistory,
            fn ($t) => $t !== $term
        ));

        array_unshift($this->searchHistory, $term);

        // Limit to 10 entries
        $this->searchHistory = array_slice($this->searchHistory, 0, 10);
    }

    public function clearSearchHistory(): void
    {
        $this->searchHistory = [];
        $this->savePreferences();
    }

    // ── Named filters ──────────────────────────────────────────────────────────

    public function saveNamedFilter(string $name): void
    {
        if ($name === '') {
            return;
        }

        $this->savedFilters[$name] = array_filter($this->filters);
        $this->savingFilterName = null;
        $this->savePreferences();
    }

    public function loadNamedFilter(string $name): void
    {
        if (isset($this->savedFilters[$name])) {
            $this->filters = $this->savedFilters[$name];
            $this->resetPage();
        }
    }

    public function deleteNamedFilter(string $name): void
    {
        unset($this->savedFilters[$name]);
        $this->savePreferences();
    }

    // ── URL filters (?f[field]=value) ──────────────────────────────────────────

    /**
     * Reads `?f[...]` from the current request and normalises it into
     * `$this->urlFilters` — a `[field => ['op' => string, 'val' => mixed]]` map.
     *
     * Supported query formats:
     *   - `f[field]=value`                      → operator `=`
     *   - `f[field][op]=LIKE&f[field][val]=x`    → explicit operator
     *   - `f[field][]=1&f[field][]=2`            → list, operator `IN`
     *
     * Fields not present in `allowedFilterFields()` are silently ignored, and
     * operators outside the allowlist fall back to `=`. Never persisted (not
     * part of savePreferences()) and always overridden the moment the user
     * touches the filter panel (see updatedFilters()/clearFilters()/etc.).
     */
    protected function captureUrlFilters(): void
    {
        $raw = request()->query('f', []);

        if (! is_array($raw) || empty($raw)) {
            $this->urlFilters = [];

            return;
        }

        $allowed = $this->allowedFilterFields();
        $captured = [];

        foreach ($raw as $field => $spec) {
            if (! is_string($field) || ! in_array($field, $allowed, true)) {
                continue;
            }

            if (is_array($spec) && array_key_exists('val', $spec)) {
                // Explicit operator: f[field][op]=...&f[field][val]=...
                $op = is_string($spec['op'] ?? null) ? strtoupper(trim($spec['op'])) : '=';
                $val = $spec['val'];

                // val must be a scalar or a flat list of scalars. A smuggled
                // nested structure (e.g. ?f[field][val][][sub]=1) would reach
                // whereIn()/whereBetween() or the banner's implode() as a
                // non-scalar and blow up the request — discard the whole
                // filter for this field instead.
                if (is_array($val) && array_filter($val, fn ($v) => ! is_scalar($v)) !== []) {
                    continue;
                }
            } elseif (is_array($spec)) {
                // Plain list: f[field][]=1&f[field][]=2 → IN. Non-scalar items
                // (e.g. a smuggled ?f[field][][sub]=1) are dropped individually;
                // the rest of the list is still usable.
                $op = 'IN';
                $val = array_values(array_filter($spec, 'is_scalar'));
            } else {
                $op = '=';
                $val = $spec;
            }

            if (! in_array($op, self::URL_FILTER_OPERATORS, true)) {
                $op = '=';
            }

            // BETWEEN as a CSV string ("10,50") — same convention already
            // accepted by FilterService::processDateRangeFilters()/strategies.
            if ($op === 'BETWEEN' && is_string($val) && str_contains($val, ',')) {
                $val = array_map('trim', explode(',', $val, 2));
            }

            if ($val === null || $val === '' || (is_array($val) && empty($val))) {
                continue;
            }

            $captured[$field] = ['op' => $op, 'val' => $val];
        }

        $this->urlFilters = $captured;
    }

    /**
     * Whitelist of fields that may be driven by URL filters: CRUD columns
     * flagged colsIsFilterable (same notion of "filterable" the panel itself
     * uses — see _filter-panel.blade.php / CrudConfig::filterableCols()) plus
     * custom filter fields (field / colRelation), which are always filterable
     * by definition.
     *
     * @return string[]
     */
    protected function allowedFilterFields(): array
    {
        $fields = [];

        foreach ($this->crudConfig['cols'] ?? [] as $col) {
            if (! empty($col['colsNomeFisico']) && $this->ptahBool($col['colsIsFilterable'] ?? false)) {
                $fields[] = $col['colsNomeFisico'];
            }
        }

        foreach ($this->crudConfig['customFilters'] ?? [] as $cf) {
            if (! empty($cf['field'])) {
                $fields[] = $cf['field'];
            }
            if (! empty($cf['colRelation'])) {
                $fields[] = $cf['colRelation'];
            }
        }

        // The record itself: what a relation link opens (1.73.0, colsRelacaoLink).
        $fields[] = 'id';

        return array_values(array_diff(array_unique($fields), $this->deniedColumns, $this->hiddenModelAttributes()));
    }

    /**
     * Converts the captured `$this->urlFilters` into FilterDTO[], ready for
     * FilterService::applyFilters() — same DTO/service used by the normal
     * filter panel flow (buildActiveFilters()).
     *
     * @return FilterDTO[]
     */
    protected function buildUrlFilterDtos(): array
    {
        $dtos = [];

        foreach ($this->urlFilters as $field => $spec) {
            // The links have their own filter (filterByLinks).
            if (ManyToMany::is($this->findColByField((string) $field))) {
                continue;
            }
            $op = $spec['op'];
            $val = $spec['val'];
            $sample = is_array($val) ? ($val[0] ?? '') : $val;

            // IN / NOT IN always go through the array strategy. Everything
            // else is resolved from the real column config.
            $type = in_array($op, ['IN', 'NOT IN'], true)
                ? 'array'
                : $this->resolveUrlFilterType((string) $field, $sample);

            // BETWEEN only has a real implementation in Numeric/DateFilterStrategy
            // (both explicitly whereBetween() an array value). Every other type
            // (text, boolean, …) falls through to TextFilterStrategy's default
            // `$query->where($field, $operator, $value)` — and 'BETWEEN' is NOT
            // one of Laravel's recognised where() operators, so the query
            // builder silently swaps it: `where($field, '=', 'BETWEEN')`. That
            // is a silent wrong-result bug (0 rows, no exception), not merely an
            // unsupported operator — discard the filter instead of risking it.
            if ($op === 'BETWEEN' && ! in_array($type, ['number', 'date', 'datetime'], true)) {
                continue;
            }

            $dtos[] = new FilterDTO(field: (string) $field, value: $val, operator: $op, type: $type);
        }

        return $dtos;
    }

    /**
     * Resolves the FilterDTO type for a URL-filtered field from the REAL
     * column config — same source of truth buildActiveFilters() uses via
     * findColByField() — so the type is never guessed from the field's name.
     *
     * Relation columns (colsRelacao + colsRelacaoExibe — the same pair
     * buildActiveFilters() checks, regardless of colsTipo: `searchdropdown`,
     * `select`, or any future relation widget) are always resolved to
     * 'number': the URL passes the FK id, which is filtered directly on the
     * raw numeric column — never a whereHas() text search. This also covers
     * the "_id" naming heuristic bug: a PLAIN numeric "_id" column
     * (colsTipo=number, no colsRelacao) is not a relation and correctly stays
     * 'number' via the colsTipo branch below.
     *
     * Falls back to FilterDTO::inferType()'s naming heuristic only when the
     * field has no column config at all (e.g. a customFilters-only field),
     * sampling the first element for BETWEEN's [from, to] pairs so it is not
     * mistaken for an IN list.
     *
     * colsTipo values found in the package (docs/Configuration.md,
     * CrudConfigGenerator): text, textarea, number, date, datetime, select,
     * searchdropdown, boolean, file, image (+ 'action', never filterable).
     * Only number/date/datetime map to a type-specific strategy; everything
     * else (textarea, select, file, image — genuinely textual/opaque data,
     * not a relation) falls back to 'text', which buildUrlFilterDtos() then
     * guards against an incompatible BETWEEN.
     */
    protected function resolveUrlFilterType(string $field, mixed $sample): string
    {
        $col = $this->findColByField($field);

        if (! $col) {
            return FilterDTO::inferType($field, $sample);
        }

        if (! empty($col['colsRelacao']) && ! empty($col['colsRelacaoExibe'])) {
            return 'number';
        }

        return match ($col['colsTipo'] ?? 'text') {
            'number' => 'number',
            'date' => 'date',
            'datetime' => 'datetime',
            'boolean' => 'boolean',
            default => 'text',
        };
    }

    /**
     * Discards the active URL filters (banner "Clear" button). Preferences
     * are untouched since URL filters were never written to them.
     */
    public function clearUrlFilters(): void
    {
        $this->urlFilters = [];
        $this->resetPage();
    }
}
