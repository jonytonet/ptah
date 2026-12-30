<?php

declare(strict_types=1);

namespace Ptah\Livewire\BaseCrud\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\QueryException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Ptah\Contracts\CrudQueryScope;
use Ptah\DTO\FilterDTO;
use Ptah\Enums\CrudConfigEnums;
use Ptah\Models\UserPreference;
use Ptah\Services\Crud\FilterService;
use Ptah\Support\CrudJoins;
use Ptah\Support\ManyToMany;
use Ptah\Support\MoneyInput;
use Ptah\Support\PtahMask;
use Ptah\Support\RelationPath;
use Ptah\Support\ServerOnly;
use Ptah\Support\SqlIdentifier;
use Ptah\Support\TableColumns;

/**
 * Handles data querying: paginated rows, aggregates (totals), joins,
 * sort-by-relation, model resolution and filter building.
 */
trait HasCrudQuery
{
    // ── Computed properties ────────────────────────────────────────────────────

    /**
     * Returns paginated data applying all active filters.
     * Includes error recovery: clears corrupted preferences and returns an empty list.
     */
    #[Computed]
    #[ServerOnly]
    public function rows(): LengthAwarePaginator
    {
        $modelInstance = $this->resolveEloquentModel();

        if (! $modelInstance) {
            return new LengthAwarePaginator([], 0, $this->safePerPage());
        }

        try {
            [$query, $joinedTables] = $this->buildBaseQuery($modelInstance);

            // Record the search term in history (side effect kept out of
            // buildBaseQuery so it is not duplicated by totals/export/print).
            if ($this->search !== '') {
                $this->addToSearchHistory($this->search);
            }

            $this->applyGroupingAndSort($query, $modelInstance, $joinedTables);

            return $query->paginate($this->safePerPage());

        } catch (QueryException $e) {
            // Clear potentially corrupted preferences
            $userId = Auth::id();
            if ($userId) {
                UserPreference::remove($userId, $this->preferencesKey());
                UserPreference::remove($userId, 'crud.'.$this->model);
                $this->cacheService->forgetPreferences($userId, $this->model);
            }

            Log::error('Ptah BaseCrud: error loading data', [
                'model' => $this->model,
                'search' => $this->search,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            // Para o handler do host (Sentry, Flare...): o log sozinho passava
            // despercebido.
            report($e);

            // Um toast, nao um flash: nenhuma view do BaseCrud mostrava o flash,
            // e o erro virava uma lista vazia sem aviso (1.46.1).
            $this->dispatch('ptah-toast',
                title: $this->search !== ''
                    ? trans('ptah::ui.crud_search_error', ['term' => Str::limit($this->search, 40)])
                    : trans('ptah::ui.crud_load_error'),
                color: 'danger',
            );

            return new LengthAwarePaginator([], 0, $this->safePerPage(), 1, [
                'path' => request()->url(),
            ]);
        }
    }

    /**
     * Column totals keyed by field — what `$totData` has always been, for the
     * group-break subtotals and host views (`$totData['total_value']`).
     *
     * A field declared twice (sum AND avg of `total_value`, the docs' own
     * example) keeps its FIRST aggregate here; until 1.43.0 the last one
     * overwrote it, and the footer showed the average under "Total" as if it
     * were the total. Every aggregate is in totalizadoresItems().
     *
     * @return array<string, mixed>
     */
    #[Computed]
    #[ServerOnly]
    public function totalizadoresData(): array
    {
        return self::totalsByField($this->totalizadoresItems());
    }

    /**
     * Every configured total, in order — one entry per field + aggregate.
     *
     * @return list<array{field: string, aggregate: string, value: mixed}>
     */
    #[Computed]
    #[ServerOnly]
    public function totalizadoresItems(): array
    {
        $totConfig = $this->crudConfig['totalizadores'] ?? [];

        if (empty($totConfig['enabled']) || empty($totConfig['columns'])) {
            return [];
        }

        $modelInstance = $this->resolveEloquentModel();

        if (! $modelInstance) {
            return [];
        }

        // Same filtered query as the listing (search, company, locked, whereHas,
        // date ranges, custom filters all included) so the totals always match
        // the rows the user is actually seeing. No grouping/sort needed here.
        [$baseQuery] = $this->buildBaseQuery($modelInstance);

        $items = [];
        $sources = [];
        $seen = [];

        foreach ($totConfig['columns'] as $totCol) {
            $field = $totCol['field'] ?? null;
            $aggregate = (string) ($totCol['aggregate'] ?? 'sum');

            // Column comes from config → guard before it reaches the aggregate
            // (sum/avg/… interpolate it as an identifier).
            if (! $field || ! SqlIdentifier::isSafe((string) $field)) {
                continue;
            }

            // O mesmo par declarado duas vezes e um so.
            if (isset($seen[$field.':'.$aggregate])) {
                continue;
            }
            $seen[$field.':'.$aggregate] = true;

            // With a JOIN, `count(id)` is ambiguous (an SQL error on every
            // database) and an alias (`zone_name`) is no column at all: the
            // JOIN column aggregates its `colsSource`, a column of the table
            // is qualified by it.
            $items[] = [
                'field' => (string) $field,
                'aggregate' => $aggregate,
                'value' => null,
            ];
            $sources[] = $this->totalizerColumn((string) $field, $modelInstance);
        }

        foreach ($this->aggregateValues($baseQuery, $items, $sources) as $i => $value) {
            $items[$i]['value'] = $value;
        }

        return $items;
    }

    /**
     * The values of the totals, in ONE query: each aggregate reads the whole
     * filtered table, so one query per total made the footer cost more than
     * the listing on a large table.
     *
     * A query that groups, limits, or is a union gives more than one row (or
     * reads part of them), which only Laravel's own aggregates handle: there,
     * one query per total.
     *
     * @param  list<array{field: string, aggregate: string, value: mixed}>  $items
     * @param  list<string>  $sources
     * @return array<int, mixed>
     */
    private function aggregateValues(Builder $query, array $items, array $sources): array
    {
        $known = array_filter($items, fn (array $item): bool => in_array($item['aggregate'], ['sum', 'count', 'avg', 'max', 'min'], true));

        if ($known === []) {
            return [];
        }

        $base = $query->toBase();
        $raw = [];

        if ($base->groups || $base->havings || $base->unions || $base->distinct || $base->limit !== null || $base->offset !== null) {
            foreach ($known as $i => $item) {
                $raw[$i] = (clone $base)->{$item['aggregate']}($sources[$i]);
            }
        } else {
            $grammar = $base->getGrammar();
            $base = $base->cloneWithout(['columns', 'orders'])->cloneWithoutBindings(['select', 'order']);
            foreach ($known as $i => $item) {
                $base->selectRaw($item['aggregate'].'('.$grammar->wrap($sources[$i]).') as '.$grammar->wrap('ptah_total_'.$i));
            }
            $row = (array) $base->first();
            foreach ($known as $i => $item) {
                $raw[$i] = $row['ptah_total_'.$i] ?? null;
            }
        }

        foreach ($raw as $i => $value) {
            $raw[$i] = match ($known[$i]['aggregate']) {
                'sum' => $value ?: 0,
                'count' => (int) $value,
                'avg' => round((float) $value, 2),
                default => $value,
            };
        }

        return $raw;
    }

    /** The SQL column a total aggregates: a JOIN column's `colsSource`, or the table's column, qualified. */
    protected function totalizerColumn(string $field, Model $modelInstance): string
    {
        foreach ($this->crudConfig['cols'] ?? [] as $col) {
            if (is_array($col) && ($col['colsNomeFisico'] ?? null) === $field && ($col['colsTipo'] ?? '') !== 'action'
                && ! empty($col['colsSource']) && SqlIdentifier::isSafe((string) $col['colsSource'])) {
                return (string) $col['colsSource'];
            }
        }

        return TableColumns::qualify($modelInstance, $field);
    }

    /**
     * @param  list<array{field: string, aggregate: string, value: mixed}>  $items
     * @return array<string, mixed>
     */
    protected static function totalsByField(array $items): array
    {
        $out = [];
        foreach ($items as $item) {
            if (! array_key_exists($item['field'], $out)) {
                $out[$item['field']] = $item['value'];
            }
        }

        return $out;
    }

    // ── Shared query building ───────────────────────────────────────────────────

    /**
     * Builds the fully-filtered query (WHERE / JOIN / eager-load / soft-delete /
     * search / form filters / date ranges / quick date / custom filters), WITHOUT
     * grouping, sorting or pagination.
     *
     * This is the single source of truth shared by the listing (rows), totals,
     * export and the print screen — so any filter fix applies everywhere and the
     * numbers never diverge.
     *
     * @return array{0: Builder, 1: string[]} [query, joinedTables]
     */
    protected function buildBaseQuery(Model $modelInstance): array
    {
        /** @var Builder $query */
        $query = $modelInstance->newQuery();

        // JOINs configured via crudConfig['joins']
        $joinedTables = $this->applyJoins($query, $modelInstance);

        // Soft delete
        $usesSoftDeletes = in_array(SoftDeletes::class, class_uses_recursive($modelInstance));
        // A lixeira so onde a tela a oferece: `showTrashed` e gravavel pelo
        // cliente e mostrava os excluidos a qualquer leitor (1.41.11).
        if ($usesSoftDeletes && $this->showTrashed && $this->crudConfigAllows('restore')) {
            $query->onlyTrashed();
        }

        // Eager-load relationships visible in the table
        $relations = $this->getVisibleRelations();
        if (! empty($relations)) {
            $query->with($relations);
        }

        // Company filter (multi-tenant) — only applied when the column actually exists
        if ($this->companyFilter > 0) {
            $table = $modelInstance->getTable();
            $companyField = $this->crudConfig['companyField'] ?? 'company_id';
            if (Schema::hasColumn($table, $companyField)) {
                $query->where("{$table}.{$companyField}", $this->companyFilter);
            }
        }

        // Locked filters (master/detail): enforced on every query, immune to
        // clearFilters. Column names are config-driven → guarded.
        foreach ($this->lockedFilters as $lockedCol => $lockedVal) {
            if (SqlIdentifier::isSafe((string) $lockedCol)) {
                $query->where($lockedCol, $lockedVal);
            }
        }

        // External whereHas filter (pre-filtered by parent entity)
        $this->applyWhereHasPreFilter($query);

        // The host's scope (1.58.0)
        $this->applyHostScope($query);

        // Global search with OR across text fields and relations
        if ($this->search !== '') {
            // Sem as colunas em `$hidden`: a senha configurada como coluna de
            // formulario entrava no `LIKE %x%` da caixa de busca, e a busca
            // virava o mesmo oraculo dos filtros. (Nao e o getSearchableFields()
            // que alimenta esta busca — a primeira versao da correcao foi la, e
            // o teste pegou.)
            $hidden = $this->hiddenModelAttributes();
            $searchCols = array_values(array_filter(
                $this->crudConfig['cols'] ?? [],
                static fn (array $col): bool => ! in_array($col['colsNomeFisico'] ?? '', $hidden, true),
            ));
            // Cada coluna com os alvos REAIS onde buscar e o termo normalizado
            // pela mascara dela (1.46.1).
            $searchCols = array_map(fn (array $col): array => $col + [
                '_searchTargets' => $this->searchTargets($col),
                '_searchValue' => $this->maskedSearchValue($col, $this->search),
            ], $searchCols);

            $searchFilters = $this->filterService->buildGlobalSearchFilters(
                $searchCols,
                $this->search
            );

            if (! empty($searchFilters)) {
                $this->filterService->applyFilters($query, $searchFilters);
            }
        }

        // Form filters
        $activeFilters = $this->buildActiveFilters();
        if (! empty($activeFilters)) {
            $this->filterService->applyFilters($query, $activeFilters);
        }
        $this->filterByLinks($query);

        // Date ranges (standard ERP: _start/_end, legacy: _from/_to) — drop
        // entries whose base field (same suffix regex HasCrudFilters::buildTextFilter()
        // uses) is a denied column, so a stale dateRanges['cost_start'] left
        // over from before the column was gated cannot filter by it.
        //
        // And only a field the screen offers as a filter: `dateRanges` is
        // client-writable, and a forged `password_start`/`password_end` made a
        // range over the hash — the date strategy falls back to a raw
        // whereBetween when the bounds do not parse, so counting the rows was a
        // binary search over any column (audit of 28/09/2026, 1.41.7). The same
        // gate `filters` and the advanced search already go through.
        $dateRanges = array_filter(
            $this->dateRanges,
            function ($key) {
                $field = (string) preg_replace('/_(start|end|from|to)$/', '', (string) $key);

                // "Empty" / "has a value" on the date itself (1.64.1) replaces
                // its range: both together would never match.
                if (FilterService::isNullOperator(is_string($this->filterOperators[$field] ?? null) ? $this->filterOperators[$field] : null)) {
                    return false;
                }

                return ! in_array($field, $this->deniedColumns, true) && $this->fieldIsFilterable($field);
            },
            ARRAY_FILTER_USE_KEY
        );
        // Um intervalo (de/ate) numa coluna em centavos e em reais e numerico:
        // nao passa pela estrategia de data (1.62.0).
        $centsRanges = $this->centsRangeFilters($dateRanges);
        if ($centsRanges !== []) {
            $this->filterService->applyFilters($query, $centsRanges);
        }
        $dateRanges = array_filter($dateRanges, fn ($key) => ! $this->isCentsColumn($this->findColByField((string) preg_replace('/_(start|end|from|to)$/', '', (string) $key))), ARRAY_FILTER_USE_KEY);
        $drFilters = $this->filterService->processDateRangeFilters($dateRanges, $this->dateRangeOperators);
        if (! empty($drFilters)) {
            $this->filterService->applyFilters($query, $drFilters);
        }

        // Quick date filter — quickDateColumn is a public (client-settable) property,
        // so guard it as an identifier before it reaches whereBetween, AND
        // reject a denied column (a forged wire:model could otherwise point
        // it at a column the user may not read).
        // Only the configured column (or created_at) or one the screen offers as
        // a filter, and never a `$hidden` one (1.41.7).
        $quickCol = $this->quickDateColumn;
        $quickAllowed = $quickCol === ($this->crudConfig['quickDateColumn'] ?? 'created_at') || $this->fieldIsFilterable($quickCol);
        if ($this->quickDateFilter !== '' && $quickCol !== '' && SqlIdentifier::isSafe($quickCol) && $quickAllowed
            && ! in_array($quickCol, $this->deniedColumns, true) && ! in_array($quickCol, $this->hiddenModelAttributes(), true)) {
            [$from, $to] = $this->getQuickDateRange($this->quickDateFilter);
            if ($from && $to) {
                $query->whereBetween(TableColumns::qualify($query->getModel(), $quickCol), [$from, $to]);
            }
        }

        // Custom filters — skip entries whose field is overridden by a URL filter
        // (same override contract as buildActiveFilters() below), otherwise a
        // stale preference value would AND against the URL filter instead of
        // being replaced by it (e.g. status='inactive' from prefs AND
        // status='active' from ?f[status]=active → 0 rows).
        $customFilterConfig = $this->crudConfig['customFilters'] ?? [];
        if (! empty($this->urlFilters)) {
            $customFilterConfig = array_values(array_filter(
                $customFilterConfig,
                fn (array $cf) => ! array_key_exists((string) ($cf['field'] ?? ''), $this->urlFilters)
            ));
        }
        $cfFilters = $this->filterService->processCustomFilters($customFilterConfig, $this->filters);
        if (! empty($cfFilters)) {
            $this->filterService->applyFilters($query, $cfFilters);
        }

        // URL filters (?f[field]=value) — override the panel/preferences for the
        // fields they carry (buildActiveFilters() already skips those fields, so
        // this is not a duplicate AND). Company scope and locked filters above
        // are untouched — the URL can only narrow, never escape them.
        if (! empty($this->urlFilters)) {
            $urlDtos = $this->buildUrlFilterDtos();
            if (! empty($urlDtos)) {
                $this->filterService->applyFilters($query, $urlDtos);
            }
        }

        // The active tab (1.73.0)
        $this->applyTab($query);

        // The bars of the charts that are on (1.75.0)
        $this->applyCharts($query);

        return [$query, $joinedTables];
    }

    /**
     * Applies grouping (configGroupBy), group-break ordering and the user sort
     * (including sort-by-relation via JOIN) to an already-filtered query.
     * configGroupBy short-circuits the normal sort.
     *
     * @param  string[]  $joinedTables  Tables already joined by buildBaseQuery()
     */
    protected function applyGroupingAndSort(Builder $query, Model $modelInstance, array $joinedTables): void
    {
        // GROUP BY support (configGroupBy) — replaces the normal sort.
        // Guard the config-driven column; if unsafe, skip grouping and fall
        // through to the regular sort instead of building invalid/unsafe SQL.
        if (($groupBy = $this->crudConfig['groupBy'] ?? null) && SqlIdentifier::isSafe((string) $groupBy)) {
            $mainTable = $modelInstance->getTable();
            $grammar = $query->getQuery()->getGrammar();
            $select = [
                DB::raw("MIN({$mainTable}.id) as id"),
                "{$mainTable}.{$groupBy}",
            ];

            // groupByAggregates (1.57.0): a sum/count/avg/min/max per group,
            // under the column's own name — the cell shows it with its own
            // renderer. Before, only the grouped field and MIN(id) came back,
            // and a ranking or "revenue per client" needed a SQL view.
            foreach ($this->groupByAggregates((string) $groupBy) as [$function, $field, $alias]) {
                $expression = $field === '*' ? 'COUNT(*)' : $function.'('.$grammar->wrap("{$mainTable}.{$field}").')';
                $select[] = DB::raw($expression.' as '.$grammar->wrap($alias));
            }

            $query
                ->select($select)
                ->groupBy("{$mainTable}.{$groupBy}")
                ->orderBy("{$mainTable}.{$groupBy}", $this->direction);

            return;
        }

        // Group break (ScriptCase-style "quebra"): rows are kept individual,
        // but the break field becomes the primary sort so the view can emit
        // group headers and per-group subtotals. User sort stays secondary.
        if ($breakField = $this->crudConfig['groupBreak'] ?? null) {
            if (SqlIdentifier::isSafe($breakField)) {
                $query->orderBy(TableColumns::qualify($modelInstance, $breakField), 'asc');
            }
        }

        // Sorting (supports relation via JOIN)
        $relationInfo = $this->getOrderByRelationInfo($this->sort);

        if ($relationInfo) {
            [$rel, $displayCol, $fk, $relTable] = $relationInfo;
            $mainTable = $modelInstance->getTable();

            // Only add leftJoin if the table was not already joined via applyJoins()
            if (! in_array($relTable, $joinedTables)) {
                $query->leftJoin(
                    $relTable,
                    "{$mainTable}.{$fk}",
                    '=',
                    "{$relTable}.id"
                );

                // If applyJoins did not set a select, define one now to avoid ambiguous columns
                if (empty($joinedTables)) {
                    $query->select("{$mainTable}.*");
                }
            }

            $query->orderBy("{$relTable}.{$displayCol}", $this->direction);
        } else {
            $sortCol = $this->resolveSortColumn();
            $query->orderBy(TableColumns::qualify($modelInstance, $sortCol), $this->direction);
        }

        // A stable tie-break (1.67.6): rows with the same value (same status,
        // same client) came back in whatever order the database chose, which
        // can change between two pages — a row showed on page 1 and again on
        // page 2 while another never showed. The key, ascending, as the Rust
        // port does.
        $key = $modelInstance->getKeyName();
        if ($this->sort !== $key) {
            $query->orderBy(TableColumns::qualify($modelInstance, $key), 'asc');
        }
    }

    /**
     * The valid entries of `groupByAggregates`: {field, aggregate, alias?}.
     * The aggregate is one of CrudConfigEnums::AGGREGATES; field and alias are
     * safe identifiers (`*` only for COUNT); the alias defaults to the field
     * (`count` for COUNT(*)) and can be neither `id` nor the grouped field. A
     * column the user may not read is dropped, like the other config parts.
     *
     * @return list<array{0: string, 1: string, 2: string}>
     */
    protected function groupByAggregates(string $groupBy): array
    {
        $out = [];

        foreach ((array) ($this->crudConfig['groupByAggregates'] ?? []) as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $function = strtoupper((string) ($entry['aggregate'] ?? ''));
            $field = (string) ($entry['field'] ?? '');

            if (! in_array($function, CrudConfigEnums::AGGREGATES, true)) {
                continue;
            }
            if ($field === '*' ? $function !== 'COUNT' : ! SqlIdentifier::isSafe($field) || str_contains($field, '.')) {
                continue;
            }
            if (in_array($field, $this->deniedColumns, true)) {
                continue;
            }

            $alias = (string) ($entry['alias'] ?? ($field === '*' ? 'count' : $field));

            if (! SqlIdentifier::isSafe($alias) || str_contains($alias, '.') || in_array($alias, ['id', $groupBy], true)) {
                continue;
            }

            $out[] = [$function, $field, $alias];
        }

        return $out;
    }

    // ── JOINs ─────────────────────────────────────────────────────────────────

    /**
     * Applies JOINs declared in crudConfig['joins'] to the Query Builder.
     *
     * Each entry supports:
     *   type     — 'left' (default) | 'inner'
     *   table    — table to join
     *   first    — left column  (e.g. "products.supplier_id")
     *   second   — right column (e.g. "suppliers.id")
     *   distinct — bool, applies SELECT DISTINCT
     *   select   — array of { column, alias } for additional SELECT columns
     *
     * Returns the list of tables that were effectively joined, so the
     * sort-by-relation block does not duplicate the same JOIN.
     *
     * @return string[] Names of joined tables
     */
    protected function applyJoins(Builder $query, Model $modelInstance): array
    {
        return CrudJoins::apply($query, $modelInstance, (array) ($this->crudConfig['joins'] ?? []));
    }

    // ── Sort by relation ───────────────────────────────────────────────────────

    /**
     * Detects whether the sort column is an FK that can be resolved via JOIN.
     *
     * @return array{0: string, 1: string, 2: string, 3: string}|null
     *                                                                [relationName, displayColumn, foreignKey, tableName]
     */
    protected function getOrderByRelationInfo(string $column): ?array
    {
        $col = $this->findColByField($column);

        if (! $col) {
            return null;
        }

        $rel = $col['colsRelacao'] ?? null;
        $exibe = $col['colsRelacaoExibe'] ?? null;
        $fk = $col['colsNomeFisico'] ?? null; // e.g. category_id

        if (! $rel || ! $exibe || ! $fk) {
            return null;
        }

        // Nested paths ("a.b") can't be sorted via a single leftJoin — bail out
        // (the column is simply not sortable via relation JOIN; avoids a broken
        // table name / invalid SQL).
        if (str_contains((string) $rel, '.')) {
            return null;
        }

        // FK must match the column being sorted
        if ($fk !== $column) {
            return null;
        }

        $tableName = $this->relationToTableName($rel);

        return [$rel, $exibe, $fk, $tableName];
    }

    /**
     * May the CLIENT filter by this field?
     *
     * `$filters` is a public, client-writable property, and the plain-column
     * branch below used to accept ANY key in it: the only barrier was
     * `deniedColumns`. So on a screen over the users table, a forged
     * `filters[password] = '$2y$10$a'` filtered the listing by a column that no
     * config mentioned, and whether a row survived told you whether the hash
     * started that way — one character at a time. The same for
     * `remember_token` and `two_factor_secret`, and with the TOTP secret in
     * hand, the second factor stops protecting anything. Reproduced before the
     * fix: two users, one prefix, one of them left on screen.
     *
     * Allowed: a column the config declares, or a field the HOST named in
     * `initialFilter` (its own code — see `$hostFilterFields`).
     *
     * Never allowed, whoever asks: an attribute in the model's `$hidden`. That
     * list is precisely "never let this leave the server", and a filter on it
     * leaks the value through the row count. It applies even to a host field,
     * because once mounted the client can change a filter's VALUE.
     */
    /**
     * `perPage` is client-writable: `set('perPage', 1000000)` dumped the whole
     * table past the export gate and its maxRows, and was a DoS on its own
     * (audit of 28/09/2026, 1.41.11). Clamped to 1..`ptah.crud.max_per_page`.
     */
    protected function safePerPage(): int
    {
        return max(1, min($this->perPage, (int) config('ptah.crud.max_per_page', 200)));
    }

    /**
     * Where a column is searched/filtered as TEXT, as real database columns
     * (1.46.1). A relation column uses `colsRelacaoBusca` (a column or a list,
     * dotted paths go deeper: `user.name`) or else its `colsRelacaoExibe` —
     * only when it is a real column of the related table: an accessor
     * (`full_name`) is skipped instead of breaking the whole query. A plain
     * column must exist in the table (or come from a JOIN via colsSource).
     * `colsSearchable: false` takes the column out of the global search.
     *
     * @return list<array{relation: ?string, column: string}>
     */
    protected function searchTargets(array $col, bool $ignoreSearchable = false): array
    {
        if (! $ignoreSearchable && in_array($col['colsSearchable'] ?? true, [false, 'N', 'n', 0, '0', 'false'], true)) {
            return [];
        }

        // Sem model nao ha schema para conferir: vale o que a config declara
        // (o comportamento de antes).
        $model = $this->resolveEloquentModel();

        $relation = (string) ($col['colsRelacao'] ?? '');
        $exibe = (string) ($col['colsRelacaoExibe'] ?? '');

        if ($relation !== '' && $exibe !== '') {
            if (! $model) {
                return SqlIdentifier::isSafe($exibe) ? [['relation' => $relation, 'column' => $exibe]] : [];
            }

            $targets = [];
            foreach ((array) ($col['colsRelacaoBusca'] ?? $exibe) as $candidate) {
                $parts = array_values(array_filter(explode('.', (string) $candidate), fn ($p) => $p !== ''));
                $column = (string) array_pop($parts);
                $path = implode('.', array_merge([$relation], $parts));
                $related = $this->relatedModelFor($model, $path);

                if ($related && SqlIdentifier::isSafe($column) && $this->modelHasColumn($related, $column)) {
                    $targets[] = ['relation' => $path, 'column' => $column];
                }
            }

            return $targets;
        }

        if (! empty($col['colsSource'])) {
            return SqlIdentifier::isSafe((string) $col['colsSource']) ? [['relation' => null, 'column' => (string) $col['colsSource']]] : [];
        }

        $field = (string) ($col['colsNomeFisico'] ?? '');

        return $field !== '' && $this->isRealColumn($field) ? [['relation' => null, 'column' => $field]] : [];
    }

    /** Is `$field` a column of the screen's own table (not an accessor)? */
    protected function isRealColumn(string $field): bool
    {
        $model = $this->resolveEloquentModel();
        if ($model === null) {
            return true;
        }

        return SqlIdentifier::isSafe($field) && ! str_contains($field, '.') && $this->modelHasColumn($model, $field);
    }

    private function modelHasColumn(Model $model, string $column): bool
    {
        static $memo = [];

        $key = $model->getConnectionName().'|'.$model->getTable();
        if (! array_key_exists($key, $memo)) {
            try {
                $memo[$key] = array_map('strtolower', $model->getConnection()->getSchemaBuilder()->getColumnListing($model->getTable()));
            } catch (\Throwable) {
                $memo[$key] = null;
            }
        }

        // Sem conseguir ler o schema, nao bloqueia: o comportamento de antes.
        return $memo[$key] === null || $memo[$key] === [] || in_array(strtolower($column), $memo[$key], true);
    }

    /** The model at the end of a dotted relation path, or null. */
    private function relatedModelFor(Model $model, string $path): ?Model
    {
        $current = $model;
        foreach (explode('.', $path) as $segment) {
            if (! method_exists($current, $segment) || method_exists(Model::class, $segment)) {
                return null;
            }
            try {
                $relation = $current->{$segment}();
            } catch (\Throwable) {
                return null;
            }
            if (! $relation instanceof Relation) {
                return null;
            }
            $current = $relation->getRelated();
        }

        return $current;
    }

    /**
     * The typed value as the column stores it (1.46.1): the column's
     * `colsMaskTransform`, or its mask's store rule, applied to what was typed
     * with the mask ("529.982.247-25" → "52998224725"). Only the text rules —
     * digits, alnum, upper, lower, trim. A result that comes out empty (letters
     * typed in a CPF filter) keeps the original.
     */
    /**
     * The filter of this column takes more than one value (1.63.0):
     * `colsFilterMultiple` on a select or searchdropdown column.
     *
     * @param  array<string, mixed>|null  $col
     */
    #[ServerOnly]
    public function filterAllowsMultiple(?array $col): bool
    {
        return $col !== null
            && in_array($col['colsTipo'] ?? '', ['select', 'searchdropdown', 'manytomany'], true)
            && $this->ptahBool($col['colsFilterMultiple'] ?? false);
    }

    /** Most values one multiple filter takes: the list comes from the client. */
    public const FILTER_LIST_MAX = 100;

    /**
     * A client-sent list of filter values: scalars, not empty, not a sentinel,
     * unique, at most FILTER_LIST_MAX.
     *
     * @param  array<mixed>  $raw
     * @return list<string>
     */
    protected function filterValueList(array $raw): array
    {
        $out = [];
        foreach ($raw as $v) {
            if (! is_scalar($v)) {
                continue;
            }
            $v = (string) $v;
            if ($v === '' || $v === self::FILTER_EMPTY || $v === self::FILTER_FILLED || in_array($v, $out, true)) {
                continue;
            }
            $out[] = $v;
            if (count($out) >= self::FILTER_LIST_MAX) {
                break;
            }
        }

        return $out;
    }

    /**
     * A money column kept in cents (colsRenderer money + colsRendererCents):
     * its filters take reais and compare cents (1.62.0).
     *
     * @param  array<string, mixed>|null  $col
     */
    protected function isCentsColumn(?array $col): bool
    {
        return $col !== null
            && ($col['colsRenderer'] ?? '') === 'money'
            && $this->ptahBool($col['colsRendererCents'] ?? false);
    }

    /**
     * The de/ate bounds of cents columns, read in reais, as number filters.
     * A bound that is not an amount is dropped.
     *
     * @param  array<string, mixed>  $ranges
     * @return list<FilterDTO>
     */
    protected function centsRangeFilters(array $ranges): array
    {
        $filters = [];
        foreach ($ranges as $key => $raw) {
            if ($raw === null || $raw === '' || preg_match('/^(.+)_(start|end|from|to)$/', (string) $key, $m) !== 1) {
                continue;
            }
            $col = $this->findColByField($m[1]);
            if (! $this->isCentsColumn($col)) {
                continue;
            }
            $cents = MoneyInput::toCents($raw, (string) ($col['colsRendererCurrency'] ?? ''));
            if ($cents === null) {
                continue;
            }
            $lower = in_array($m[2], ['start', 'from'], true);
            $op = $this->dateRangeOperators[$key] ?? null;
            $filters[] = new FilterDTO(
                field: ! empty($col['colsSource']) ? (string) $col['colsSource'] : $m[1],
                value: $cents,
                operator: in_array($op, ['=', '>', '>=', '<', '<='], true) ? $op : ($lower ? '>=' : '<='),
                type: 'number',
            );
        }

        return $filters;
    }

    protected function maskedSearchValue(array $col, string $value): string
    {
        $out = match ((string) ($col['colsMaskTransform'] ?? '')) {
            'digits_only' => (string) preg_replace('/\D/', '', $value),
            'plate_clean' => (string) preg_replace('/[^A-Z0-9]/', '', mb_strtoupper($value)),
            'uppercase' => mb_strtoupper($value),
            'lowercase' => mb_strtolower($value),
            'trim' => trim($value),
            '' => $this->maskStoreValue((string) ($col['colsMask'] ?? ''), $value),
            default => $value,
        };

        return $out === '' ? $value : $out;
    }

    private function maskStoreValue(string $mask, string $value): string
    {
        $def = $mask !== '' ? PtahMask::get($mask) : null;
        if (! is_array($def) || ! in_array($def['store'], ['digits', 'alnum', 'upper', 'lower', 'trim'], true)) {
            return $value;
        }

        return (string) PtahMask::store($mask, $value);
    }

    /** Valor de select que significa "sem valor" / "com valor" (1.46.0). */
    public const FILTER_EMPTY = '__ptah_empty__';

    public const FILTER_FILLED = '__ptah_filled__';

    /**
     * Is this a text column in the database (varchar, char, text...)? Only
     * there does "empty" also mean '' — see FilterService. Read from the
     * schema, not the screen config: a `select` column may hold integers.
     */
    protected function columnHoldsText(string $field): bool
    {
        $type = $this->columnDbType($field);

        return str_contains($type, 'char') || str_contains($type, 'text') || $type === 'string';
    }

    /** The type of a column of the screen's table, as the database names it; '' when unknown. */
    protected function columnDbType(string $field): string
    {
        static $memo = [];

        $model = $this->resolveEloquentModel();
        if (! $model || str_contains($field, '.') || ! SqlIdentifier::isSafe($field)) {
            return '';
        }

        $key = $model->getConnectionName().'|'.$model->getTable().'|'.$field;
        if (! array_key_exists($key, $memo)) {
            try {
                $memo[$key] = strtolower((string) $model->getConnection()->getSchemaBuilder()->getColumnType($model->getTable(), $field));
            } catch (\Throwable) {
                $memo[$key] = '';
            }
        }

        return $memo[$key];
    }

    protected function fieldIsFilterable(string $field): bool
    {
        if (in_array($field, $this->hiddenModelAttributes(), true)) {
            return false;
        }

        return $this->findColByField($field) !== null
            || in_array($field, $this->hostFilterFields, true);
    }

    /**
     * The model's `$hidden` attributes — never filterable, searchable or
     * sortable from the client.
     *
     * @return list<string>
     */
    protected function hiddenModelAttributes(): array
    {
        return array_values($this->resolveEloquentModel()?->getHidden() ?? []);
    }

    /**
     * Converts a camelCase relation name to a snake_plural table name.
     * e.g. "businessPartner" → "business_partners"
     */
    protected function relationToTableName(string $relation): string
    {
        // Resolve the relation on the model to get the actual table
        try {
            $modelInstance = $this->resolveEloquentModel();

            if ($modelInstance && method_exists($modelInstance, $relation)) {
                $relInstance = $modelInstance->{$relation}();

                return $relInstance->getRelated()->getTable();
            }
        } catch (\Throwable) {
            // Fallback to automatic conversion
        }

        return Str::snake(Str::plural($relation));
    }

    // ── Active filters ────────────────────────────────────────────────────────

    protected function buildActiveFilters(): array
    {
        $domainFilters = [];

        // Iterate the union of valued filters AND fields that only carry a NULL
        // operator (IS NULL / IS NOT NULL) — those have no value but must apply.
        $fields = array_values(array_unique(array_merge(
            array_keys($this->filters),
            array_keys($this->filterOperators),
        )));

        foreach ($fields as $field) {
            // A denied column (see ColumnPermissionService) never reaches the
            // "plain column" branch below, which would otherwise infer its
            // value straight from $this->filters — a client-writable property.
            if (in_array($field, $this->deniedColumns, true)) {
                continue;
            }

            // No topo do laco, e nao so no ramo de coluna simples: o ramo de
            // IS NULL tambem roda sem coluna configurada, e da um oraculo
            // booleano (`two_factor_secret IS NOT NULL` revela quem tem 2FA).
            if (! $this->fieldIsFilterable((string) $field)) {
                continue;
            }

            // A URL filter (?f[field]=...) overrides this field entirely — skip
            // it here so buildBaseQuery() applies the URL version instead of
            // ANDing both together.
            if (array_key_exists($field, $this->urlFilters)) {
                continue;
            }

            $value = $this->filters[$field] ?? null;

            // Normalise the operator: empty / non-string "select…" becomes null.
            $explicitOp = $this->filterOperators[$field] ?? null;
            if (! is_string($explicitOp) || trim($explicitOp) === '') {
                $explicitOp = null;
            }

            // As opcoes "(vazio)" / "(preenchido)" de um select (1.46.0): um
            // select so tem valor, nao operador — o valor sentinela vira o operador.
            if ($value === self::FILTER_EMPTY || $value === self::FILTER_FILLED) {
                $explicitOp = $value === self::FILTER_EMPTY ? 'IS NULL' : 'IS NOT NULL';
                $value = null;
            }

            $isNull = $explicitOp !== null && FilterService::isNullOperator($explicitOp);

            // Empty values are skipped UNLESS the operator is IS NULL / IS NOT NULL,
            // which filter by the column itself and need no value.
            if (! $isNull && ($value === null || $value === '')) {
                continue;
            }

            // Skip if it is a custom filter (handled separately)
            $isCustom = false;

            foreach ($this->crudConfig['customFilters'] ?? [] as $cf) {
                if (($cf['field'] ?? null) === $field) {
                    $isCustom = true;
                    break;
                }
            }

            if ($isCustom) {
                continue;
            }

            $col = $this->findColByField($field);
            if (ManyToMany::is($col)) {
                continue; // filterByLinks()
            }

            // ── NULL operators: filter by the column, no value, any type ──────
            if ($isNull) {
                $filterField = ($col && ! empty($col['colsSource'])) ? $col['colsSource'] : $field;
                $domainFilters[] = new FilterDTO(
                    field: $filterField,
                    value: null,
                    operator: $explicitOp,
                    type: 'text',
                    options: ['blank' => $this->columnHoldsText($filterField)],
                );

                continue;
            }

            // ── More than one value (colsFilterMultiple, 1.63.0) ──────────────
            // A list chosen in a select or searchdropdown filter is "any of
            // these" (IN); with the "different" operator, "none of these".
            // The list comes from the client: scalars only, a bounded count,
            // and only where the column allows it — otherwise its first value.
            $isBetween = strtoupper((string) $explicitOp) === 'BETWEEN';

            // ── A number "between" (1.64.1): [from, to], either side may be empty ──
            if ($isBetween) {
                $pair = is_array($value) ? array_values($value) : [$value, ''];
                $bound = function ($v) use ($col): int|float|null {
                    $v = is_scalar($v) ? trim((string) $v) : '';
                    if ($v === '') {
                        return null;
                    }
                    if ($this->isCentsColumn($col)) {
                        return MoneyInput::toCents($v, (string) ($col['colsRendererCurrency'] ?? ''));
                    }

                    return is_numeric($v) ? $v + 0 : null;
                };
                $from = $bound($pair[0] ?? null);
                $to = $bound($pair[1] ?? null);
                $rangeField = ($col && ! empty($col['colsSource'])) ? (string) $col['colsSource'] : (string) $field;
                if (($from === null && $to === null) || ($col && empty($col['colsSource']) && ! $this->isRealColumn((string) $field))) {
                    continue;
                }
                if ($from !== null) {
                    $domainFilters[] = new FilterDTO(field: $rangeField, value: $from, operator: '>=', type: 'number');
                }
                if ($to !== null) {
                    $domainFilters[] = new FilterDTO(field: $rangeField, value: $to, operator: '<=', type: 'number');
                }

                continue;
            }

            if (is_array($value)) {
                $list = $this->filterValueList($value);
                if ($list === []) {
                    continue;
                }
                if (! $this->filterAllowsMultiple($col)) {
                    $value = $list[0];
                } else {
                    $inOp = in_array($explicitOp, ['!=', '<>', 'NOT IN'], true) ? 'NOT IN' : 'IN';
                    $relation = (string) ($col['colsRelacao'] ?? '');
                    if ($relation !== '' && ! empty($col['colsRelacaoExibe']) && str_contains($relation, '.')) {
                        $domainFilters[] = new FilterDTO(
                            field: $relation,
                            value: $list,
                            operator: $inOp,
                            type: 'relation',
                            options: ['whereHas' => $relation, 'column' => $col['colsSDValor'] ?? 'id'],
                        );
                    } else {
                        $listField = ($col && ! empty($col['colsSource'])) ? (string) $col['colsSource'] : (string) ($col['colsNomeFisico'] ?? $field);
                        if (empty($col['colsSource']) && ! $this->isRealColumn($listField)) {
                            continue;
                        }
                        $domainFilters[] = new FilterDTO(field: $listField, value: $list, operator: $inOp, type: 'array');
                    }

                    continue;
                }
            }

            // ── Relationship column (colsRelacao + colsRelacaoExibe) ──────────
            // Numeric value = the FK id → filter the FK directly.
            // Text value     = search the related display column via whereHas.
            if ($col && ! empty($col['colsRelacao']) && ! empty($col['colsRelacaoExibe'])) {
                $relation = (string) $col['colsRelacao'];
                $isNested = str_contains($relation, '.');

                if (is_numeric($value)) {
                    $idOp = in_array($explicitOp, ['=', '!=', '<>'], true) ? $explicitOp : '=';

                    if ($isNested) {
                        // Nested path (a.b): the root FK does NOT point at the final
                        // related model, so match its primary key through whereHas
                        // (Eloquent resolves the dotted path). The related key is the
                        // searchdropdown value field (colsSDValor, default "id").
                        $relatedKey = $col['colsSDValor'] ?? 'id';
                        $domainFilters[] = new FilterDTO(
                            field: $relation,
                            value: $value,
                            operator: $idOp,
                            type: 'relation',
                            options: ['whereHas' => $relation, 'column' => $relatedKey],
                        );
                    } else {
                        // CAVEAT: `fk != id` also excludes rows with a NULL fk
                        // (NULL != x is UNKNOWN in SQL). To include unlinked rows,
                        // the strategy would need ->where(fn => ...->orWhereNull(fk)).
                        $domainFilters[] = new FilterDTO(
                            field: $col['colsNomeFisico'],
                            value: $value,
                            operator: $idOp,
                            type: 'number',
                        );
                    }
                } else {
                    $relOp = in_array(strtoupper((string) $explicitOp), ['=', '!=', 'LIKE', 'NOT LIKE'], true)
                        ? $explicitOp
                        : 'LIKE';

                    // So colunas reais da relacao (1.46.1): `colsRelacaoExibe`
                    // apontando para um accessor quebrava a consulta toda.
                    $targets = $this->searchTargets($col, ignoreSearchable: true);
                    if ($targets === []) {
                        continue;
                    }
                    if (count($targets) > 1 || $targets[0]['column'] !== $col['colsRelacaoExibe'] || $targets[0]['relation'] !== $relation) {
                        $domainFilters[] = new FilterDTO(
                            field: $relation,
                            value: $value,
                            operator: $relOp,
                            type: 'relation',
                            options: ['anyOf' => $targets],
                        );

                        continue;
                    }

                    // Both single-level and nested ("a.b") paths go through whereHas;
                    // Eloquent's whereHas resolves dotted relation paths natively.
                    $domainFilters[] = new FilterDTO(
                        field: $relation,
                        value: $value,
                        operator: $relOp,
                        type: 'relation',
                        options: [
                            'whereHas' => $relation,
                            'column' => $col['colsRelacaoExibe'],
                        ],
                    );
                }

                continue;
            }

            // ── Plain column ──────────────────────────────────────────────────
            // If column has colsSource (configured JOIN), use qualified name for WHERE
            $filterField = ($col && ! empty($col['colsSource'])) ? $col['colsSource'] : $field;

            // Uma coluna que nao existe na tabela (accessor) nao e filtravel
            // por SQL: pular, em vez de derrubar a listagem (1.46.1).
            if ($col && empty($col['colsSource']) && ! $this->isRealColumn($field)) {
                continue;
            }

            // Dinheiro guardado em centavos (1.62.0): quem filtra pensa em
            // reais. "2.160,00", "2160" e "R$ 2.160,00" viram 216000; o que nao
            // e valor descarta o filtro, em vez de cair num LIKE na coluna.
            if ($this->isCentsColumn($col)) {
                $cents = MoneyInput::toCents($value, (string) ($col['colsRendererCurrency'] ?? ''));
                if ($cents === null) {
                    continue;
                }
                $domainFilters[] = new FilterDTO(
                    field: $filterField,
                    value: $cents,
                    operator: in_array($explicitOp, ['=', '!=', '<>', '>', '>=', '<', '<='], true) ? $explicitOp : '=',
                    type: 'number',
                );

                continue;
            }

            // O valor digitado com a mascara ("529.982.247-25") e comparado
            // como o banco guarda ("52998224725") — 1.46.1.
            if ($col && is_string($value)) {
                $value = $this->maskedSearchValue($col, $value);
            }

            // Um valor ESCOLHIDO de um select e exato: com LIKE, "Ativo"
            // (active) trazia tambem os "Inativo" (inactive) — 1.46.0.
            $colTipo = (string) ($col['colsTipo'] ?? '');
            $isSelect = $colTipo === 'select';
            // Coluna de TEXTO e texto, mesmo que o valor pareca numero: "529982"
            // num CPF virava `cpf = '529982'` e nao achava nada (1.46.1).
            $isTextCol = in_array($colTipo, ['text', 'textarea', 'richtext', 'email', 'tel', 'url'], true);
            // A number column is a number filter (1.67.6): "4,5" was inferred
            // as text and compared raw — an SQL error on PostgreSQL.
            $type = $isTextCol ? 'text' : ($colTipo === 'number' ? 'number' : FilterDTO::inferType($field, $value));
            $autoOp = (! $isSelect && is_string($value) && ($isTextCol ? $value !== '' : strlen($value) > 1 && $type === 'text'))
                ? 'LIKE'
                : '=';
            $domainFilters[] = new FilterDTO(
                field: $filterField,
                value: $value,
                operator: $explicitOp ?? $autoOp,
                type: $type,
            );
        }

        // Advanced search (fields added by user)
        if ($this->advancedSearchActive && ! empty($this->advancedSearchFields)) {
            foreach ($this->advancedSearchFields as $asf) {
                $field = $asf['field'] ?? null;
                $operator = $asf['operator'] ?? '=';
                $value = $asf['value'] ?? null;
                $logic = $asf['logic'] ?? 'AND';

                if (! $field || $value === null || $value === '') {
                    continue;
                }

                // addAdvancedSearchField() takes the field name straight from
                // the client (call('addAdvancedSearchField', 'cost', ...)) —
                // used here without any findColByField() lookup, so a denied
                // column must be rejected explicitly.
                if (in_array($field, $this->deniedColumns, true)) {
                    continue;
                }

                // A mesma regra dos filtros: sem ela, a busca avancada era a
                // segunda porta para o mesmo oraculo.
                if (! $this->fieldIsFilterable((string) $field)) {
                    continue;
                }

                // Coluna em centavos: o valor e em reais, como no filtro (1.62.0).
                $asfCol = $this->findColByField((string) $field);
                if (ManyToMany::is($asfCol)) {
                    continue;
                }
                if ($this->isCentsColumn($asfCol)) {
                    $cents = MoneyInput::toCents($value, (string) ($asfCol['colsRendererCurrency'] ?? ''));
                    if ($cents === null) {
                        continue;
                    }
                    $domainFilters[] = new FilterDTO(
                        field: $field,
                        value: $cents,
                        operator: in_array($operator, ['=', '!=', '<>', '>', '>=', '<', '<='], true) ? $operator : '=',
                        type: 'number',
                        options: ['logic' => $logic],
                    );

                    continue;
                }

                $domainFilters[] = new FilterDTO(
                    field: $field,
                    value: $value,
                    operator: $operator,
                    type: FilterDTO::inferType($field, $value),
                    options: ['logic' => $logic],
                );
            }
        }

        return $domainFilters;
    }

    protected function resolveSortColumn(): string
    {
        // $sort is a client-writable property (sortBy()/wire:model on the
        // table header) — a denied column would otherwise fall straight
        // through to `return $this->sort;` below (findColByField() already
        // misses it, since crudConfig['cols'] is pre-filtered) and leak an
        // ORDER BY on data the user may not read.
        if (in_array($this->sort, $this->deniedColumns, true)) {
            return 'id';
        }

        $col = $this->findColByField($this->sort);

        // colsSource has priority (JOIN column — use qualified name for ORDER BY)
        if ($col && ! empty($col['colsSource'])) {
            return $col['colsSource'];
        }

        if ($col && ! empty($col['colsOrderBy'])) {
            return $col['colsOrderBy'];
        }

        return $this->sort;
    }

    // ── Model resolution ──────────────────────────────────────────────────────

    protected function resolveEloquentModel(): ?Model
    {
        if ($this->eloquentModel) {
            return $this->eloquentModel;
        }

        $modelName = $this->crudConfig['crud'] ?? $this->model;

        // Convert "Purchase/Order/PurchaseOrders" to namespace
        $class = str_replace('/', '\\', $modelName);

        // Try known prefixes
        $candidates = [
            $class,
            'App\\Models\\'.$class,
            app()->getNamespace().'Models\\'.$class,
        ];

        foreach ($candidates as $candidate) {
            if (class_exists($candidate)) {
                $this->eloquentModel = app($candidate);

                return $this->eloquentModel;
            }
        }

        return null;
    }

    /**
     * A single-record query scoped to the current tenant (companyFilter) and any
     * master/detail lock (lockedFilters) — WITHOUT the listing's search/filters.
     *
     * Single-record actions (edit, duplicate, save-update, delete, restore) take a
     * client-supplied id. Without this scope a crafted request could read or mutate
     * rows belonging to another company or outside a master/detail lock (IDOR),
     * even though the listing itself is scoped. Callers chain ->find($id) (and
     * ->withTrashed() for restore).
     *
     * @return Builder<Model>|null
     */
    protected function scopedQuery(): ?Builder
    {
        $modelInstance = $this->resolveEloquentModel();

        if (! $modelInstance) {
            return null;
        }

        $query = $modelInstance->newQuery();

        // Multi-tenant scope — only when the column actually exists.
        if ($this->companyFilter > 0) {
            $table = $modelInstance->getTable();
            $companyField = $this->crudConfig['companyField'] ?? 'company_id';
            if (Schema::hasColumn($table, $companyField)) {
                $query->where("{$table}.{$companyField}", $this->companyFilter);
            }
        }

        // Master/detail lock — config-driven column, guarded.
        foreach ($this->lockedFilters as $lockedCol => $lockedVal) {
            if (SqlIdentifier::isSafe((string) $lockedCol)) {
                $query->where($lockedCol, $lockedVal);
            }
        }

        // O pre-filtro do host tambem vale para editar/salvar/excluir. Antes so
        // a LISTAGEM o aplicava, entao uma tela de detalhe filtrada pelo pai
        // deixava editar, por id, um registro de outro pai.
        $this->applyWhereHasPreFilter($query);
        $this->applyHostScope($query);

        return $query;
    }

    /**
     * The host's CrudQueryScope (1.58.0), applied in one place — the listing,
     * scopedQuery() and recordInScope(). Checked again here and not only in
     * mount(): a class that stopped implementing the contract fails CLOSED,
     * an empty result, never the unscoped table.
     */
    protected function applyHostScope(Builder $query): void
    {
        if ($this->scope === '') {
            return;
        }

        if (! is_a($this->scope, CrudQueryScope::class, true)) {
            $query->whereRaw('1 = 0');

            return;
        }

        // Grouped, so an orWhere inside the scope cannot OR past the company
        // scope and the locks applied before it.
        $query->where(function (Builder $q) {
            app($this->scope)->apply($q, $this->scopeParams);
        });
    }

    /**
     * The host's `whereHas` pre-filter, applied in one place.
     *
     * Validated again here, and not only in `mount()`: `mount()` returns early
     * when there is no config, and a code path that skipped the validation must
     * not be the one that calls a method by name. On an invalid name this fails
     * CLOSED — an empty result, never the unfiltered table.
     */
    protected function applyWhereHasPreFilter(Builder $query): void
    {
        if ($this->whereHasFilter === '') {
            return;
        }

        [$col, $op, $val] = array_pad($this->whereHasCondition, 3, null);

        if (! $col || $val === null) {
            return;
        }

        if (! RelationPath::isValid($query->getModel(), $this->whereHasFilter)) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->whereHas($this->whereHasFilter, function (Builder $q) use ($col, $op, $val) {
            $q->where($col, $op ?? '=', $val);
        });
    }

    /**
     * Post-load scope check for a single record (company / master-detail lock).
     * Used where the query must fetch outside the normal scope first — e.g.
     * restore(), which needs withTrashed() — so the guard is applied to the
     * loaded model instead of the query.
     */
    protected function recordInScope(Model $record): bool
    {
        if ($this->companyFilter > 0) {
            $companyField = $this->crudConfig['companyField'] ?? 'company_id';
            if (array_key_exists($companyField, $record->getAttributes())
                && (int) $record->getAttribute($companyField) !== $this->companyFilter) {
                return false;
            }
        }

        foreach ($this->lockedFilters as $col => $val) {
            if (array_key_exists((string) $col, $record->getAttributes())
                && $record->getAttribute((string) $col) != $val) {
                return false;
            }
        }

        // O pre-filtro por relacao nao se confere num model ja carregado — e
        // uma subquery —, entao vira uma consulta pela chave. Sem os escopos
        // globais, porque o unico chamador e o restore, cujo registro esta na
        // lixeira e o escopo de soft delete o esconderia.
        if ($this->whereHasFilter !== '') {
            $check = $record->newQueryWithoutScopes()->whereKey($record->getKey());
            $this->applyWhereHasPreFilter($check);

            if (! $check->exists()) {
                return false;
            }
        }

        // The host's scope is a query too — same check by key (1.58.0).
        if ($this->scope !== '') {
            $check = $record->newQueryWithoutScopes()->whereKey($record->getKey());
            $this->applyHostScope($check);

            if (! $check->exists()) {
                return false;
            }
        }

        return true;
    }

    protected function getVisibleRelations(): array
    {
        $relations = [];

        $model = $this->resolveEloquentModel();

        foreach ($this->crudConfig['cols'] ?? [] as $col) {
            if ($model !== null && ManyToMany::is($col)) {
                array_push($relations, ...ManyToMany::eager($model, $col));

                continue;
            }

            $rel = $col['colsRelacao'] ?? null;
            if ($rel && $rel !== '') {
                $relations[] = $rel;
            }

            // Nested dot notation — eager-load all segments except the last (which is the field)
            // e.g. "address.city.name" → eager-load "address.city"
            // e.g. "supplier.name"     → eager-load "supplier"
            $nested = $col['colsRelacaoNested'] ?? null;
            if ($nested && $nested !== '') {
                $parts = explode('.', $nested);
                if (count($parts) > 1) {
                    $relations[] = implode('.', array_slice($parts, 0, count($parts) - 1));
                }
            }
        }

        return array_unique($relations);
    }

    protected function getSearchableFields(): array
    {
        $fields = [];

        // Um atributo em `$hidden` configurado como coluna de texto — a senha
        // num formulario de usuarios, por exemplo — entrava na busca global
        // `LIKE %x%`, e a caixa de busca virava o mesmo oraculo dos filtros.
        $hidden = $this->hiddenModelAttributes();

        foreach ($this->crudConfig['cols'] ?? [] as $col) {
            $tipo = $col['colsTipo'] ?? 'text';
            if ($tipo === 'text' && empty($col['colsRelacao'])
                && ! in_array($col['colsNomeFisico'] ?? '', $hidden, true)) {
                $fields[] = $col['colsNomeFisico'];
            }
        }

        return array_unique($fields);
    }
}
