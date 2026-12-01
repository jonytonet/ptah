<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Crud;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Livewire\BaseCrud\BaseCrud;
use Ptah\Models\CrudConfig;
use Ptah\Support\TableColumns;
use Ptah\Tests\TestCase;

class AmbProduct extends Model
{
    protected $table = 'amb_products';

    protected $guarded = [];
}

class AmbStock extends Model
{
    protected $table = 'amb_stocks';

    protected $guarded = [];

    public function product(): BelongsTo
    {
        return $this->belongsTo(AmbProduct::class, 'product_id');
    }
}

/**
 * 1.65.2 (PetPlace, production, Estoque de Produtos): sorted by the Produto
 * column, the list joins `products`, and the search and the filters named the
 * screen's own columns bare: `LOWER(is_active) LIKE '%masti%'` was ambiguous
 * (MySQL 1052; SQLite says "ambiguous column name"). Both tables here share
 * name, is_active and the timestamps.
 */
class CrudAmbiguousColumnTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        TableColumns::flush();

        Schema::create('amb_products', fn (Blueprint $t) => [$t->id(), $t->string('name'), $t->boolean('is_active')->default(true), $t->timestamps()]);
        Schema::create('amb_stocks', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('product_id'), $t->string('name'), $t->string('location'),
            $t->boolean('is_active')->default(true), $t->timestamps()]);

        $mastite = AmbProduct::create(['name' => 'Mastite Gel']);
        $racao = AmbProduct::create(['name' => 'Racao', 'is_active' => false]);
        AmbStock::create(['product_id' => $mastite->id, 'name' => 'Lote A', 'location' => 'Prateleira mastiff', 'created_at' => '2026-11-10 10:00:00']);
        AmbStock::create(['product_id' => $racao->id, 'name' => 'Lote B', 'location' => 'Deposito', 'is_active' => false, 'created_at' => '2026-12-01 10:00:00']);

        CrudConfig::updateOrCreate(['model' => AmbStock::class, 'route' => ''], ['config' => [
            'crud' => AmbStock::class,
            'cols' => [
                ['colsNomeFisico' => 'product_id', 'colsNomeLogico' => 'Produto', 'colsTipo' => 'searchdropdown', 'colsIsFilterable' => 'S',
                    'colsRelacao' => 'product', 'colsRelacaoExibe' => 'name'],
                ['colsNomeFisico' => 'name', 'colsNomeLogico' => 'Lote', 'colsTipo' => 'text', 'colsIsFilterable' => 'S'],
                ['colsNomeFisico' => 'location', 'colsNomeLogico' => 'Local', 'colsTipo' => 'text', 'colsIsFilterable' => 'S'],
                // The old production config: a boolean as text, so the search reached it.
                ['colsNomeFisico' => 'is_active', 'colsNomeLogico' => 'Ativo', 'colsTipo' => 'text', 'colsIsFilterable' => 'S'],
                ['colsNomeFisico' => 'created_at', 'colsNomeLogico' => 'Criado', 'colsTipo' => 'date', 'colsIsFilterable' => 'S'],
            ],
            'permissions' => [],
        ]]);
    }

    /** Sorted by the relation: the query joins amb_products. */
    private function list()
    {
        return Livewire::test(BaseCrud::class, ['model' => AmbStock::class])->call('clearFilters')->set('sort', 'product_id');
    }

    private function lots($crud): array
    {
        $crud->assertNotDispatched('ptah-toast');
        $lots = collect($crud->viewData('rows')->items())->pluck('name')->all();
        sort($lots);

        return $lots;
    }

    #[Test]
    public function the_search_works_on_a_list_sorted_by_a_relation(): void
    {
        $this->assertSame(['Lote A'], $this->lots($this->list()->set('search', 'masti')));
        // A column both tables have, searched as the screen's own.
        $this->assertSame(['Lote B'], $this->lots($this->list()->set('search', 'Lote B')));
    }

    #[Test]
    public function the_column_filters_work_on_a_list_sorted_by_a_relation(): void
    {
        $this->assertSame(['Lote A'], $this->lots($this->list()->set('filters.name', 'Lote A')));
        $this->assertSame(['Lote B'], $this->lots($this->list()->set('filters.name', 'Lote A')->set('filterOperators.name', 'NOT LIKE')));
        $this->assertSame(['Lote B'], $this->lots($this->list()->set('filters.is_active', '0')->set('filterOperators.is_active', '=')));
        $this->assertSame(['Lote A', 'Lote B'], $this->lots($this->list()->set('filters.name', '')->set('filterOperators.name', 'IS NOT NULL')));
    }

    #[Test]
    public function the_date_filters_work_on_a_list_sorted_by_a_relation(): void
    {
        $this->assertSame(['Lote B'], $this->lots($this->list()->set('dateRanges.created_at_start', '2026-11-30')));
        $this->assertSame(['Lote A'], $this->lots($this->list()->set('dateRanges.created_at_end', '2026-11-30')));
    }

    #[Test]
    public function only_the_screens_own_columns_get_the_table(): void
    {
        $stock = new AmbStock;

        $this->assertSame('amb_stocks.is_active', TableColumns::qualify($stock, 'is_active'));
        $this->assertSame('amb_products.name', TableColumns::qualify($stock, 'amb_products.name'), 'Already qualified.');
        $this->assertSame('supplier_city', TableColumns::qualify($stock, 'supplier_city'), 'A column of a joined table stays bare.');
        $this->assertSame('1 OR 1', TableColumns::qualify($stock, '1 OR 1'), 'Not an identifier: left to the guards.');
    }
}
