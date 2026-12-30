<?php

declare(strict_types=1);

namespace Ptah\Livewire\BaseCrud\Concerns;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Livewire\Attributes\Async;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Ptah\Services\DashboardService;
use Ptah\Support\ListingCharts;
use Ptah\Support\ListingTabs;
use Ptah\Support\SelectOptions;
use Ptah\Support\ServerOnly;

/**
 * Charts over the listing (`charts`, 1.75.1). They count the records the
 * listing shows: each is built on buildBaseQuery(). A click on a bar is one
 * more filter of the listing, and of the other charts; the chart itself keeps
 * all of its bars, so that another can be chosen.
 *
 * The page does not wait for them: the browser asks for them after the records.
 */
trait HasCrudCharts
{
    /** What each chart filters by: `=value`, or `null` for the records without one. */
    #[Locked]
    public array $chartFilters = [];

    public bool $chartsHidden = false;

    /** Grows when this screen changes a record, for the charts to be asked again. */
    #[Locked]
    public int $chartsRevision = 0;

    private ?string $withoutChart = null;

    /**
     * The charts this user may see. One over a column the user may not read is
     * left out, and so is one over a column the table does not have.
     *
     * @return list<array<string, mixed>>
     */
    #[ServerOnly]
    public function listingCharts(): array
    {
        return array_values(array_filter(ListingCharts::parse($this->crudConfig['charts'] ?? null), function (array $chart): bool {
            $fields = [];
            if (($chart['aggregate'] ?? 'count') !== 'count') {
                $fields[] = $chart['field'];
            }
            if ($chart['type'] === 'trend') {
                $fields[] = $chart['date_field'] ?? 'created_at';
            } elseif (str_contains($chart['group_by'], '.')) {
                if (! $this->chartRelationIsAllowed($chart['group_by'])) {
                    return false;
                }
            } else {
                $fields[] = $chart['group_by'];
            }

            foreach ($fields as $field) {
                if (in_array($field, [...$this->deniedColumns, ...$this->hiddenModelAttributes()], true) || ! $this->tabColumnExists($field)) {
                    return false;
                }
            }

            return true;
        }));
    }

    /** A click on a bar: filters by it, or takes the filter off when it is the one on. */
    public function selectChart(string $key, string $value): void
    {
        $filters = $this->chartFilters;
        if (($filters[$key] ?? null) === $value) {
            unset($filters[$key]);
        } else {
            $filters[$key] = $value;
        }

        $this->setChartFilters($filters);
    }

    /** @param  array<array-key, mixed>  $filters */
    protected function setChartFilters(array $filters): void
    {
        $this->chartFilters = [];
        foreach ($this->listingCharts() as $chart) {
            $value = $filters[$chart['key']] ?? null;
            if (is_string($value) && $this->chartValueIsValid($chart, $value)) {
                $this->chartFilters[$chart['key']] = $value;
            }
        }

        $this->selectedRows = [];
        $this->selectAll = false;
        $this->resetPage();
    }

    /** Shows or hides the charts, and keeps the choice. A filter of a chart nobody sees goes off. */
    public function setChartsHidden(bool $hidden): void
    {
        $this->chartsHidden = $hidden;
        if ($hidden && $this->chartFilters !== []) {
            $this->setChartFilters([]);
        }
        $this->savePreferences();
    }

    /** The charts of the Livewire screen, asked by the browser after the records. */
    #[Async]
    #[Renderless]
    public function chartsHtml(): string
    {
        if (! $this->getEffectivePermissions()['canRead'] || $this->chartsHidden) {
            return '';
        }

        return view('ptah::livewire.base-crud.partials._charts-body', ['charts' => $this->chartsData(), 'id' => $this->getId()])->render();
    }

    /**
     * @return list<array<string, mixed>>
     */
    #[ServerOnly]
    public function chartsData(): array
    {
        $model = $this->resolveEloquentModel();

        return $model === null ? [] : array_map(function (array $chart) use ($model): array {
            $this->withoutChart = $chart['key'];
            try {
                [$query] = $this->buildBaseQuery($model);
            } finally {
                $this->withoutChart = null;
            }

            $definition = $chart;
            unset($definition['link'], $definition['permission']);
            foreach (['field', 'date_field'] as $name) {
                if (isset($chart[$name])) {
                    $definition[$name] = $this->totalizerColumn($chart[$name], $model);
                }
            }
            if ($chart['type'] === 'breakdown') {
                $definition['labels'] = $this->chartLabels($chart);
                if (! str_contains($chart['group_by'], '.')) {
                    $definition['group_column'] = $this->totalizerColumn($chart['group_by'], $model);
                }
            }
            if (($chart['aggregate'] ?? 'count') !== 'count' && $this->isCentsColumn($this->findColByField($chart['field']))) {
                $definition['cents'] = true;
            }

            $value = $this->chartFilters[$chart['key']] ?? null;

            return ['key' => $chart['key'], 'style' => $chart['style']]
                + app(DashboardService::class)->chart($this->chartQuery($query, $model), $definition)
                + ['selected' => $value === null ? null : ['value' => $value, 'label' => $this->chartValueLabel($chart, $value)]];
        }, $this->listingCharts());
    }

    /** What the browser compares to know that the charts are of another listing. */
    #[ServerOnly]
    public function chartsSignature(): string
    {
        $model = $this->resolveEloquentModel();
        if ($model === null) {
            return '';
        }
        $base = $this->buildBaseQuery($model)[0]->toBase();

        return md5($base->toSql().serialize($base->getBindings()).json_encode($this->chartFilters).$this->chartsRevision);
    }

    /** The records changed: what was kept of them goes, and the charts are asked again. */
    protected function recordsChanged(): void
    {
        $this->cacheService->invalidateModel($this->model);
        $this->chartsRevision++;
    }

    /** The bars that are on, as conditions of the listing. */
    protected function applyCharts(Builder $query): void
    {
        if ($this->chartFilters === []) {
            return;
        }

        foreach ($this->listingCharts() as $chart) {
            $value = $this->chartFilters[$chart['key']] ?? null;
            if ($value !== null && $chart['key'] !== $this->withoutChart) {
                $this->applyChart($query, $chart, $value);
            }
        }
    }

    /** @param  array<string, mixed>  $chart */
    private function applyChart(Builder $query, array $chart, string $value): void
    {
        $model = $query->getModel();

        if ($chart['type'] === 'trend') {
            $column = $this->totalizerColumn($chart['date_field'] ?? 'created_at', $model);
            $from = CarbonImmutable::parse(substr($value, 1));
            $to = match ($chart['group'] ?? 'day') {
                'month' => $from->addMonthNoOverflow(),
                'week' => $from->addWeek(),
                default => $from->addDay(),
            };
            // As text without the time, a `date` column of SQLite compares right too.
            $query->where($column, '>=', $from->toDateString())->where($column, '<', $to->toDateString());

            return;
        }

        $raw = $value === 'null' ? null : substr($value, 1);

        if (! str_contains($chart['group_by'], '.')) {
            $column = $this->totalizerColumn($chart['group_by'], $model);
            $this->whereChartValue($query->getQuery(), $column, $this->columnDbType($chart['group_by']), $raw);

            return;
        }

        // The records of the relation, as the bar counts them: by a join, whatever its scopes.
        [$name, $field] = explode('.', $chart['group_by'], 2);
        $relation = $model->{$name}();
        $related = $relation->getRelated();
        $exists = static function (QueryBuilder $q) use ($relation, $related): QueryBuilder {
            return $q->from($related->getTable().' as ptah_cf')->whereColumn('ptah_cf.'.$relation->getOwnerKeyName(), $relation->getQualifiedForeignKeyName());
        };

        if ($raw === null) {
            $query->getQuery()->whereNotExists(fn (QueryBuilder $q) => $exists($q)->whereNotNull('ptah_cf.'.$field));

            return;
        }
        $type = strtolower((string) rescue(fn () => $related->getConnection()->getSchemaBuilder()->getColumnType($related->getTable(), $field), '', false));
        $query->getQuery()->whereExists(fn (QueryBuilder $q) => $this->whereChartValue($exists($q), 'ptah_cf.'.$field, $type, $raw));
    }

    private function whereChartValue(QueryBuilder $query, string $column, string $type, ?string $raw): void
    {
        if ($raw === null) {
            $query->whereNull($column);

            return;
        }

        // "abc" for a number, which only a request made by hand sends: no record.
        ListingTabs::fitting($type, $raw) === null ? $query->whereRaw('1 = 0') : $query->where($column, $raw);
    }

    /**
     * The query with one row per record: a scope of the host that groups or
     * limits would make the bars count something else.
     */
    private function chartQuery(Builder $query, Model $model): Builder
    {
        $base = $query->toBase();

        if (! $base->groups && ! $base->havings && ! $base->unions && ! $base->distinct && $base->limit === null && $base->offset === null) {
            return $query;
        }

        $key = $model->getQualifiedKeyName();
        $rows = (clone $base)->select($key.' as ptah_id');

        return $model->newQueryWithoutScopes()->whereIn($key, fn (QueryBuilder $q) => $q->fromSub($rows, 'ptah_rows')->select('ptah_id'));
    }

    /** `relation.column`: a belongsTo of the model, none of whose columns is denied to the user. */
    private function chartRelationIsAllowed(string $path): bool
    {
        [$name, $column] = explode('.', $path, 2);
        $model = $this->resolveEloquentModel();
        if ($model === null || ! method_exists($model, $name) || method_exists(Model::class, $name)) {
            return false;
        }

        $relation = $model->{$name}();
        if (! $relation instanceof BelongsTo || in_array($column, $relation->getRelated()->getHidden(), true)
            || ! $relation->getRelated()->getConnection()->getSchemaBuilder()->hasColumn($relation->getRelated()->getTable(), $column)) {
            return false;
        }
        if (in_array($relation->getForeignKeyName(), $this->hiddenModelAttributes(), true)) {
            return false;
        }

        foreach ($this->deniedColumns as $denied) {
            if ($denied === $path || $denied === $relation->getForeignKeyName() || ($this->findColByField((string) $denied)['colsRelacao'] ?? null) === $name) {
                return false;
            }
        }

        return true;
    }

    /** @param  array<string, mixed>  $chart */
    private function chartValueIsValid(array $chart, string $value): bool
    {
        if ($chart['type'] === 'trend') {
            return preg_match('/^=(\d{4})-(\d{2})-(\d{2})$/D', $value, $m) === 1 && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
        }

        return $value === 'null' || (str_starts_with($value, '=') && strlen($value) <= 1000);
    }

    /** @param  array<string, mixed>  $chart */
    private function chartValueLabel(array $chart, string $value): string
    {
        if ($chart['type'] === 'trend') {
            return CarbonImmutable::parse(substr($value, 1))->format(($chart['group'] ?? 'day') === 'month' ? 'm/Y' : 'd/m');
        }
        $raw = substr($value, 1);

        return $value === 'null' || $raw === '' ? (string) trans('ptah::ui.dashboard_no_value') : (string) ($this->chartLabels($chart)[$raw] ?? ListingCharts::moment($raw)['label'] ?? $raw);
    }

    /**
     * What the values are called: the `labels` of the chart, then the options
     * of the column, and yes and no in one that is true or false.
     *
     * @param  array<string, mixed>  $chart
     * @return array<array-key, string>
     */
    private function chartLabels(array $chart): array
    {
        $labels = array_map(static fn (mixed $label): string => is_scalar($label) ? (string) $label : '', (array) ($chart['labels'] ?? []));
        $col = $this->findColByField($chart['group_by']);

        if ($col !== null && ! empty($col['colsSelect']) && is_array($col['colsSelect'])) {
            foreach (SelectOptions::ordered($col) as $label => $value) {
                $labels[(string) $value] ??= (string) $label;
            }
        }
        if (($col['colsTipo'] ?? '') === 'boolean' || str_starts_with($this->columnDbType($chart['group_by']), 'bool')) {
            $labels += ['1' => (string) trans('ptah::ui.bool_yes'), '0' => (string) trans('ptah::ui.bool_no')];
        }

        return $labels;
    }
}
