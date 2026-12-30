<?php

declare(strict_types=1);

namespace Ptah\Support;

use Illuminate\Support\Str;

/**
 * Reads the `charts` of a screen's config, with the keys of the dashboard's
 * widgets:
 *
 *   {"key": "month", "type": "trend", "label": "Revenue", "aggregate": "sum",
 *    "field": "total", "format": "money", "date_field": "issued_at", "group": "month", "days": 365}
 *   {"key": "status", "type": "breakdown", "label": "By status", "group_by": "status"}
 *
 * A chart that is wrong in any part is left out. `ptah:config:doctor` tells what is wrong.
 */
final class ListingCharts
{
    public const TYPES = ['trend', 'breakdown'];

    /** How each type can be drawn; the first is the default. */
    public const STYLES = ['trend' => ['bar', 'line', 'area'], 'breakdown' => ['bar', 'donut']];

    public const AGGREGATES = ['count', 'sum', 'avg'];

    public const GROUPS = ['day', 'week', 'month'];

    public const FORMATS = ['number', 'money', 'percent'];

    public const COLORS = ['primary', 'success', 'danger', 'warn'];

    /** The options of a line, in the order toLine() writes them. */
    private const OPTIONS = ['type', 'style', 'label', 'aggregate', 'field', 'format', 'date_field', 'group', 'days', 'group_by', 'limit', 'color', 'labels'];

    /** @return list<array<string, mixed>> */
    public static function parse(mixed $charts): array
    {
        $out = [];

        foreach (is_array($charts) ? $charts : [] as $chart) {
            if (self::problem($chart) === null && ! isset($out[$chart['key']])) {
                $out[$chart['key']] = ['label' => trim((string) $chart['label']), 'style' => $chart['style'] ?? 'bar'] + $chart;
            }
        }

        return array_values($out);
    }

    /** Why a chart is not shown, or null when it is right. */
    public static function problem(mixed $chart): ?string
    {
        if (! is_array($chart)) {
            return 'it is not an object';
        }
        if (! is_string($chart['key'] ?? null) || ! preg_match('/^[A-Za-z0-9_-]{1,40}$/D', $chart['key'])) {
            return 'the key takes letters, digits, "-" and "_"';
        }
        if (! is_string($chart['label'] ?? null) || trim($chart['label']) === '') {
            return 'it has no label';
        }
        if (! in_array($chart['type'] ?? null, self::TYPES, true)) {
            return 'the type is not one of '.implode(', ', self::TYPES);
        }

        $known = self::STYLES[$chart['type']];
        if (isset($chart['style']) && ! in_array($chart['style'], $known, true)) {
            return "the style of a {$chart['type']} is not one of ".implode(', ', $known);
        }
        if (($chart['style'] ?? '') === 'donut' && ($chart['aggregate'] ?? '') === 'avg') {
            return 'a donut takes count or sum: averages do not add up to a whole';
        }

        foreach (['aggregate' => self::AGGREGATES, 'group' => self::GROUPS, 'format' => self::FORMATS, 'color' => self::COLORS] as $name => $known) {
            if (isset($chart[$name]) && ! in_array($chart[$name], $known, true)) {
                return "the {$name} is not one of ".implode(', ', $known);
            }
        }
        foreach (['days' => 366, 'limit' => 20] as $name => $most) {
            if (isset($chart[$name]) && (! is_numeric($chart[$name]) || $chart[$name] < 1 || $chart[$name] > $most)) {
                return "{$name} goes from 1 to {$most}";
            }
        }
        if (isset($chart['labels']) && ! is_array($chart['labels'])) {
            return 'labels is not an object';
        }

        if (($chart['aggregate'] ?? 'count') !== 'count' && ! self::column($chart['field'] ?? null)) {
            return "{$chart['aggregate']} needs a valid field";
        }
        if ($chart['type'] === 'trend') {
            return self::column($chart['date_field'] ?? 'created_at') ? null : 'the date_field is not valid';
        }

        $parts = explode('.', is_string($chart['group_by'] ?? null) ? $chart['group_by'] : '');

        return count($parts) <= 2 && array_filter($parts, self::column(...)) === $parts ? null : 'a breakdown needs a valid group_by';
    }

    /**
     * One chart as `ptah:config --chart=` and a line of the visual editor write it:
     *
     *   month:type=trend:label=Revenue:aggregate=sum:field=total:format=money:group=month:days=365
     *   status:type=breakdown:label=By status:group_by=status:labels=open=Open;paid=Paid
     *
     * @return array<string, mixed>
     */
    public static function fromLine(string $line): array
    {
        $parts = preg_split('/:(?=(?:'.implode('|', self::OPTIONS).')=)/', trim($line)) ?: [];
        $chart = ['key' => trim((string) array_shift($parts))];
        $chart['label'] = Str::title(str_replace(['_', '-'], ' ', $chart['key']));

        foreach ($parts as $part) {
            [$name, $value] = array_map(trim(...), explode('=', $part, 2));
            if ($value === '') {
                continue;
            }
            $chart[$name] = in_array($name, ['days', 'limit'], true) && ctype_digit($value) ? (int) $value : $value;
        }

        if (isset($chart['labels'])) {
            $labels = [];
            foreach (explode(';', $chart['labels']) as $pair) {
                [$value, $label] = array_map(trim(...), explode('=', $pair, 2)) + [1 => ''];
                if ($value !== '' && $label !== '') {
                    $labels[$value] = $label;
                }
            }
            $chart['labels'] = $labels;
        }

        return $chart;
    }

    /** @param  array<string, mixed>  $chart */
    public static function toLine(array $chart): string
    {
        $text = static fn (mixed $v): string => is_scalar($v) ? (string) $v : '';
        $line = $text($chart['key'] ?? '');

        foreach (self::OPTIONS as $name) {
            $value = $chart[$name] ?? '';
            if (is_array($value)) {
                $value = implode(';', array_map(static fn ($k, $v): string => $k.'='.$text($v), array_keys($value), $value));
            }
            if ($text($value) !== '') {
                $line .= ":{$name}=".$text($value);
            }
        }

        return $line;
    }

    /**
     * The charts of the visual editor, one per line.
     *
     * @return list<array<string, mixed>>
     */
    public static function fromText(string $text): array
    {
        $lines = array_filter(array_map(trim(...), preg_split('/\R/', $text) ?: []), static fn (string $l): bool => $l !== '');

        return array_values(array_map(self::fromLine(...), $lines));
    }

    public static function toText(mixed $charts): string
    {
        return implode("\n", array_map(self::toLine(...), array_values(array_filter(is_array($charts) ? $charts : [], is_array(...)))));
    }

    /**
     * A date or a date and time as each database writes it: the value a filter
     * takes, and how a person reads it. Null for any other text.
     *
     * @return array{value: string, label: string}|null
     */
    public static function moment(string $text): ?array
    {
        if (! preg_match('/^(\d{4})-(\d\d)-(\d\d)(?:[ T](\d\d:\d\d)(:\d\d)(?:\.(\d+))?(?:Z|[+-]\d\d(?::?\d\d)?)?)?$/D', $text, $m)) {
            return null;
        }
        $day = "{$m[3]}/{$m[2]}/{$m[1]}";
        if (! isset($m[4])) {
            return ['value' => $text, 'label' => $day];
        }
        $fraction = rtrim($m[6] ?? '', '0');

        return ['value' => "{$m[1]}-{$m[2]}-{$m[3]} {$m[4]}{$m[5]}".($fraction === '' ? '' : ".{$fraction}"), 'label' => "{$day} {$m[4]}"];
    }

    private static function column(mixed $name): bool
    {
        return is_string($name) && SqlIdentifier::isSafe($name) && ! str_contains($name, '.');
    }
}
