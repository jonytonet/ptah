<?php

declare(strict_types=1);

namespace Ptah\Tests\Unit\Support;

use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Models\Role;
use Ptah\Support\LikePattern;
use Ptah\Tests\TestCase;

class LikePatternOperatorTest extends TestCase
{
    #[Test]
    public function postgresql_needs_ilike_to_ignore_the_case(): void
    {
        config(['database.connections.pg' => ['driver' => 'pgsql', 'host' => 'nowhere', 'database' => 'x', 'username' => 'x', 'password' => '']]);

        $this->assertSame('like', LikePattern::operator(Role::query()));
        $this->assertSame('ilike', LikePattern::operator(Role::on('pg')));
        $this->assertSame('ilike', LikePattern::operator(DB::connection('pg')->table('roles')));
    }

    #[Test]
    public function no_admin_search_uses_the_plain_like(): void
    {
        foreach (glob(dirname(__DIR__, 3).'/src/Livewire/*/*.php') ?: [] as $file) {
            $this->assertDoesNotMatchRegularExpression("/here\\('\\w+', 'like', \"%/", (string) file_get_contents($file), $file);
        }
    }
}
