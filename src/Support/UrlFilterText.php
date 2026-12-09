<?php

declare(strict_types=1);

namespace Ptah\Support;

/**
 * The text of one link filter (`?f[...]`) in the "Link filters" banner
 * (1.70.1): each value shown as the option's label, as the table and the
 * filter panel show it, and the operator in words.
 *
 *   - `colsRendererBadges` → the `label` of the item with that `value`;
 *   - `colsSelect` (map or list) → the label whose value matches;
 *   - a boolean column (`colsRenderer: boolean`, `colsHelper: yesOrNot`,
 *     `colsTipo: boolean`) → Yes / No;
 *   - `!=` / `NOT IN` → "except …", `LIKE` → "contains …", `>` etc. keep
 *     their sign, `BETWEEN` → "a – b".
 *
 * A value with no label is shown as it is.
 */
final class UrlFilterText
{
    /**
     * @param  array<string, mixed>|null  $col  the column (null: no column, raw values)
     * @param  array{op?: mixed, val?: mixed}  $spec
     */
    public static function of(?array $col, array $spec): string
    {
        $op = strtoupper(trim(is_string($spec['op'] ?? null) ? $spec['op'] : '='));
        $raw = $spec['val'] ?? '';
        $items = array_values(array_filter(is_array($raw) ? $raw : [$raw], 'is_scalar'));
        $labels = array_map(fn ($v) => self::label($col ?? [], $v), $items);

        return match ($op) {
            '!=', '<>', 'NOT IN' => __('ptah::ui.url_filter_except').' '.implode(', ', $labels),
            'LIKE' => __('ptah::ui.url_filter_contains').' '.implode(', ', $labels),
            'NOT LIKE' => __('ptah::ui.url_filter_not_contains').' '.implode(', ', $labels),
            '>', '>=', '<', '<=' => $op.' '.implode(', ', $labels),
            'BETWEEN' => implode(' – ', $labels),
            default => implode(', ', $labels),
        };
    }

    /** @param  array<string, mixed>  $col */
    private static function label(array $col, mixed $value): string
    {
        $text = is_bool($value) ? ($value ? '1' : '0') : (string) $value;

        $boolean = ($col['colsRenderer'] ?? '') === 'boolean'
            || ($col['colsHelper'] ?? '') === 'yesOrNot'
            || ($col['colsTipo'] ?? '') === 'boolean';
        if ($boolean) {
            return in_array(strtolower($text), ['1', 'true', 's', 'yes', 'sim'], true)
                ? (string) __('ptah::ui.bool_yes')
                : (string) __('ptah::ui.bool_no');
        }

        foreach ((array) ($col['colsRendererBadges'] ?? []) as $badge) {
            if (is_array($badge) && Scalar::text($badge['value'] ?? null) === $text && Scalar::text($badge['label'] ?? '') !== '') {
                return Scalar::text($badge['label']);
            }
        }

        if (! empty($col['colsSelect'])) {
            foreach (SelectOptions::ordered($col) as $label => $optionValue) {
                if (Scalar::text($optionValue) === $text) {
                    return (string) $label;
                }
            }
        }

        return $text;
    }
}
