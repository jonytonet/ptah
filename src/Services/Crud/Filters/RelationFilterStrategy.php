<?php

declare(strict_types=1);

namespace Ptah\Services\Crud\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOneOrMany;
use Ptah\Contracts\FilterStrategyInterface;
use Ptah\DTO\FilterDTO;
use Ptah\Support\LikePattern;
use Ptah\Support\SqlIdentifier;

/**
 * Filter strategy for Eloquent relationship fields.
 *
 * Supports whereHas with textual, numeric, and aggregate searches (SUM/COUNT/AVG/MAX/MIN).
 *
 * Configuration via FilterDTO::options:
 *   'whereHas'       => 'supplier'                    (relationship name)
 *   'column'         => 'name'                        (column within the relationship)
 *   'aggregate'      => 'count'                       (optional — 'sum'|'count'|'avg'|'max'|'min')
 *   'aggregateColumn'=> 'amount'                      (column for the aggregate)
 */
class RelationFilterStrategy implements FilterStrategyInterface
{
    protected const ALLOWED_AGGREGATES = ['sum', 'count', 'avg', 'max', 'min'];

    protected const ALLOWED_OPERATORS = ['=', '!=', '>', '<', '>=', '<=', 'LIKE', 'NOT LIKE', 'IN', 'NOT IN'];

    public function normalize(FilterDTO $filter): ?FilterDTO
    {
        $value = $filter->value;

        if ($value === null || $value === '') {
            return null;
        }

        // If value is an options array (select columns), try to extract the real value
        if (is_array($value) && isset($value[0]['value'])) {
            return null; // Invalid structure — ignore
        }

        return $filter;
    }

    public function apply(Builder $query, FilterDTO $filter): Builder
    {
        $normalized = $this->normalize($filter);

        if ($normalized === null) {
            return $query;
        }

        $options = $normalized->options;
        $whereHas = $options['whereHas'] ?? null;
        $column = $options['column'] ?? $options['colRelation'] ?? null;
        $operator = $normalized->operator;
        $value = $normalized->value;
        $aggregate = strtolower($options['aggregate'] ?? '');
        $aggColumn = $options['aggregateColumn'] ?? $column;

        // Operator validation
        if (! in_array(strtoupper($operator), self::ALLOWED_OPERATORS, true)) {
            $operator = '=';
        }

        if (! $whereHas) {
            // Filtro direto na coluna FK — guard against SQL injection via the
            // column name before it reaches where() (matches Text/Numeric/
            // ArrayFilterStrategy; the field is config-driven, never trusted).
            if (! SqlIdentifier::isSafe($normalized->field)) {
                return $query;
            }

            return $query->where($normalized->field, $operator, $value);
        }

        // Aggregate filter (COUNT > 0, SUM >= 100, etc.)
        if ($aggregate && in_array($aggregate, self::ALLOWED_AGGREGATES, true)) {
            return $this->applyAggregateFilter($query, $whereHas, $aggColumn, $aggregate, $operator, $value);
        }

        // Standard whereHas
        return $query->whereHas($whereHas, function (Builder $q) use ($column, $operator, $value) {
            if (! $column || ! SqlIdentifier::isSafe($column)) {
                return;
            }

            // Ensure value is scalar
            if (is_array($value)) {
                $value = $value[0] ?? '';
            }

            $op = strtoupper($operator);
            // Reserved words (`trigger`, `order`) broke the raw SQL (1.58.6).
            $wrapped = $q->getQuery()->getGrammar()->wrap($column);

            match (true) {
                // 1.67.6: the typed text is literal (LikePattern).
                $op === 'LIKE' => $q->whereRaw(LikePattern::lowerColumn($q->getQuery(), $wrapped).' LIKE ?'.LikePattern::ESCAPE, ['%'.LikePattern::literal((string) $value).'%']),
                $op === 'NOT LIKE' => $q->whereRaw(LikePattern::lowerColumn($q->getQuery(), $wrapped).' NOT LIKE ?'.LikePattern::ESCAPE, ['%'.LikePattern::literal((string) $value).'%']),
                $op === 'IN' => $q->whereIn($column, (array) $value),
                $op === 'NOT IN' => $q->whereNotIn($column, (array) $value),
                default => $q->where($column, $operator, $value),
            };
        });
    }

    protected function applyAggregateFilter(
        Builder $query,
        string $relation,
        ?string $column,
        string $aggregate,
        string $operator,
        mixed $value
    ): Builder {
        // The rows of ONE parent are one group (1.67.6): grouping by the related
        // model's own key made every child its own group, so "sum of qty >= 5"
        // compared each line alone and a parent whose lines add up to 5 never
        // matched. The relation's key to the parent is the group now.
        $parentKey = null;
        try {
            $rel = $query->getRelation($relation);
            $parentKey = match (true) {
                $rel instanceof HasOneOrMany => $rel->getQualifiedForeignKeyName(),
                $rel instanceof BelongsToMany => $rel->getQualifiedForeignPivotKeyName(),
                $rel instanceof BelongsTo => $rel->getQualifiedOwnerKeyName(),
                default => null,
            };
        } catch (\Throwable) {
            // whereHas() below reports an unknown relation as it always did.
        }

        return $query->whereHas($relation, function (Builder $q) use ($column, $aggregate, $operator, $value, $parentKey) {
            if (! $column || ! SqlIdentifier::isSafe($column)) {
                return;
            }

            // Only the constant: `select *` with the group by the parent key is
            // a grouping error on PostgreSQL.
            $q->select($q->getQuery()->raw('1'))
                ->groupBy($parentKey ?? $q->getModel()->getKeyName())
                ->havingRaw(
                    strtoupper($aggregate).'('.$q->getQuery()->getGrammar()->wrap($column).') '.$operator.' ?',
                    // A whole number binds as an integer: PDO sends a float as
                    // text, and SQLite orders any integer before any text, so
                    // `SUM(qty) >= '5'` was never true there (1.67.6).
                    [(float) $value == (int) $value ? (int) $value : (float) $value]
                );
        });
    }
}
