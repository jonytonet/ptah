<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Crud;

use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Livewire\BaseCrud\CrudConfig as CrudConfigComponent;
use Ptah\Models\CrudConfig;
use Ptah\Services\Permission\PermissionService;
use Ptah\Tests\TestCase;

/**
 * `urlFiltersTitle` (1.71.0): the config editor reads it, writes it trimmed,
 * and drops it (null) when left blank.
 */
class UrlFiltersTitleEditorTest extends TestCase
{
    #[Test]
    public function the_editor_round_trips_the_title(): void
    {
        config(['ptah.modules.permissions' => true]);
        $this->app->instance(PermissionService::class, new class extends PermissionService
        {
            public function isMaster(mixed $user = null): bool
            {
                return true;
            }
        });
        CrudConfig::create(['model' => 'Bill', 'route' => '', 'config' => [
            'cols' => [['colsNomeFisico' => 'id', 'colsNomeLogico' => 'ID', 'colsTipo' => 'number']],
            'urlFiltersTitle' => 'Títulos em aberto',
        ]]);

        $editor = Livewire::test(CrudConfigComponent::class, ['model' => 'Bill'])->call('openModal');
        $this->assertSame('Títulos em aberto', $editor->get('urlFiltersTitle'));

        $editor->set('urlFiltersTitle', '  Contas a receber  ')->call('save');
        $this->assertSame('Contas a receber', CrudConfig::where('model', 'Bill')->latest('id')->first()->config['urlFiltersTitle']);

        $editor->set('urlFiltersTitle', '   ')->call('save');
        $this->assertNull(CrudConfig::where('model', 'Bill')->latest('id')->first()->config['urlFiltersTitle'] ?? null);
    }
}
