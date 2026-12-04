<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Crud;

use Illuminate\Auth\GenericUser;
use Illuminate\Database\Eloquent\Model;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Crud\CrudScreen;
use Ptah\Livewire\BaseCrud\BaseCrud;
use Ptah\Models\CrudConfig;
use Ptah\Tests\TestCase;

class ColsMenuItem extends Model
{
    protected $table = 'items';

    protected $fillable = ['name', 'status', 'amount', 'category_id', 'owner_id'];

    protected $hidden = ['owner_id'];
}

/**
 * The Livewire toolbar's columns menu (1.69.0) is the React/Vue one: show
 * all, hide all, reset layout, and reorder with ↑/↓ or a drag — kept in the
 * same preferences record the headless API reads, so switching stacks keeps
 * the user's choice.
 */
class LivewireColumnsMenuTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);
        $app['config']->set('ptah.crud_api.enabled', true);
        $app['config']->set('ptah.crud_api.middleware', ['web']);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(new GenericUser(['id' => 9]));

        CrudScreen::register('cols-items', ColsMenuItem::class)->configRoute('');
        CrudConfig::create(['model' => ColsMenuItem::class, 'route' => '', 'config' => [
            'crud' => ColsMenuItem::class,
            'cols' => [
                ['colsNomeFisico' => 'id', 'colsNomeLogico' => 'ID', 'colsTipo' => 'number'],
                ['colsNomeFisico' => 'name', 'colsNomeLogico' => 'Nome', 'colsTipo' => 'text', 'colsGravar' => true],
                ['colsNomeFisico' => 'status', 'colsNomeLogico' => 'Situação', 'colsTipo' => 'text', 'colsGravar' => true],
                ['colsNomeFisico' => 'amount', 'colsNomeLogico' => 'Valor', 'colsTipo' => 'number', 'colsGravar' => true],
                ['colsNomeFisico' => 'owner_id', 'colsNomeLogico' => 'Dono', 'colsTipo' => 'number'],
            ],
            'permissions' => [],
        ]]);

        ColsMenuItem::create(['name' => 'Alfa', 'status' => 'active', 'amount' => 1]);
    }

    private function crud(): Testable
    {
        return Livewire::test(BaseCrud::class, ['model' => ColsMenuItem::class]);
    }

    /** @return list<string> */
    private function apiOrder(): array
    {
        return array_column($this->getJson('/ptah/api/crud/cols-items/columns')->assertOk()->json('data'), 'field');
    }

    #[Test]
    public function the_menu_has_the_react_actions_and_one_row_per_column_in_order(): void
    {
        $html = $this->crud()->html();

        $this->assertMatchesRegularExpression('/data-col-reset[^>]*window\.confirm\([^>]*\$wire\.resetColumnLayout\(\)/s', $html);
        $this->assertStringContainsString(e(__('ptah::ui.col_reset_layout')), $html);
        $this->assertStringContainsString(e(__('ptah::ui.col_reset_confirm')), $html);
        $this->assertStringContainsString(e(__('ptah::ui.col_show_all')), $html);
        $this->assertStringContainsString(e(__('ptah::ui.col_hide_all')), $html);

        // id is not offered, the $hidden attribute neither — as the API's list.
        preg_match_all('/data-col-item="([^"]+)"/', $html, $m);
        $this->assertSame(['name', 'status', 'amount'], $m[1]);

        // ↑ disabled on the first, ↓ on the last, with their labels.
        $up = e(__('ptah::ui.col_move_up', ['label' => 'Nome']));
        $down = e(__('ptah::ui.col_move_down', ['label' => 'Valor']));
        $this->assertMatchesRegularExpression('/data-col-move="up"[^>]*disabled[^>]*aria-label="'.preg_quote($up, '/').'"/s', $html);
        $this->assertMatchesRegularExpression('/data-col-move="down"[^>]*disabled[^>]*aria-label="'.preg_quote($down, '/').'"/s', $html);
        $this->assertSame(2, preg_match_all('/data-col-move="[a-z]+"\s[^>]*disabled/s', $html));
    }

    #[Test]
    public function moving_up_and_down_saves_the_order_the_api_reads(): void
    {
        $crud = $this->crud()->call('moveColumn', 'amount', 0);
        $this->assertSame(['amount', 'name', 'status'], array_column($crud->instance()->columnMenu(), 'field'));
        // id keeps its slot (the first): the menu does not list it.
        $this->assertSame(['id', 'amount', 'name', 'status'], $crud->get('columnOrder'));
        $this->assertSame(['amount', 'name', 'status'], $this->apiOrder());

        $crud->call('moveColumn', 'amount', 1);
        $this->assertSame(['name', 'amount', 'status'], $this->apiOrder());

        // The table follows: amount between name and status.
        $fields = array_column($crud->instance()->getVisibleColumns(), 'colsNomeFisico');
        $this->assertSame(['id', 'name', 'amount', 'status'], $fields);
    }

    #[Test]
    public function a_hidden_column_keeps_its_place_when_another_moves(): void
    {
        $crud = $this->crud();
        $crud->set('formDataColumns.status', false)->call('updateColumns');
        $crud->call('moveColumn', 'amount', 0);

        $this->assertSame(['amount', 'name', 'status'], $this->apiOrder());
        $this->assertFalse($this->getJson('/ptah/api/crud/cols-items/preferences')->json('columns.status'));
    }

    #[Test]
    public function the_header_drag_keeps_the_hidden_column_and_id_in_their_place(): void
    {
        // The header only has the visible columns: before 1.69.0 the hidden
        // `status` (and `id` when off screen) fell to the end of the saved order.
        $crud = $this->crud();
        $crud->set('formDataColumns.status', false)->call('updateColumns');
        $crud->call('reorderVisibleColumns', ['amount', 'name']);

        // Config order: id, name, status, amount — `status` stays third.
        $this->assertSame(['id', 'amount', 'status', 'name'], $crud->get('columnOrder'));

        $crud->call('reorderVisibleColumns', ['name', 'nope', 7, 'amount']);
        $this->assertSame(['id', 'name', 'status', 'amount'], $crud->get('columnOrder'));

        $crud->call('reorderVisibleColumns', []);
        $this->assertSame(['id', 'name', 'status', 'amount'], $crud->get('columnOrder'));
    }

    #[Test]
    public function a_move_out_of_range_or_of_an_unknown_column_changes_nothing(): void
    {
        $crud = $this->crud()
            ->call('moveColumn', 'name', -1)
            ->call('moveColumn', 'amount', 3)
            ->call('moveColumn', 'owner_id', 0)
            ->call('moveColumn', 'id', 2)
            ->call('moveColumn', 'nope', 0);

        $this->assertSame([], $crud->get('columnOrder'));
        $this->assertSame(['name', 'status', 'amount'], $this->apiOrder());
    }

    #[Test]
    public function show_all_and_hide_all_are_what_the_api_reads(): void
    {
        $crud = $this->crud()->call('hideAllColumns');
        $this->assertNotContains(true, $this->getJson('/ptah/api/crud/cols-items/preferences')->json('columns'));
        $this->assertSame(4, $crud->get('hiddenColumnsCount'));
        $this->assertStringContainsString(e(__('ptah::ui.btn_columns').' ('.__('ptah::ui.col_hidden_count', ['count' => 4]).')'), $crud->html());

        $crud->call('showAllColumns');
        $this->assertNotContains(false, $this->getJson('/ptah/api/crud/cols-items/preferences')->json('columns'));
    }

    #[Test]
    public function reset_forgets_the_order_the_widths_and_the_hidden_columns(): void
    {
        $crud = $this->crud()
            ->call('moveColumn', 'amount', 0)
            ->call('saveColumnWidth', 'name', 200)
            ->set('formDataColumns.status', false)->call('updateColumns')
            ->call('resetColumnLayout');

        $this->assertSame([], $crud->get('columnOrder'));
        $this->assertSame([], $crud->get('columnWidths'));
        $this->assertSame(0, $crud->get('hiddenColumnsCount'));

        $prefs = $this->getJson('/ptah/api/crud/cols-items/preferences')->json();
        $this->assertSame([], $prefs['column_order']);
        $this->assertSame([], $prefs['column_widths']);
        $this->assertNotContains(false, $prefs['columns']);
    }

    #[Test]
    public function what_the_react_screen_saved_is_the_livewire_menu(): void
    {
        // The React menu's ↑/↓: the whole order, then a hidden column.
        $this->putJson('/ptah/api/crud/cols-items/preferences', [
            'column_order' => ['id', 'status', 'amount', 'name'],
            'columns' => ['amount' => false],
        ])->assertOk();

        $crud = $this->crud();
        $this->assertSame([
            ['field' => 'status', 'label' => 'Situação', 'visible' => true],
            ['field' => 'amount', 'label' => 'Valor', 'visible' => false],
            ['field' => 'name', 'label' => 'Nome', 'visible' => true],
        ], $crud->instance()->columnMenu());

        preg_match_all('/data-col-item="([^"]+)"/', $crud->html(), $m);
        $this->assertSame(['status', 'amount', 'name'], $m[1]);

        // The React "Reset layout" is seen by the Livewire screen too.
        $this->postJson('/ptah/api/crud/cols-items/columns/reset')->assertOk();
        $this->crud()->assertSet('columnOrder', [])->assertSet('hiddenColumnsCount', 0);
    }

    #[Test]
    public function the_menu_list_is_not_callable_from_the_browser(): void
    {
        $this->expectException(\Throwable::class);
        $this->crud()->call('columnMenu');
    }
}
