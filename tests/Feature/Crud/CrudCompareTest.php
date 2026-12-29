<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Crud;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Crud\CrudScreen;
use Ptah\Livewire\BaseCrud\BaseCrud;
use Ptah\Livewire\BaseCrud\CrudConfig as ConfigEditor;
use Ptah\Models\CrudConfig;
use Ptah\Tests\TestCase;

class CompareStub extends Model
{
    protected $table = 'items';

    protected $guarded = [];

    protected $hidden = ['notes'];
}

/** 1.73.0: `compare`, the selected records side by side. */
class CrudCompareTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);
        $app['config']->set('ptah.crud_api.enabled', true);
        $app['config']->set('ptah.crud_api.middleware', ['web']);
    }

    /** @param  array<string, mixed>  $config */
    private function screen(array $config = ['compare' => ['enabled' => true]], int $rows = 3): void
    {
        Schema::table('items', static fn (Blueprint $table) => $table->string('notes')->nullable());
        CrudConfig::create(['model' => CompareStub::class, 'route' => '', 'config' => $config + [
            'crud' => CompareStub::class,
            'cols' => [
                ['colsNomeFisico' => 'id', 'colsNomeLogico' => 'ID', 'colsTipo' => 'number', 'colsGravar' => false],
                ['colsNomeFisico' => 'name', 'colsNomeLogico' => 'Name', 'colsTipo' => 'text', 'colsGravar' => true],
                ['colsNomeFisico' => 'status', 'colsNomeLogico' => 'Status', 'colsTipo' => 'text', 'colsIsFilterable' => true],
                ['colsNomeFisico' => 'notes', 'colsNomeLogico' => 'Notes', 'colsTipo' => 'text'],
                ['colsNomeFisico' => 'secret', 'colsNomeLogico' => 'Secret', 'colsTipo' => 'password'],
                ['colsNomeFisico' => 'id', 'colsNomeLogico' => 'Open', 'colsTipo' => 'action', 'actionType' => 'link', 'actionValue' => '/x'],
            ],
        ]]);
        for ($i = 1; $i <= $rows; $i++) {
            CompareStub::create(['name' => "<b>Item {$i}</b>", 'status' => $i === 3 ? 'late' : 'open', 'notes' => 'not for them']);
        }
        CrudScreen::register('compare-items', CompareStub::class);
    }

    #[Test]
    public function the_selected_records_open_side_by_side(): void
    {
        $this->screen();

        $screen = Livewire::test(BaseCrud::class, ['model' => CompareStub::class])
            ->set('selectedRows', ['3'])
            ->assertSeeHtml('wire:click="openCompare"')
            ->assertSee('Select 2 to 10 records of the list to compare.')
            ->call('openCompare')
            ->assertSet('showCompareModal', false)
            ->assertDispatched('ptah-toast')
            ->set('selectedRows', ['3', '1'])
            ->call('openCompare')
            ->assertSet('showCompareModal', true)
            ->assertSeeInOrder(['Compare records', '#3', '#1'])
            ->assertSeeHtml('<td>&lt;b&gt;Item 3&lt;/b&gt;</td>')
            ->assertDontSee('not for them');

        $this->assertSame(
            [['id', false], ['name', false], ['status', false]],
            array_map(static fn (array $f): array => [$f['field'], $f['same']], $screen->instance()->comparison(['3', '1'])['fields'])
        );
        $this->assertTrue($screen->instance()->comparison(['1', '2'])['fields'][2]['same']);
    }

    #[Test]
    public function a_column_taken_off_the_listing_is_compared_too(): void
    {
        $this->screen();

        $screen = Livewire::test(BaseCrud::class, ['model' => CompareStub::class])->set('formDataColumns', ['status' => false]);
        $this->assertSame(['id', 'name', 'status'], array_column($screen->instance()->comparison(['1', '3'])['fields'], 'field'));
        $this->assertSame(['status' => false], $screen->get('formDataColumns'));
    }

    #[Test]
    public function without_the_configuration_nothing_changes(): void
    {
        $this->screen([]);

        Livewire::test(BaseCrud::class, ['model' => CompareStub::class])
            ->set('selectedRows', ['1', '2'])
            ->assertDontSeeHtml('openCompare')
            ->call('openCompare')
            ->assertSet('showCompareModal', false);
        $this->assertArrayNotHasKey('compare', $this->getJson('/ptah/api/crud/compare-items/schema')->json('features'));
        $this->postJson('/ptah/api/crud/compare-items/compare', ['ids' => [1, 2]])->assertForbidden();

        config(['ptah.crud.compare' => true]);
        $this->postJson('/ptah/api/crud/compare-items/compare', ['ids' => [1, 2]])->assertOk();
    }

    #[Test]
    public function a_grouped_listing_has_no_records_to_compare(): void
    {
        $this->screen(['compare' => ['enabled' => true], 'groupBy' => 'status']);

        $this->postJson('/ptah/api/crud/compare-items/compare', ['ids' => [1, 2]])->assertForbidden();
    }

    #[Test]
    public function the_api_answers_only_records_of_the_listing(): void
    {
        $this->screen(rows: 11);
        $url = '/ptah/api/crud/compare-items/compare';

        $this->getJson('/ptah/api/crud/compare-items/schema')->assertJsonPath('features.compare', true)->assertJsonPath('selectable', true);
        $this->postJson($url, ['ids' => [2, '3', 2]])->assertOk()->assertExactJson([
            'records' => [['id' => 2], ['id' => 3]],
            'fields' => [
                ['field' => 'id', 'label' => 'ID', 'same' => false, 'cells' => ['2', '3']],
                ['field' => 'name', 'label' => 'Name', 'same' => false, 'cells' => ['&lt;b&gt;Item 2&lt;/b&gt;', '&lt;b&gt;Item 3&lt;/b&gt;']],
                ['field' => 'status', 'label' => 'Status', 'same' => false, 'cells' => ['open', 'late']],
            ],
        ]);
        foreach ([[], [1], [1, 1], [1, 999], [1, 'abc'], [1, '3.0'], range(1, 11), 'x', [[1], [2]]] as $ids) {
            $this->postJson($url, ['ids' => $ids])->assertStatus(422)->assertJsonPath('message', 'Select 2 to 10 records of the list to compare.');
        }
        // Outside the search on screen.
        $this->postJson($url, ['ids' => [1, 3], 'state' => ['search' => 'late']])->assertStatus(422);
    }

    #[Test]
    public function the_editor_turns_it_on(): void
    {
        config()->set('ptah.modules.permissions', false);
        config()->set('ptah.crud.config_editor', true);
        $this->screen([]);
        $stored = static fn () => CrudConfig::latest('id')->first()->config['compare'] ?? null;

        $editor = Livewire::test(ConfigEditor::class, ['model' => CompareStub::class])->call('openModal')->assertSet('featureCompare', false)->call('save');
        $this->assertNull($stored());
        $editor->call('openModal')->set('featureCompare', true)->call('save');
        $this->assertSame(['enabled' => true], $stored());
    }
}
