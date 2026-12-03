<?php

declare(strict_types=1);

namespace Ptah\Tests\Unit\Support;

use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Support\MigrationTimestamp;
use Ptah\Tests\TestCase;

class MigrationTimestampTest extends TestCase
{
    #[Test]
    public function consecutive_stamps_are_strictly_increasing_even_in_the_same_second(): void
    {
        $stamps = [MigrationTimestamp::next(), MigrationTimestamp::next(), MigrationTimestamp::next()];

        $this->assertMatchesRegularExpression('/^\d{4}_\d{2}_\d{2}_\d{6}$/', $stamps[0]);
        $sorted = $stamps;
        sort($sorted);
        $this->assertSame($sorted, $stamps);
        $this->assertCount(3, array_unique($stamps));
    }

    #[Test]
    public function the_install_commands_do_not_share_a_stamp_when_run_in_the_same_second(): void
    {
        $dir = sys_get_temp_dir().'/ptah-stamp-'.uniqid();
        $this->app->useDatabasePath($dir.'/database');
        $this->app->useConfigPath($dir.'/config');

        try {
            foreach (['ptah:settings:install', 'ptah:attachments:install', 'ptah:history:install'] as $command) {
                $this->artisan($command)->assertExitCode(0);
            }

            $files = array_map('basename', glob($dir.'/database/migrations/*.php'));
            $this->assertCount(3, $files);
            $stamps = array_map(fn (string $f) => substr($f, 0, 17), $files);
            $this->assertCount(3, array_unique($stamps), 'Dois carimbos iguais ficam ordenados pelo nome do arquivo.');
        } finally {
            (new Filesystem)->deleteDirectory($dir);
        }
    }
}
