<?php

declare(strict_types=1);

namespace Ptah\Support;

/**
 * The inline style of a row painted by `contitionStyles`, with a text colour
 * that reads on it (1.67.7). A rule that sets a background and says nothing of
 * the text left the theme's text on the row — in dark mode light text on a
 * light row, 1.3:1. Mirrors `rowStyle()` / `luminance()` of
 * resources/js/core/crud/screen.ts (same threshold, same colours): keep both in step.
 */
final class RowStyle
{
    /** Text colour on a light row / on a dark row. */
    private const DARK_TEXT = '#1e293b';

    private const LIGHT_TEXT = '#f8fafc';

    /** Above this luminance the row counts as light. */
    private const LIGHT_THRESHOLD = 0.4;

    /**
     * The style of a row that paints a readable-colour background, with `color:`
     * appended when the rule chooses no text colour, and (1.68.0) the declarations
     * `rowStyle()` adds: color-scheme, --pc-sticky-bg / --pc-sticky-hover,
     * --pc-hexbadge-ink and --pc-row-ink. Anything else (no background, a colour that cannot be
     * read such as `var(--x)`) comes back as is.
     */
    public static function readable(string $style): string
    {
        if ($style === '') {
            return $style;
        }

        $declarations = [];
        foreach (explode(';', $style) as $rule) {
            $parts = explode(':', $rule, 2);
            $name = trim($parts[0]);

            if ($name !== '' && count($parts) === 2) {
                $declarations[strtolower($name)] = trim($parts[1]);
            }
        }

        $background = $declarations['background-color'] ?? $declarations['background'] ?? '';
        $lum = $background !== '' ? self::luminance($background) : null;

        if ($lum === null) {
            return $style;
        }

        $light = $lum > self::LIGHT_THRESHOLD;
        $ink = ($declarations['color'] ?? '') !== '' ? $declarations['color'] : ($light ? self::DARK_TEXT : self::LIGHT_TEXT);
        $extra = ($declarations['color'] ?? '') !== '' ? '' : ';color:'.$ink;

        // 1.68.0: the fixed actions cell follows the painted row (it kept the
        // theme's surface), the native checkboxes take the row's scheme (black
        // boxes on a light row in dark mode) and a hex badge picks its ink for
        // the row. `$background` passed luminance(): a bare #hex or rgb().
        $extra .= ';color-scheme:'.($light ? 'light' : 'dark')
            .';--pc-sticky-bg:'.$background.';--pc-sticky-hover:'.$background
            .';--pc-hexbadge-ink:'.($light ? '#000' : '#fff')
            // 1.68.0: the row's readable ink for its action icons (the theme's
            // accent / danger / muted sat at 1.1-1.6:1 on a light row in dark
            // mode) — ptah-components.css: `[style*="--pc-row-ink"] .ptah-c-act_*`.
            .';--pc-row-ink:'.$ink;

        return rtrim(rtrim($style), ';').$extra;
    }

    /** Relative luminance (WCAG) of a `#rgb`, `#rrggbb` or `rgb()` colour; null for anything else. */
    public static function luminance(string $color): ?float
    {
        $color = trim($color);

        if (preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})\z/i', $color, $hex) === 1) {
            $h = strlen($hex[1]) === 3
                ? implode('', array_map(static fn (string $c): string => $c.$c, str_split($hex[1])))
                : $hex[1];
            $rgb = [hexdec(substr($h, 0, 2)), hexdec(substr($h, 2, 2)), hexdec(substr($h, 4, 2))];
        } elseif (preg_match('/^rgba?\(\s*(\d+)[\s,]+(\d+)[\s,]+(\d+)/i', $color, $fn) === 1) {
            $rgb = [(int) $fn[1], (int) $fn[2], (int) $fn[3]];
        } else {
            return null;
        }

        [$r, $g, $b] = array_map(static function (int|float $v): float {
            $c = $v / 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, $rgb);

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }
}
