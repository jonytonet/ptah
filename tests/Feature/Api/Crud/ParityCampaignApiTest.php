<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Api\Crud;

use Illuminate\Auth\GenericUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Crud\CrudScreen;
use Ptah\Models\CrudConfig;
use Ptah\Services\Crud\Filters\DateFilterStrategy;
use Ptah\Services\Crud\Filters\NumericFilterStrategy;
use Ptah\Support\FilterRule;
use Ptah\Support\LikePattern;
use Ptah\Tests\TestCase;

class ParClient extends Model
{
    protected $table = 'par_clients';

    public $timestamps = false;

    protected $fillable = ['name'];
}

class ParSale extends Model
{
    protected $table = 'par_sales';

    protected $fillable = ['code', 'client_id', 'status', 'discount', 'priority', 'ordered_at', 'delivered_at', 'notes'];

    protected $casts = ['discount' => 'decimal:2', 'ordered_at' => 'date', 'delivered_at' => 'datetime', 'priority' => 'integer'];

    public function client(): BelongsTo
    {
        return $this->belongsTo(ParClient::class, 'client_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(ParLine::class, 'sale_id');
    }
}

class ParLine extends Model
{
    protected $table = 'par_lines';

    public $timestamps = false;

    protected $fillable = ['sale_id', 'qty'];
}

/**
 * 1.67.6 — what the PHP × Rust parity campaign found in the headless API:
 * each case is a contract the Rust port already kept and the PHP side broke.
 */
class ParityCampaignApiTest extends TestCase
{
    private const BASE = '/ptah/api/crud/par-sales';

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

        Schema::create('par_clients', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
        });
        Schema::create('par_sales', function (Blueprint $table): void {
            $table->id();
            $table->string('code');
            $table->unsignedBigInteger('client_id')->nullable();
            $table->string('status')->default('open');
            $table->decimal('discount', 10, 2)->nullable();
            $table->integer('priority')->default(1);
            $table->date('ordered_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('par_lines', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('sale_id');
            $table->integer('qty');
        });

        CrudScreen::register('par-sales', ParSale::class)->configRoute('');
        CrudConfig::updateOrCreate(['model' => ParSale::class, 'route' => ''], ['config' => [
            'crud' => ParSale::class,
            'cols' => [
                ['colsNomeFisico' => 'id', 'colsNomeLogico' => 'ID', 'colsTipo' => 'number', 'colsGravar' => false],
                ['colsNomeFisico' => 'code', 'colsNomeLogico' => 'Código', 'colsTipo' => 'text', 'colsIsFilterable' => true, 'colsGravar' => true],
                ['colsNomeFisico' => 'client_id', 'colsNomeLogico' => 'Cliente', 'colsTipo' => 'number', 'colsRelacao' => 'client', 'colsRelacaoExibe' => 'name', 'colsGravar' => true],
                ['colsNomeFisico' => 'client_zone', 'colsNomeLogico' => 'Região', 'colsTipo' => 'text', 'colsRelacaoNested' => 'client.name'],
                ['colsNomeFisico' => 'status', 'colsNomeLogico' => 'Situação', 'colsTipo' => 'select', 'colsSelect' => ['Aberto' => 'open', 'Pago' => 'paid'], 'colsIsFilterable' => true, 'colsGravar' => true],
                ['colsNomeFisico' => 'discount', 'colsNomeLogico' => 'Desconto', 'colsTipo' => 'number', 'colsIsFilterable' => true, 'colsGravar' => true],
                ['colsNomeFisico' => 'priority', 'colsNomeLogico' => 'Prioridade', 'colsTipo' => 'number', 'colsIsFilterable' => true, 'colsGravar' => true],
                ['colsNomeFisico' => 'ordered_at', 'colsNomeLogico' => 'Data', 'colsTipo' => 'date', 'colsIsFilterable' => true, 'colsGravar' => true],
                ['colsNomeFisico' => 'delivered_at', 'colsNomeLogico' => 'Entregue', 'colsTipo' => 'datetime', 'colsIsFilterable' => true, 'colsGravar' => true],
                ['colsNomeFisico' => 'notes', 'colsNomeLogico' => 'Notas', 'colsTipo' => 'textarea', 'colsIsFilterable' => true, 'colsGravar' => true],
            ],
            'customFilters' => [
                ['field' => 'priority_min', 'label' => 'Prioridade mínima', 'type' => 'number', 'operator' => '>='],
                ['field' => 'legacy', 'label' => 'Legado', 'colsFilterType' => 'date'],
                ['field' => 'lines_qty', 'label' => 'Itens (soma)', 'type' => 'number', 'whereHas' => 'lines', 'colRelation' => 'qty', 'operator' => '>=', 'aggregate' => 'sum'],
                ['field' => 'client_from', 'label' => 'Cliente a partir de', 'type' => 'number', 'whereHas' => 'client', 'colRelation' => 'id', 'operator' => '>='],
            ],
            'kanbanConfig' => ['field' => 'status', 'with' => ['client'], 'title' => 'client.name'],
            'permissions' => [],
        ]]);

        $agro = ParClient::create(['name' => 'Agro Vida'])->id;
        $pet = ParClient::create(['name' => 'Pet Feliz'])->id;
        ParSale::create(['code' => 'V1', 'client_id' => $agro, 'status' => 'open', 'discount' => 4.5, 'priority' => 2, 'ordered_at' => '2026-11-01', 'delivered_at' => '2026-11-02 10:00:00', 'notes' => 'Desconto de 100% no frete']);
        ParSale::create(['code' => 'V2', 'client_id' => $pet, 'status' => 'open', 'discount' => 1.5, 'priority' => 2, 'ordered_at' => '2026-11-05', 'notes' => 'lote a_b']);
        ParSale::create(['code' => 'V3', 'client_id' => $agro, 'status' => 'paid', 'discount' => null, 'priority' => 5, 'ordered_at' => '2026-11-09', 'notes' => 'termina em 100']);
        foreach ([[1, 3], [1, 4], [2, 2], [3, 6]] as [$sale, $qty]) {
            ParLine::create(['sale_id' => $sale, 'qty' => $qty]);
        }
        ParSale::create(['code' => 'V4', 'client_id' => $pet, 'status' => 'open', 'discount' => 9.0, 'priority' => 2, 'ordered_at' => '2026-11-12', 'notes' => 'axb']);
    }

    /** @return list<string> */
    private function codes(string $query): array
    {
        return array_map(fn ($row) => $row['cells']['code']['value'], $this->getJson(self::BASE.'?per_page=50&'.$query)->assertOk()->json('data'));
    }

    #[Test]
    public function a_date_cell_carries_its_value(): void
    {
        $cells = $this->getJson(self::BASE.'?sort=id&direction=asc')->assertOk()->json('data.0.cells');

        // A Carbon is not scalar: the value of every date cell went out null.
        $this->assertSame('2026-11-01', $cells['ordered_at']['value']);
        $this->assertSame('2026-11-02T10:00:00', $cells['delivered_at']['value']);
    }

    #[Test]
    public function a_custom_filter_reads_type_as_well_as_the_legacy_alias(): void
    {
        $filters = collect($this->getJson(self::BASE.'/filters/meta')->assertOk()->json('filters'))->where('custom', true)->keyBy('field');

        $this->assertSame(['number', 'number'], [$filters['priority_min']['type'], $filters['priority_min']['kind']]);
        $this->assertSame(['date', 'date'], [$filters['legacy']['type'], $filters['legacy']['kind']]);
        $this->assertSame('number', FilterRule::typeOf(['type' => 'number', 'colsFilterType' => 'text']));
        $this->assertSame('text', FilterRule::typeOf([]));
    }

    #[Test]
    public function typed_text_is_matched_literally(): void
    {
        // `%` and `_` were wildcards: "100%" listed every row, "a_b" matched "axb".
        $this->assertSame(['V1'], $this->codes('search='.urlencode('100%')));
        $this->assertSame(['V2'], $this->codes('search=a_b'));
        $this->assertSame([], $this->codes('filters[notes]='.urlencode('100%').'&operators[notes]=LIKE_END'));
        $this->assertSame(['V3'], $this->codes('filters[notes]=100&operators[notes]=LIKE_END&sort=id&direction=asc'));
        $this->assertSame('a!_b!%c!!', LikePattern::literal('A_B%C!'));
    }

    #[Test]
    public function a_number_filter_reads_the_brazilian_decimal_and_drops_nothing_into_the_sql(): void
    {
        $this->assertSame(['V1'], $this->codes('filters[discount]='.urlencode('4,5')));
        $this->assertSame(['V4'], $this->codes('filters[discount]='.urlencode('4,5').'&operators[discount]=>'));
        // Not a number: no row (PostgreSQL answered 500 with the raw text).
        $this->assertSame([], $this->codes('filters[discount]=abc&operators[discount]=>'));
        // A keyed pair was "Undefined array key 0".
        $this->assertSame(['V3'], $this->codes('filters[priority][from]=3&filters[priority][to]=9&operators[priority]=BETWEEN'));
        $this->assertSame(4.5, NumericFilterStrategy::number('4,5'));
        $this->assertSame(1234.56, NumericFilterStrategy::number('1.234,56'));
        $this->assertNull(NumericFilterStrategy::number('abc'));
    }

    #[Test]
    public function a_date_filter_takes_iso_or_brazilian_days_and_nothing_else(): void
    {
        $this->assertSame(['V3', 'V4'], $this->codes('date_ranges[ordered_at_start]='.urlencode('09/11/2026').'&sort=id&direction=asc'));
        $this->assertSame([], $this->codes('date_ranges[ordered_at_start]=abc'));
        // A LIKE from the text panel of a datetime column is `=` on the day.
        $this->assertSame(['V1'], $this->codes('filters[delivered_at]=2026-11-02&operators[delivered_at]=LIKE'));
        $this->assertSame('2026-11-09', DateFilterStrategy::day('09/11/2026'));
        $this->assertSame('2026-11-09', DateFilterStrategy::day('2026-11-09 10:00:00'));
        $this->assertNull(DateFilterStrategy::day('31/02/2026'));
    }

    #[Test]
    public function a_where_has_custom_filter_runs_inside_the_relation_whatever_its_type(): void
    {
        // `"type": "number"` sent it to the numeric strategy, on the sales' own `id`.
        $pet = (int) ParClient::where('name', 'Pet Feliz')->value('id');
        $this->assertSame(['V2', 'V4'], $this->codes('filters[client_from]='.$pet.'&sort=id&direction=asc'));
    }

    #[Test]
    public function an_aggregate_custom_filter_adds_up_the_rows_of_each_parent(): void
    {
        // Grouped by the line's own key, "sum >= 5" compared each line alone:
        // V1 (3 + 4) never matched.
        $this->assertSame(['V1', 'V3'], $this->codes('filters[lines_qty]=5&sort=id&direction=asc'));
        $this->assertSame(['V1'], $this->codes('filters[lines_qty]=7'));
    }

    #[Test]
    public function ties_are_broken_by_the_key(): void
    {
        // Same status, same priority: by id, ascending, in both directions.
        $this->assertSame(['V1', 'V2', 'V4', 'V3'], $this->codes('sort=status&direction=asc'));
        $this->assertSame(['V3', 'V1', 'V2', 'V4'], $this->codes('sort=status&direction=desc'));
    }

    #[Test]
    public function a_nested_relation_column_is_not_offered_for_sorting(): void
    {
        $columns = collect($this->getJson(self::BASE.'/schema')->assertOk()->json('columns'))->keyBy('field');
        $this->assertNull($columns['client_zone']['sortBy']);

        // Asking for it falls back to the default order instead of ORDER BY a missing column.
        $this->getJson(self::BASE.'?sort=client_zone')->assertOk()->assertJsonPath('meta.sort', 'id');
    }

    #[Test]
    public function the_form_takes_a_brazilian_decimal_and_refuses_what_is_not_a_number_or_a_date(): void
    {
        $id = $this->postJson(self::BASE, ['data' => ['code' => 'V5', 'discount' => '1.234,50', 'priority' => 3, 'ordered_at' => '2026-11-20']])
            ->assertCreated()->json('id');
        // "2,50" was saved as text and the decimal cast threw on every read.
        $this->assertSame('1234.50', ParSale::find($id)->discount);
        $this->getJson(self::BASE)->assertOk();

        $errors = $this->postJson(self::BASE, ['data' => ['code' => 'V6', 'discount' => 'abc', 'ordered_at' => 'ontem']])
            ->assertStatus(422)->json('errors');
        $this->assertSame(trans('ptah::ui.validation_numeric', ['label' => 'Desconto']), $errors['discount']);
        $this->assertSame(trans('ptah::ui.validation_date_invalid', ['label' => 'Data']), $errors['ordered_at']);
    }

    #[Test]
    public function empty_maps_go_out_as_objects(): void
    {
        $this->assertSame('{}', json_encode($this->getJson(self::BASE.'/create')->assertOk()->getData()->labels));
        $this->assertStringContainsString('"errors":{}', $this->postJson(self::BASE, ['data' => ['code' => 'V7']])->assertCreated()->getContent());
    }

    #[Test]
    public function a_board_card_title_reads_through_a_relation_in_with(): void
    {
        $titles = collect($this->getJson(self::BASE.'/kanban')->assertOk()->json('columns'))->pluck('cards')->flatten(1)->pluck('title')->unique()->sort()->values()->all();

        $this->assertSame(['Agro Vida', 'Pet Feliz'], $titles);
    }
}
