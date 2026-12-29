<?php

declare(strict_types=1);

namespace Ptah\Livewire\BaseCrud\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Ptah\Support\ListingTabs;
use Ptah\Support\ServerOnly;
use Ptah\Support\TableColumns;

/**
 * Tabs over the listing (`tabs`, 1.73.0): "All (40)", "Open (12)", "Late (3)".
 *
 * The filters of the active tab go into buildBaseQuery(), so the rows, totals,
 * boards, exports and the print follow it. The counts come from that same
 * query without the tab: company, permission, search and filters included, so
 * a number is always what a click on it shows.
 */
trait HasCrudTabs
{
    /** Key of the active tab; empty is "All". Never persisted: it lives in the URL (`?tab=`). */
    public string $tab = '';

    private bool $withoutTab = false;

    /**
     * The tabs this user may see. A tab over a column the user may not read is
     * left out: its count would tell about the column.
     *
     * @return list<array{key: string, label: string, icon: ?string, color: ?string, filters: list<array{field: string, operator: string, value: mixed}>}>
     */
    #[ServerOnly]
    public function listingTabs(): array
    {
        $refused = [...$this->deniedColumns, ...$this->hiddenModelAttributes()];

        return array_values(array_filter(
            ListingTabs::parse($this->crudConfig['tabs'] ?? null),
            function (array $tab) use ($refused): bool {
                foreach ($tab['filters'] as $filter) {
                    if (in_array($filter['field'], $refused, true) || ! $this->tabColumnExists($filter['field'])) {
                        return false;
                    }
                }

                return true;
            }
        ));
    }

    public function selectTab(string $key): void
    {
        $this->tab = $key;
        $this->updatedTab();
    }

    public function updatedTab(): void
    {
        $this->tab = $this->activeTab()['key'] ?? '';
        $this->selectedRows = [];
        $this->selectAll = false;
        $this->resetPage();
    }

    /** `?tab=late` opens the screen on that tab. */
    protected function captureUrlTab(): void
    {
        $key = request()->query('tab');

        if (is_string($key)) {
            $this->tab = $key;
            $this->tab = $this->activeTab()['key'] ?? '';
        }
    }

    /** @return array<string, mixed>|null */
    protected function activeTab(): ?array
    {
        if ($this->tab === '') {
            return null;
        }

        return array_column($this->listingTabs(), null, 'key')[$this->tab] ?? null;
    }

    protected function applyTab(Builder $query): void
    {
        $tab = $this->withoutTab ? null : $this->activeTab();

        if ($tab !== null) {
            $query->where(fn (Builder $q) => $this->tabConditions($q->getQuery(), $tab['filters']));
        }
    }

    /**
     * How many rows each tab lists, "All" under the empty key — one query.
     *
     * @return array<string, int>
     */
    #[ServerOnly]
    public function tabCounts(): array
    {
        $tabs = $this->listingTabs();
        $model = $tabs === [] ? null : $this->resolveEloquentModel();

        if ($model === null) {
            return [];
        }

        $this->withoutTab = true;
        try {
            [$query] = $this->buildBaseQuery($model);
        } finally {
            $this->withoutTab = false;
        }

        $base = $query->toBase();

        // A host scope that groups or limits gives more than one row, or part of
        // them: there, one count per tab.
        if ($base->groups || $base->havings || $base->unions || $base->distinct || $base->limit !== null || $base->offset !== null) {
            $counts = ['' => (clone $base)->getCountForPagination()];
            foreach ($tabs as $tab) {
                $one = clone $base;
                $one->where(fn (QueryBuilder $q) => $this->tabConditions($q, $tab['filters']));
                $counts[$tab['key']] = $one->getCountForPagination();
            }

            return $counts;
        }

        $base = $base->cloneWithout(['columns', 'orders'])->cloneWithoutBindings(['select', 'order']);
        $grammar = $base->getGrammar();
        $base->selectRaw('count(*) as '.$grammar->wrap('ptah_tab_all'));

        foreach ($tabs as $i => $tab) {
            $conditions = $base->newQuery();
            $this->tabConditions($conditions, $tab['filters']);
            $sql = (string) preg_replace('/^where /', '', $grammar->compileWheres($conditions));
            $base->selectRaw("sum(case when {$sql} then 1 else 0 end) as ".$grammar->wrap('ptah_tab_'.$i), $conditions->getBindings());
        }

        $row = (array) $base->first();
        $counts = ['' => (int) ($row['ptah_tab_all'] ?? 0)];
        foreach ($tabs as $i => $tab) {
            $counts[$tab['key']] = (int) ($row['ptah_tab_'.$i] ?? 0);
        }

        return $counts;
    }

    /** @param  list<array{field: string, operator: string, value: mixed}>  $filters */
    private function tabConditions(QueryBuilder $query, array $filters): void
    {
        $model = $this->resolveEloquentModel();

        if ($model === null) {
            return;
        }

        foreach ($filters as $filter) {
            $column = $this->totalizerColumn($filter['field'], $model);
            $type = str_contains($column, '.') && $column !== TableColumns::qualify($model, $filter['field']) ? '' : $this->columnDbType($filter['field']);
            $value = ListingTabs::fitting($type, ListingTabs::value($filter['value']));

            match ($filter['operator']) {
                'IS NULL' => $query->whereNull($column),
                'IS NOT NULL' => $query->whereNotNull($column),
                'IN' => $query->whereIn($column, (array) $value),
                'NOT IN' => $query->whereNotIn($column, (array) $value),
                // {user} with nobody signed in, or "abc" for a number: no row, never all of them.
                default => $value === null ? $query->whereRaw('1 = 0') : $query->where($column, $filter['operator'], $value),
            };
        }
    }

    private function tabColumnExists(string $field): bool
    {
        foreach ($this->crudConfig['cols'] ?? [] as $col) {
            if (is_array($col) && ($col['colsNomeFisico'] ?? null) === $field && ! empty($col['colsSource'])) {
                return true;
            }
        }

        return $this->isRealColumn($field);
    }
}
