<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Crud;

use Illuminate\Database\Eloquent\Model;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Livewire\BaseCrud\BaseCrud;
use Ptah\Models\CrudConfig;
use Ptah\Tests\TestCase;

class NotContainsStub extends Model
{
    protected $table = 'items';

    protected $fillable = ['name', 'status', 'amount'];
}

/** The "does not contain" operator of a text filter in the panel (1.64.1). */
class CrudFilterNotContainsTest extends TestCase
{
    #[Test]
    public function not_contains_keeps_only_the_rows_without_the_text_case_insensitive(): void
    {
        CrudConfig::create(['model' => NotContainsStub::class, 'route' => '', 'config' => [
            'crud' => NotContainsStub::class,
            'cols' => [
                ['colsNomeFisico' => 'id', 'colsNomeLogico' => 'ID', 'colsTipo' => 'number', 'colsGravar' => false],
                ['colsNomeFisico' => 'name', 'colsNomeLogico' => 'Nome', 'colsTipo' => 'text', 'colsGravar' => true, 'colsIsFilterable' => 'S'],
            ],
            'permissions' => [],
        ]]);
        NotContainsStub::create(['name' => 'Ração Premium', 'status' => 'active', 'amount' => 1]);
        NotContainsStub::create(['name' => 'Coleira', 'status' => 'active', 'amount' => 2]);
        NotContainsStub::create(['name' => 'RAÇÃO filhote', 'status' => 'active', 'amount' => 3]);

        $c = Livewire::test(BaseCrud::class, ['model' => NotContainsStub::class])
            ->set('showFilters', true)
            ->set('filterOperators.name', 'NOT LIKE')
            ->set('filters.name', 'premium');

        $names = collect($c->instance()->rows()->items())->pluck('name')->sort()->values()->all();
        $this->assertSame(['Coleira', 'RAÇÃO filhote'], $names);
        $c->assertSeeHtml('<option value="NOT LIKE">'.e(__('ptah::ui.filters_op_not_contains')).'</option>');
    }
}
