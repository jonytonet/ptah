<?php

declare(strict_types=1);

namespace Ptah\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * The columns of a model's table, read once per request (1.65.2).
 *
 * `qualify()` puts the table in front of a bare column of the screen's own
 * table. Without it, a listing with a JOIN (sort by a relation, or the config's
 * `joins`) broke the search and the filters on any column both tables have:
 * `LOWER(is_active) LIKE ...` → MySQL 1052 "Column 'is_active' is ambiguous".
 */
final class TableColumns
{
    /** @var array<string, list<string>|null> */
    private static array $memo = [];

    /**
     * The lower-cased columns, or null when the schema cannot be read.
     *
     * @return list<string>|null
     */
    public static function of(Model $model): ?array
    {
        $key = $model->getConnectionName().'|'.$model->getTable();

        if (! array_key_exists($key, self::$memo)) {
            try {
                $columns = array_map('strtolower', $model->getConnection()->getSchemaBuilder()->getColumnListing($model->getTable()));
                self::$memo[$key] = $columns === [] ? null : $columns;
            } catch (\Throwable) {
                self::$memo[$key] = null;
            }
        }

        return self::$memo[$key];
    }

    /**
     * `table.column` for a bare column the table is known to have. Anything
     * else comes back as it was: a dotted name, an unsafe one, a column of a
     * joined table (`colsSource`), or any column when the schema is unreadable.
     */
    public static function qualify(Model $model, string $column): string
    {
        if ($column === '' || str_contains($column, '.') || ! SqlIdentifier::isSafe($column)) {
            return $column;
        }

        $columns = self::of($model);

        return $columns !== null && in_array(strtolower($column), $columns, true)
            ? $model->getTable().'.'.$column
            : $column;
    }

    /** Forgets what was read (tests that change a table mid-run). */
    public static function flush(): void
    {
        self::$memo = [];
    }
}
