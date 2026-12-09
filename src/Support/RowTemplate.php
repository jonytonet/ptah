<?php

declare(strict_types=1);

namespace Ptah\Support;

/**
 * Fills `%field%` in a URL template from one row (1.70.1): a link row action
 * (since 1.50.0) and the row link `configLinkLinha`.
 *
 * Each `%field%` becomes the row's value through Scalar::of, URL-encoded with
 * rawurlencode. A column denied to the user or in the model's `$hidden` is
 * never substituted (empty). `%id%` is a field like any other.
 */
final class RowTemplate
{
    private const PLACEHOLDER = '/%([A-Za-z_][A-Za-z0-9_]*)%/';

    /**
     * The template with every `%field%` filled.
     *
     * With $nullOnEmpty, a field that comes out empty (null, '', a denied or
     * hidden column, a value that is not scalar) makes the whole result null:
     * a row link to `/clients/` would be a link to the wrong place.
     *
     * @param  list<string>  $never  denied and hidden columns
     */
    public static function fill(string $template, mixed $row, array $never = [], bool $nullOnEmpty = false): ?string
    {
        $empty = false;

        $filled = preg_replace_callback(self::PLACEHOLDER, function (array $m) use ($row, $never, &$empty): string {
            $text = self::value($m[1], $row, $never);
            if ($text === '') {
                $empty = true;
            }

            return rawurlencode($text);
        }, $template) ?? $template;

        return $nullOnEmpty && $empty ? null : $filled;
    }

    /** @param  list<string>  $never */
    private static function value(string $field, mixed $row, array $never): string
    {
        if (in_array($field, $never, true)) {
            return '';
        }

        $value = Scalar::of(data_get($row, $field));

        return match (true) {
            is_bool($value) => $value ? '1' : '0',
            is_scalar($value) => (string) $value,
            default => '',
        };
    }
}
