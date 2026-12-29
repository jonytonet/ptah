<?php

declare(strict_types=1);

namespace Ptah\Support;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Grammars\PostgresGrammar;

/**
 * What a person typed, matched literally by a case-insensitive LIKE (1.67.6).
 *
 * The search and the text filters put the typed text straight into the
 * pattern: `%` and `_` acted as wildcards, so searching "100%" listed every
 * row, "a_b" matched "aXb", and "ends with 100%" matched a value that merely
 * contained "100". The text is escaped now, with `!` as the escape character
 * — the one that means the same in MySQL, PostgreSQL, SQLite and SQL Server
 * (a backslash is itself an escape inside MySQL string literals).
 *
 * The column goes through LOWER(); on PostgreSQL it is cast to text first,
 * because LOWER() of a timestamp or a number does not exist there and a LIKE
 * filter on such a column answered 500.
 */
final class LikePattern
{
    public const ESCAPE = " ESCAPE '!'";

    /** The typed text, lower-cased, with the LIKE wildcards made literal. */
    public static function literal(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($value));
    }

    /**
     * The LIKE that ignores upper and lower case: the plain one in MySQL and
     * SQLite, ILIKE on PostgreSQL (1.74.0, the searches of the admin screens).
     */
    public static function operator(EloquentBuilder|Builder $query): string
    {
        return ($query instanceof EloquentBuilder ? $query->getQuery() : $query)->getGrammar() instanceof PostgresGrammar ? 'ilike' : 'like';
    }

    /** `LOWER(col)`, with the cast PostgreSQL needs for a column that is not text. */
    public static function lowerColumn(Builder $query, string $wrapped): string
    {
        return $query->getGrammar() instanceof PostgresGrammar
            ? 'LOWER(CAST('.$wrapped.' AS TEXT))'
            : 'LOWER('.$wrapped.')';
    }
}
