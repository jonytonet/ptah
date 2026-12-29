<?php

declare(strict_types=1);

namespace Ptah\Support;

/**
 * The shape of a CNPJ. Since July 2026 its first twelve positions may be
 * letters; the last two, the check digits, are still numbers.
 *
 * @internal
 */
final class Cnpj
{
    /** The CNPJ without its punctuation, or null when it does not have the shape of one. */
    public static function bare(string $value): ?string
    {
        $bare = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $value));

        return preg_match('/^[0-9A-Z]{12}[0-9]{2}$/D', $bare) === 1 ? $bare : null;
    }
}
