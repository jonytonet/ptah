<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Crud;

use Illuminate\Database\Eloquent\Model;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Livewire\BaseCrud\BaseCrud;
use Ptah\Models\CrudConfig;
use Ptah\Tests\TestCase;

class NewOpsStub extends Model
{
    protected $table = 'items';

    protected $fillable = ['name', 'status', 'amount', 'created_at'];
}

/**
 * The operators the filter panel gained in 1.64.1: text "does not start / end
 * with", select "is not" (one value and several), number "between", and a
 * date that is empty / has a value.
 */
class CrudFilterNewOperatorsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        CrudConfig::create(['model' => NewOpsStub::class, 'route' => '', 'config' => [
            'crud' => NewOpsStub::class,
            'cols' => [
                ['colsNomeFisico' => 'id', 'colsNomeLogico' => 'ID', 'colsTipo' => 'number', 'colsGravar' => false],
                ['colsNomeFisico' => 'name', 'colsNomeLogico' => 'Nome', 'colsTipo' => 'text', 'colsIsFilterable' => 'S'],
                ['colsNomeFisico' => 'status', 'colsNomeLogico' => 'Situação', 'colsTipo' => 'select', 'colsIsFilterable' => 'S',
                    'colsSelect' => ['Ativo' => 'active', 'Arquivado' => 'archived', 'Pendente' => 'pending']],
                ['colsNomeFisico' => 'amount', 'colsNomeLogico' => 'Valor', 'colsTipo' => 'number', 'colsIsFilterable' => 'S'],
                ['colsNomeFisico' => 'created_at', 'colsNomeLogico' => 'Criado', 'colsTipo' => 'date', 'colsIsFilterable' => 'S'],
            ],
            'permissions' => [],
        ]]);

        NewOpsStub::create(['name' => 'Ração Premium', 'status' => 'active', 'amount' => 50, 'created_at' => '2026-01-10 10:00:00']);
        NewOpsStub::create(['name' => 'Coleira Premium', 'status' => 'archived', 'amount' => 150, 'created_at' => '2026-02-10 10:00:00']);
        NewOpsStub::create(['name' => 'Ração Filhote', 'status' => 'pending', 'amount' => 300, 'created_at' => '2026-03-10 10:00:00']);
    }

    private function crud()
    {
        return Livewire::test(BaseCrud::class, ['model' => NewOpsStub::class])->set('showFilters', true);
    }

    /** @return list<string> */
    private function names($c): array
    {
        return collect($c->instance()->rows()->items())->pluck('name')->sort()->values()->all();
    }

    #[Test]
    public function text_does_not_start_with_and_does_not_end_with(): void
    {
        $c = $this->crud()->set('filterOperators.name', 'NOT_LIKE_START')->set('filters.name', 'ração');
        $this->assertSame(['Coleira Premium'], $this->names($c));

        $c = $this->crud()->set('filterOperators.name', 'NOT_LIKE_END')->set('filters.name', 'premium');
        $this->assertSame(['Ração Filhote'], $this->names($c));

        $c->assertSeeHtml('<option value="NOT_LIKE_START">'.e(__('ptah::ui.filters_op_not_starts')).'</option>');
    }

    #[Test]
    public function a_select_is_not_one_value(): void
    {
        $c = $this->crud()->set('filterOperators.status', '!=')->set('filters.status', 'archived');

        $this->assertSame(['Ração Filhote', 'Ração Premium'], $this->names($c));
        $c->assertSeeHtml('data-ptah-select-op');
    }

    #[Test]
    public function a_number_between_two_values_either_side_optional(): void
    {
        $c = $this->crud()->set('filters.amount', '100')->set('filterOperators.amount', 'BETWEEN');
        // Switching to "between" keeps what was typed as "from".
        $this->assertSame(['100', ''], $c->get('filters')['amount']);
        $this->assertSame(['Coleira Premium', 'Ração Filhote'], $this->names($c));

        $c->set('filters.amount.1', '200');
        $this->assertSame(['Coleira Premium'], $this->names($c));
        $c->assertSee('100 – 200');

        $c->set('filters.amount.0', '');
        $this->assertSame(['Coleira Premium', 'Ração Premium'], $this->names($c));

        // Switching back keeps "from" as the value.
        $c->set('filters.amount.0', '50')->set('filterOperators.amount', '=');
        $this->assertSame('50', $c->get('filters')['amount']);
        $this->assertSame(['Ração Premium'], $this->names($c));
    }

    #[Test]
    public function in_the_dialog_each_filter_is_a_block_that_lights_up_and_clears_itself(): void
    {
        config(['ptah.crud.filter_panel' => 'modal']);

        $c = $this->crud();
        $c->assertSeeHtml('data-ptah-filter-block="name"')->assertDontSeeHtml('ptah-fp-block--on');

        // A "between" pair lights its block; its "clear" empties the whole field.
        $c->set('filters.amount', '100')->set('filterOperators.amount', 'BETWEEN')->set('filters.amount.1', '200');
        $this->assertTrue($c->instance()->filterFieldActive('amount'));
        $c->assertSeeHtml('ptah-fp-block--on')->assertSeeHtml('clearFilterField(');

        $c->call('clearFilterField', 'amount');
        $this->assertArrayNotHasKey('amount', $c->get('filters'));
        $this->assertArrayNotHasKey('amount', $c->get('filterOperators'));
        $this->assertCount(3, $this->names($c));

        // A date: its range or "is empty" lights it; clear empties both.
        $c->set('dateRanges.created_at_start', '2026-02-01');
        $this->assertTrue($c->instance()->filterFieldActive('created_at'));
        $c->call('clearFilterField', 'created_at');
        $this->assertFalse($c->instance()->filterFieldActive('created_at'));
        $this->assertCount(3, $this->names($c));
    }

    #[Test]
    public function the_accordion_has_the_same_blocks(): void
    {
        $this->crud()->set('filters.name', 'x')
            ->assertSeeHtml('data-ptah-filter-block="name"')
            ->assertSeeHtml('ptah-fp-block--on')
            ->assertSeeHtml('ptah-fp-block-clear');
    }

    #[Test]
    public function a_date_that_is_empty_or_has_a_value_replaces_its_range(): void
    {
        NewOpsStub::query()->where('name', 'Ração Filhote')->update(['created_at' => null]);

        $c = $this->crud()
            ->set('dateRanges.created_at_start', '2026-02-01')
            ->set('filterOperators.created_at', 'IS NULL');
        // The range (it would match "Coleira") does not apply with "empty".
        $this->assertSame(['Ração Filhote'], $this->names($c));
        $c->assertSeeHtml('data-ptah-date-fill');

        $c->set('filterOperators.created_at', 'IS NOT NULL');
        $this->assertSame(['Coleira Premium', 'Ração Premium'], $this->names($c));
    }
}
