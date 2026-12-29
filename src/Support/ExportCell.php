<?php

declare(strict_types=1);

namespace Ptah\Support;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * What a cell of the exported file (Excel and PDF, sync and queued) holds —
 * what the listing shows, not the raw column (1.67.7).
 *
 * The file took `data_get($row, $field)`: a relation column (`client_id` with
 * `colsRelacao: client` + `colsRelacaoExibe: name`) went out as the id `2`, a
 * nested one (`agent.zone.name`) empty, a select as its stored value (`paid`
 * instead of "Pago") and a `date` column as `03/12/2026 00:00:00`. The export
 * column carries the relation `path` and the select `options` now.
 */
final class ExportCell
{
    /**
     * The value of `$column` in `$row`: through the relation the cell shows,
     * then the select label.
     *
     * @param  array<string, mixed>  $column  an export column (field, path, options, type…)
     */
    public static function value(mixed $row, array $column): mixed
    {
        if (is_array($column['links'] ?? null)) {
            return $row instanceof Model ? ManyToMany::text(ManyToMany::linked($row, $column['links'])) : null;
        }

        $path = (string) ($column['path'] ?? '');
        $value = Scalar::of(data_get($row, $path !== '' ? $path : (string) ($column['field'] ?? '')));

        if (($column['type'] ?? '') === 'repeater') {
            return Repeater::text($column, $value);
        }

        if (($column['type'] ?? '') === 'richtext' && is_string($value)) {
            return RichText::text($value);
        }

        $options = $column['options'] ?? null;
        if (is_array($options) && $options !== [] && (is_string($value) || is_int($value) || is_float($value))) {
            $label = $options[(string) $value] ?? null;
            if ($label !== null) {
                return (string) $label;
            }
        }

        // A `date`/`datetime` column read without a cast is the database text.
        if (is_string($value) && in_array($column['type'] ?? '', ['date', 'datetime'], true)
            && preg_match('/^\d{4}-\d{2}-\d{2}([ T]\d{2}:\d{2}(:\d{2})?)?/', $value)) {
            try {
                return Carbon::parse($value);
            } catch (Throwable) {
                return $value;
            }
        }

        return $value;
    }

    /**
     * A number with the separators of the locale (`ptah::ui.number_dec_point`
     * and `number_thousands`): `1.253,08` in pt_BR, `1,253.08` in en.
     */
    public static function number(float|int|string $value, int $decimals): string
    {
        return number_format((float) $value, $decimals, (string) __('ptah::ui.number_dec_point'), (string) __('ptah::ui.number_thousands'));
    }

    /** A boolean as the locale's Yes/No (`ptah::ui.bool_yes` / `bool_no`). */
    public static function bool(bool $value): string
    {
        return (string) __($value ? 'ptah::ui.bool_yes' : 'ptah::ui.bool_no');
    }

    /** `d/m/Y` for a `date` column, `d/m/Y H:i:s` for the others. */
    public static function dateFormat(array $column): string
    {
        return ($column['type'] ?? '') === 'date' ? 'd/m/Y' : 'd/m/Y H:i:s';
    }

    /**
     * A PDF total as text: a count is a whole number (`29`, not `29,00`).
     *
     * @param  array<string, mixed>  $total  field, label, aggregate, value
     */
    public static function total(array $total): string
    {
        $value = $total['value'] ?? null;

        if (! is_numeric($value)) {
            return (string) ($value ?? '');
        }

        return self::number($value, ($total['aggregate'] ?? '') === 'count' ? 0 : 2);
    }

    /**
     * The relations the columns read through, to eager load.
     *
     * @param  array<int, array<string, mixed>>  $columns
     * @return list<string>
     */
    public static function relations(array $columns, ?Model $model = null): array
    {
        $out = [];
        foreach ($columns as $column) {
            if ($model !== null && is_array($column['links'] ?? null)) {
                array_push($out, ...ManyToMany::eager($model, $column['links']));
            }
            $path = (string) ($column['path'] ?? '');
            if (str_contains($path, '.')) {
                $out[] = substr($path, 0, (int) strrpos($path, '.'));
            }
        }

        return array_values(array_unique($out));
    }

    /**
     * The export column of a config column: the relation path and the select
     * options the cell needs.
     *
     * @param  array<string, mixed>  $col  a `cols` entry
     * @return array<string, mixed>
     */
    public static function describe(array $col): array
    {
        $out = Repeater::is($col) ? ['colsRepeater' => (string) ($col['colsRepeater'] ?? '')] : [];
        if (ManyToMany::is($col)) {
            return ['links' => array_intersect_key($col, array_flip(['colsNomeFisico', 'colsTipo', 'colsSDModel', 'colsSDValor', 'colsSDLabel', 'colsSDMaskOne', ...ManyToMany::PIVOT_KEYS]))];
        }
        $nested = trim((string) ($col['colsRelacaoNested'] ?? ''));
        $relation = trim((string) ($col['colsRelacao'] ?? ''));
        $shown = trim((string) ($col['colsRelacaoExibe'] ?? ''));

        if ($nested !== '' && preg_match('/^[A-Za-z_][A-Za-z0-9_]*(\.[A-Za-z_][A-Za-z0-9_]*)+$/', $nested)) {
            $out['path'] = $nested;
        } elseif ($relation !== '' && $shown !== '' && empty($col['colsSource'])
            && preg_match('/^[A-Za-z_][A-Za-z0-9_.]*$/', $relation.'.'.$shown)) {
            $out['path'] = $relation.'.'.$shown;
        }

        $map = $col['colsSelect'] ?? null;
        if (($col['colsTipo'] ?? '') === 'select' && is_array($map) && $map !== []) {
            $options = [];
            foreach ($map as $label => $value) {
                if (is_scalar($value)) {
                    $options[(string) $value] = (string) $label;
                }
            }
            $out['options'] = $options;
        }

        return $out;
    }

    /**
     * Orders the rows as the listing did: the ids arrive in the listing's
     * order (group break, relation sort and all), which `whereIn` loses.
     *
     * @param  array<int, int|string>  $ids
     */
    public static function orderByIds(Builder $query, string $column, array $ids): bool
    {
        if ($ids === [] || ! SqlIdentifier::isSafe($column)) {
            return false;
        }

        $wrapped = $query->getQuery()->getGrammar()->wrap($column);
        $cases = [];
        $bindings = [];
        // Whole numbers go inline (no binding limit on a large queued export).
        $integers = array_filter($ids, fn ($id): bool => ! is_int($id)) === [];
        foreach (array_values($ids) as $i => $id) {
            if ($integers) {
                $cases[] = 'WHEN '.$id.' THEN '.$i;
            } else {
                $cases[] = 'WHEN ? THEN '.$i;
                $bindings[] = $id;
            }
        }

        $query->orderByRaw('CASE '.$wrapped.' '.implode(' ', $cases).' END', $bindings);

        return true;
    }
}
