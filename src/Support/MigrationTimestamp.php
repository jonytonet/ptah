<?php

declare(strict_types=1);

namespace Ptah\Support;

/**
 * Carimbo `Y_m_d_His` das migrations que o ptah gera, estritamente crescente
 * dentro do processo: o ptah:blueprint chama o forge em sequencia (ordem
 * topologica das FKs) e duas migrations no mesmo segundo ficavam com o mesmo
 * carimbo, ordenadas pelo nome do arquivo. Vale para o forge, os `*:install`
 * e o ptah:field, que dividem o mesmo contador.
 */
final class MigrationTimestamp
{
    /** Ultimo carimbo entregue nesta execucao (epoch). */
    private static ?int $last = null;

    public static function next(): string
    {
        $now = time();

        if (self::$last !== null && $now <= self::$last) {
            $now = self::$last + 1;
        }

        self::$last = $now;

        return date('Y_m_d_His', $now);
    }
}
