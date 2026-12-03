<?php

declare(strict_types=1);

namespace Ptah\Services\Crud\Filters;

use Illuminate\Database\Eloquent\Builder;
use Ptah\Contracts\FilterStrategyInterface;
use Ptah\DTO\FilterDTO;
use Ptah\Support\SqlIdentifier;

/**
 * Filter strategy for numeric fields.
 *
 * Supported operators: =, !=, >, <, >=, <=, BETWEEN, IN, NOT IN
 */
class NumericFilterStrategy implements FilterStrategyInterface
{
    public function normalize(FilterDTO $filter): ?FilterDTO
    {
        $value = $filter->value;

        if ($value === null || $value === '') {
            return null;
        }

        // Array with 2 items automatically becomes BETWEEN
        if (is_array($value) && count($value) === 2) {
            [$from, $to] = array_values($value);
            if (($from ?? '') === '' && ($to ?? '') === '') {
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

        // Guard against SQL injection via the column name before any raw SQL
        // (matches TextFilterStrategy — the field is config-driven).
        if (! SqlIdentifier::isSafe($field)) {
            return $query;
        }

        // Automatic BETWEEN if value is an array [from, to] (keyed or not: a
        // forged `{from, to}` was "Undefined array key 0", a 500 — 1.67.6).
        if (is_array($value) && count($value) === 2) {
            [$from, $to] = array_map(fn ($v) => $v === null ? '' : $v, array_values($value));
            $low = $from === '' ? null : self::number($from);
            $high = $to === '' ? null : self::number($to);
            if (($from !== '' && $low === null) || ($to !== '' && $high === null)) {
                return $query->whereRaw('1 = 0');
            }

            if ($low !== null && $high !== null) {
                return $query->whereBetween($field, [$low, $high]);
            }

            if ($low !== null) {
                return $query->where($field, '>=', $low);
            }

            if ($high !== null) {
                return $query->where($field, '<=', $high);
            }

            return $query;
        }

        return match (true) {
            $operator === 'IN' && is_array($value) => $query->whereIn($field, $value),
            $operator === 'NOT IN' && is_array($value) => $query->whereNotIn($field, $value),
            $operator === 'BETWEEN' && is_string($value) => $this->applyBetweenString($query, $field, $value),
            $operator === 'IS NULL' => $query->whereNull($field),
            $operator === 'IS NOT NULL' => $query->whereNotNull($field),
            // "4,5" (typed the Brazilian way) is 4.5; a value that is not a
            // number matches nothing, as in the Rust port — the raw text was an
            // SQL error on PostgreSQL (1.67.6).
            default => self::number($value) === null
                ? $query->whereRaw('1 = 0')
                : $query->where($field, $normalized->operator, self::number($value)),
        };
    }

    /** A typed number: "1.234,56" and "4,5" the Brazilian way, "1234.56", or null. */
    public static function number(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }
        if (! is_string($value)) {
            return null;
        }
        $text = trim($value);
        if (str_contains($text, ',')) {
            $text = str_replace(',', '.', str_replace('.', '', $text));
        }

        return is_numeric($text) ? (float) $text : null;
    }

    protected function applyBetweenString(Builder $query, string $field, string $value): Builder
    {
        $parts = array_map('trim', explode(',', $value));

        if (count($parts) === 2 && self::number($parts[0]) !== null && self::number($parts[1]) !== null) {
            return $query->whereBetween($field, [self::number($parts[0]), self::number($parts[1])]);
        }

        return self::number($value) === null ? $query->whereRaw('1 = 0') : $query->where($field, '=', self::number($value));
    }
}
