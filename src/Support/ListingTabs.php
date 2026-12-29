<?php

declare(strict_types=1);

namespace Ptah\Support;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;

/**
 * Reads the `tabs` of a screen's config:
 *
 *   {"key": "late", "label": "Late", "icon": "bx bx-time", "color": "danger",
 *    "filters": [{"field": "due", "operator": "<", "value": "{today}"}]}
 *
 * A tab that is wrong in any part is left out whole: with one filter dropped it
 * would list more than its name says. `ptah:config:doctor` tells what is wrong.
 */
final class ListingTabs
{
    public const OPERATORS = ['=', '!=', '>', '>=', '<', '<=', 'IN', 'NOT IN', 'IS NULL', 'IS NOT NULL'];

    public const COLORS = ['primary', 'success', 'danger', 'warning'];

    /**
     * @return list<array{key: string, label: string, icon: ?string, color: ?string, filters: list<array{field: string, operator: string, value: mixed}>}>
     */
    public static function parse(mixed $tabs): array
    {
        $out = [];

        foreach (is_array($tabs) ? $tabs : [] as $tab) {
            if (self::problem($tab) !== null || isset($out[$tab['key']])) {
                continue;
            }

            $out[$tab['key']] = [
                'key' => $tab['key'],
                'label' => trim((string) $tab['label']),
                'icon' => is_string($tab['icon'] ?? null) && $tab['icon'] !== '' ? $tab['icon'] : null,
                'color' => in_array($tab['color'] ?? null, self::COLORS, true) ? $tab['color'] : null,
                'filters' => array_map(static fn (array $filter): array => [
                    'field' => $filter['field'],
                    'operator' => self::operator($filter),
                    'value' => self::raw($filter),
                ], array_values($tab['filters'])),
            ];
        }

        return array_values($out);
    }

    /** Why a tab is not shown, or null when it is right. */
    public static function problem(mixed $tab): ?string
    {
        if (! is_array($tab)) {
            return 'it is not an object';
        }
        if (! is_string($tab['key'] ?? null) || ! preg_match('/^[A-Za-z0-9_-]{1,40}$/D', $tab['key'])) {
            return 'the key takes letters, digits, "-" and "_"';
        }
        if (! is_string($tab['label'] ?? null) || trim($tab['label']) === '') {
            return 'it has no label';
        }
        if (! is_array($tab['filters'] ?? null) || $tab['filters'] === []) {
            return 'it has no filters';
        }

        foreach ($tab['filters'] as $filter) {
            if (! is_array($filter) || ! is_string($filter['field'] ?? null) || ! SqlIdentifier::isSafe($filter['field']) || str_contains($filter['field'], '.')) {
                return 'a filter has no valid field';
            }
            $operator = self::operator($filter);
            if (! in_array($operator, self::OPERATORS, true)) {
                return 'the operator of "'.$filter['field'].'" is not one of '.implode(', ', self::OPERATORS);
            }
            if (in_array($operator, ['IS NULL', 'IS NOT NULL'], true)) {
                continue;
            }
            $value = self::raw($filter);
            if ($value === [] || $value === null || $value === '') {
                return 'the filter of "'.$filter['field'].'" has no value';
            }
        }

        return null;
    }

    /**
     * One tab as `ptah:config --tab=` and a line of the visual editor write it:
     *
     *   late:label=Late:icon=bx bx-time:color=danger:where=due < {today};status IN open,partial
     *
     * What cannot be read stays in the result as a filter without a field, for
     * problem() to refuse: never a tab with one condition less.
     *
     * @return array<string, mixed>
     */
    public static function fromLine(string $line): array
    {
        $parts = preg_split('/:(?=(?:label|icon|color|where)=)/', trim($line)) ?: [];
        $tab = ['key' => trim((string) array_shift($parts))];
        $tab['label'] = Str::title(str_replace(['_', '-'], ' ', $tab['key']));

        foreach ($parts as $part) {
            [$name, $value] = explode('=', $part, 2);
            if ($name !== 'where') {
                $tab[$name] = trim($value);

                continue;
            }
            foreach (explode(';', $value) as $condition) {
                if (trim($condition) !== '') {
                    $tab['filters'][] = self::condition(trim($condition));
                }
            }
        }

        return array_filter($tab, static fn ($v): bool => $v !== '') + ['key' => '', 'filters' => []];
    }

    /** @param  array<string, mixed>  $tab */
    public static function toLine(array $tab): string
    {
        $text = static fn (mixed $v): string => is_bool($v) ? ($v ? 'true' : 'false') : (is_scalar($v) ? (string) $v : '');
        $line = $text($tab['key'] ?? '');

        foreach (['label', 'icon', 'color'] as $name) {
            if ($text($tab[$name] ?? '') !== '') {
                $line .= ":{$name}=".$text($tab[$name]);
            }
        }

        $conditions = [];
        foreach (is_array($tab['filters'] ?? null) ? $tab['filters'] : [] as $filter) {
            if (is_array($filter)) {
                $value = $filter['value'] ?? '';
                $conditions[] = trim($text($filter['field'] ?? '').' '.self::operator($filter).' '
                    .(is_array($value) ? implode(',', array_map($text, $value)) : $text($value)));
            }
        }

        return $line.':where='.implode(';', $conditions);
    }

    /**
     * The tabs of the visual editor, one per line.
     *
     * @return list<array<string, mixed>>
     */
    public static function fromText(string $text): array
    {
        $lines = array_filter(array_map(trim(...), preg_split('/\R/', $text) ?: []), static fn (string $l): bool => $l !== '');

        return array_values(array_map(self::fromLine(...), $lines));
    }

    public static function toText(mixed $tabs): string
    {
        return implode("\n", array_map(self::toLine(...), array_values(array_filter(is_array($tabs) ? $tabs : [], is_array(...)))));
    }

    /** @return array{field: string, operator?: string, value?: string} */
    private static function condition(string $text): array
    {
        if (! preg_match('/^(\w+)(?:\s+(IS NOT NULL|IS NULL|NOT IN|IN)\b|\s*(!=|>=|<=|=|>|<))\s*(.*)$/iD', $text, $m)) {
            return ['field' => ''];
        }

        $operator = strtoupper($m[2] !== '' ? $m[2] : $m[3]);

        return ['field' => $m[1], 'operator' => $operator] + (str_starts_with($operator, 'IS ') ? [] : ['value' => trim($m[4])]);
    }

    /** The value a filter compares with now: `{today}`, `{today-30}` and `{user}` are resolved here. */
    public static function value(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_values(array_filter(array_map(self::value(...), $value), static fn ($v) => $v !== null));
        }
        if ($value === '{user}') {
            return Auth::id();
        }
        if (is_string($value) && preg_match('/^\{today(?:([+-])(\d{1,4}))?\}$/D', $value, $m)) {
            $days = (int) ($m[2] ?? 0);

            return Date::today()->addDays(($m[1] ?? '+') === '-' ? -$days : $days)->toDateString();
        }

        return match ($value) {
            'true' => true,
            'false' => false,
            default => $value,
        };
    }

    /**
     * The value when a column of this type can hold it, else null; of a list,
     * the ones that fit. PostgreSQL refuses to compare "abc" to a number, and
     * MySQL reads it as 0.
     */
    public static function fitting(string $type, mixed $value): mixed
    {
        if (is_array($value)) {
            return array_values(array_filter(array_map(static fn (mixed $v): mixed => self::fitting($type, $v), $value), static fn (mixed $v): bool => $v !== null));
        }
        $text = is_bool($value) ? (string) (int) $value : (is_scalar($value) ? trim((string) $value) : '');

        $fits = match (true) {
            preg_match('/^(tiny|small|medium|big)?int(eger|\d)?\b/', $type) === 1 => preg_match('/^[+-]?\d{1,18}$/D', $text) === 1,
            preg_match('/^(numeric|decimal|real|double|float)/', $type) === 1 => is_numeric($text),
            preg_match('/^(date|timestamp)/', $type) === 1 => preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:[ T]\d{2}:\d{2}(?::\d{2})?)?$/D', $text, $m) === 1
                && checkdate((int) $m[2], (int) $m[3], (int) $m[1]),
            str_starts_with($type, 'bool') => in_array($text, ['0', '1'], true),
            default => true,
        };

        return $fits ? $value : null;
    }

    /** @param  array<string, mixed>  $filter */
    private static function operator(array $filter): string
    {
        return is_string($filter['operator'] ?? '=') ? strtoupper(trim($filter['operator'] ?? '=')) : '';
    }

    /**
     * A list for IN and NOT IN (also written `open,late`), one value for the rest.
     *
     * @param  array<string, mixed>  $filter
     */
    private static function raw(array $filter): mixed
    {
        $value = $filter['value'] ?? null;

        if (in_array(self::operator($filter), ['IN', 'NOT IN'], true)) {
            $list = is_array($value) ? $value : explode(',', is_scalar($value) ? (string) $value : '');

            return array_values(array_filter(
                array_map(static fn ($v) => is_string($v) ? trim($v) : $v, $list),
                static fn ($v): bool => is_scalar($v) && $v !== '',
            ));
        }

        return is_scalar($value) ? $value : null;
    }
}
