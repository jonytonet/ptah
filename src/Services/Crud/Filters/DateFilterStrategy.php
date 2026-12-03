<?php

declare(strict_types=1);

namespace Ptah\Services\Crud\Filters;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Ptah\Contracts\FilterStrategyInterface;
use Ptah\DTO\FilterDTO;

/**
 * Filter strategy for date and datetime fields.
 *
 * Supported operators: =, !=, >, <, >=, <=, BETWEEN
 * Normalises dates via Carbon to ensure startOfDay / endOfDay in BETWEEN.
 */
class DateFilterStrategy implements FilterStrategyInterface
{
    /** The comparisons a date takes; any other operator (a LIKE from a text panel) is `=`. */
    private const COMPARISONS = ['=', '!=', '<>', '>', '>=', '<', '<='];

    /** @param string $type 'date' or 'datetime' */
    public function __construct(protected string $type = 'date') {}

    /**
     * The day of a typed value, as `Y-m-d`, or null when it is not a date
     * (1.67.6): `2026-12-02` (or the start of an instant) and the Brazilian
     * `02/12/2026`. Before, the raw text reached the SQL: PostgreSQL refused
     * it with an error (a 500 for "abc" in the URL), and "01/11/2026" was read
     * by Carbon as January 11.
     */
    public static function day(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }
        $text = trim((string) $value);
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $text, $m) === 1 && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return "{$m[1]}-{$m[2]}-{$m[3]}";
        }
        if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $text, $m) === 1 && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
        }

        return null;
    }

    /** No row: a value that is not a date matches nothing, as in the Rust port. */
    private static function none(Builder $query): Builder
    {
        return $query->whereRaw('1 = 0');
    }

    public function normalize(FilterDTO $filter): ?FilterDTO
    {
        $value = $filter->value;

        if ($value === null || $value === '') {
            return null;
        }

        if (is_array($value)) {
            [$from, $to] = array_pad($value, 2, null);
            if (! $from && ! $to) {
                return null;
            }
        }

        return $filter;
    }

    public function apply(Builder $query, FilterDTO $filter): Builder
    {
        $normalized = $this->normalize($filter);

        if ($normalized === null) {
            return $query;
        }

        $operator = strtoupper($normalized->operator);
        $field = $normalized->field;
        $value = $normalized->value;

        // Array [from, to] ⟹ BETWEEN
        if (is_array($value)) {
            [$from, $to] = array_pad($value, 2, null);

            // Um dia so (de = ate, ex. "filtrar por este valor"): whereDate,
            // que casa em todo banco. O intervalo 00:00..23:59 nao casava uma
            // coluna `date` no SQLite, que compara '2026-01-10' como texto.
            if ($from !== null && $from === $to && strlen((string) $from) === 10) {
                $day = self::day($from);

                return $day === null ? self::none($query) : $query->whereDate($field, '=', $day);
            }

            return $this->applyRange($query, $field, $from, $to);
        }

        // String "data1,data2" ⟹ BETWEEN
        if ($operator === 'BETWEEN' && is_string($value) && str_contains($value, ',')) {
            $parts = array_map('trim', explode(',', $value, 2));

            return $this->applyRange($query, $field, $parts[0] ?? null, $parts[1] ?? null);
        }

        // Whole range {field}_start / {field}_end already resolved in FilterService
        if ($operator === 'BETWEEN' && is_string($value)) {
            $day = self::day($value);

            return $day === null ? self::none($query) : $query->whereDate($field, '=', $day);
        }

        // IS NULL / IS NOT NULL
        if ($operator === 'IS NULL') {
            return $query->whereNull($field);
        }

        if ($operator === 'IS NOT NULL') {
            return $query->whereNotNull($field);
        }

        // Simple comparisons. A text operator (LIKE, from a datetime column the
        // panel draws as text) is `=`: whereDate() with LIKE was an SQL error
        // on PostgreSQL (1.67.6).
        $op = in_array($normalized->operator, self::COMPARISONS, true) ? $normalized->operator : '=';
        if ($this->type === 'datetime' && is_string($value) && strlen(trim($value)) > 10 && self::day($value) !== null) {
            try {
                return $query->where($field, $op, Carbon::parse($value)->toDateTimeString());
            } catch (\Throwable) {
                // Not an instant: the day below.
            }
        }

        $day = self::day($value);

        return $day === null ? self::none($query) : $query->whereDate($field, $op, $day);
    }

    protected function applyRange(Builder $query, string $field, ?string $from, ?string $to): Builder
    {
        $start = $from ? self::day($from) : null;
        $end = $to ? self::day($to) : null;
        // A limit that is not a date matches nothing (1.67.6): the raw text
        // reached the SQL and PostgreSQL answered with an error.
        if (($from && $start === null) || ($to && $end === null)) {
            return self::none($query);
        }

        if ($start !== null && $end !== null) {
            return $query->whereBetween($field, [Carbon::parse($start)->startOfDay()->toDateTimeString(), Carbon::parse($end)->endOfDay()->toDateTimeString()]);
        }

        if ($start !== null) {
            return $query->where($field, '>=', Carbon::parse($start)->startOfDay()->toDateTimeString());
        }

        if ($end !== null) {
            return $query->where($field, '<=', Carbon::parse($end)->endOfDay()->toDateTimeString());
        }

        return $query;
    }
}
