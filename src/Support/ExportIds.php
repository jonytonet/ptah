<?php

declare(strict_types=1);

namespace Ptah\Support;

use Illuminate\Database\Eloquent\Builder;

/**
 * Restricts an export query to the ids the listing collected.
 *
 * A bound `whereIn` sends one placeholder per id, and a database caps those
 * (65,535 in MySQL, 2,100 in SQL Server): a 1,000-page export, with tens of
 * thousands of ids, died there. Integer ids are inlined instead — they cannot
 * carry SQL — and anything else (uuid, string keys) stays bound.
 */
final class ExportIds
{
    /** @param  array<int, mixed>  $ids */
    public static function constrain(Builder $query, string $column, array $ids): void
    {
        if ($ids !== [] && array_filter($ids, fn ($id): bool => ! is_int($id)) === []) {
            $query->whereIntegerInRaw($column, $ids);

            return;
        }

        $query->whereIn($column, $ids);
    }
}
