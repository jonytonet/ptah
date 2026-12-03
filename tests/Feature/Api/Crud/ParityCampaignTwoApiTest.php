<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Api\Crud;

use Illuminate\Auth\GenericUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Crud\CrudScreen;
use Ptah\Http\Controllers\ExportController;
use Ptah\Models\CrudConfig;
use Ptah\Support\CrudJoins;
use Ptah\Support\ExportCell;
use Ptah\Tests\TestCase;

class Par2Zone extends Model
{
    protected $table = 'par2_zones';

    public $timestamps = false;

    protected $fillable = ['name'];
}

class Par2Client extends Model
{
    protected $table = 'par2_clients';

    public $timestamps = false;

    protected $fillable = ['name', 'zone_id'];

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Par2Zone::class, 'zone_id');
    }
}

class Par2Sale extends Model
{
    protected $table = 'par2_sales';

    public $timestamps = false;

    protected $fillable = ['code', 'client_id', 'status', 'total', 'ordered_at'];

    protected $casts = ['ordered_at' => 'date'];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Par2Client::class, 'client_id');
    }
}

/**
 * 1.67.7 — the second round of the PHP × Rust parity campaign: JOINs, the
 * screen's config route and what the exported file holds.
 */
class ParityCampaignTwoApiTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);
        $app['config']->set('ptah.crud_api.enabled', true);
        $app['config']->set('ptah.crud_api.middleware', ['web']);
        $app['config']->set('cache.default', 'array');
    }

    private function cols(): array
    {
        return [
            ['colsNomeFisico' => 'id', 'colsNomeLogico' => 'ID', 'colsTipo' => 'number', 'colsGravar' => false],
            ['colsNomeFisico' => 'code', 'colsNomeLogico' => 'Código', 'colsTipo' => 'text', 'colsGravar' => true],
            ['colsNomeFisico' => 'client_id', 'colsNomeLogico' => 'Cliente', 'colsTipo' => 'number', 'colsRelacao' => 'client', 'colsRelacaoExibe' => 'name', 'colsGravar' => true],
            ['colsNomeFisico' => 'client_zone', 'colsNomeLogico' => 'Região', 'colsTipo' => 'text', 'colsRelacaoNested' => 'client.zone.name'],
            ['colsNomeFisico' => 'status', 'colsNomeLogico' => 'Situação', 'colsTipo' => 'select', 'colsSelect' => ['Aberto' => 'open', 'Pago' => 'paid'], 'colsGravar' => true],
            ['colsNomeFisico' => 'total', 'colsNomeLogico' => 'Valor', 'colsTipo' => 'number', 'colsGravar' => true],
            ['colsNomeFisico' => 'ordered_at', 'colsNomeLogico' => 'Data', 'colsTipo' => 'date', 'colsGravar' => true],
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(new GenericUser(['id' => 9]));

        Schema::create('par2_zones', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
        });
        Schema::create('par2_clients', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->unsignedBigInteger('zone_id')->nullable();
        });
        Schema::create('par2_sales', function (Blueprint $table): void {
            $table->id();
            $table->string('code');
            $table->unsignedBigInteger('client_id')->nullable();
            $table->string('status')->default('open');
            $table->integer('total')->default(0);
            $table->date('ordered_at')->nullable();
        });

        CrudScreen::register('par2-sales', Par2Sale::class);
        CrudScreen::register('par2-joined', Par2Sale::class)->configRoute('par2/joined');

        // The model's global config: the plain screen falls back to it.
        CrudConfig::updateOrCreate(['model' => Par2Sale::class, 'route' => ''], ['config' => [
            'crud' => Par2Sale::class,
            'displayName' => 'Vendas',
            'cols' => $this->cols(),
            'totalizadores' => ['enabled' => true, 'columns' => [['field' => 'total', 'aggregate' => 'sum']]],
            'exportConfig' => ['enabled' => true, 'formats' => ['excel', 'pdf']],
            'uiPreferences' => ['defaultSort' => 'code', 'defaultDirection' => 'desc'],
            'permissions' => [],
        ]]);

        // The route's own config: JOINs, a count of `id` and another title.
        CrudConfig::updateOrCreate(['model' => Par2Sale::class, 'route' => 'par2/joined'], ['config' => [
            'crud' => Par2Sale::class,
            'displayName' => 'Vendas com JOIN',
            'joins' => [
                ['type' => 'left', 'table' => 'par2_clients', 'first' => 'par2_sales.client_id', 'second' => 'par2_clients.id',
                    'select' => [['column' => 'par2_clients.name', 'alias' => 'client_name']]],
                ['type' => 'left', 'table' => 'par2_zones', 'first' => 'par2_clients.zone_id', 'second' => 'par2_zones.id',
                    'select' => [['column' => 'par2_zones.name', 'alias' => 'zone_name']]],
            ],
            'cols' => [
                ['colsNomeFisico' => 'id', 'colsNomeLogico' => 'ID', 'colsTipo' => 'number', 'colsGravar' => false],
                ['colsNomeFisico' => 'code', 'colsNomeLogico' => 'Código', 'colsTipo' => 'text', 'colsGravar' => true],
                ['colsNomeFisico' => 'client_name', 'colsNomeLogico' => 'Cliente', 'colsTipo' => 'text', 'colsSource' => 'par2_clients.name', 'colsGravar' => false],
                ['colsNomeFisico' => 'zone_name', 'colsNomeLogico' => 'Região', 'colsTipo' => 'text', 'colsSource' => 'par2_zones.name', 'colsGravar' => false],
                ['colsNomeFisico' => 'total', 'colsNomeLogico' => 'Valor', 'colsTipo' => 'number', 'colsGravar' => true],
            ],
            'totalizadores' => ['enabled' => true, 'columns' => [
                ['field' => 'total', 'aggregate' => 'sum'], ['field' => 'id', 'aggregate' => 'count'], ['field' => 'zone_name', 'aggregate' => 'count'],
            ]],
            'exportConfig' => ['enabled' => true, 'formats' => ['excel', 'pdf']],
            'uiPreferences' => ['defaultSort' => 'client_name', 'defaultDirection' => 'asc'],
            'permissions' => [],
        ]]);

        $sul = Par2Zone::create(['name' => 'Sul'])->id;
        $agro = Par2Client::create(['name' => 'Agro Vida', 'zone_id' => $sul])->id;
        $pet = Par2Client::create(['name' => 'Pet Feliz'])->id;
        Par2Sale::create(['code' => 'V1', 'client_id' => $pet, 'status' => 'open', 'total' => 100, 'ordered_at' => '2026-11-01']);
        Par2Sale::create(['code' => 'V2', 'client_id' => $agro, 'status' => 'paid', 'total' => 250, 'ordered_at' => '2026-11-05']);
        Par2Sale::create(['code' => 'V3', 'client_id' => $agro, 'status' => 'open', 'total' => 50, 'ordered_at' => '2026-11-09']);
    }

    /** @return list<list<mixed>> */
    private function exportedRows(string $screen, array $body = []): array
    {
        $url = $this->postJson('/ptah/api/crud/'.$screen.'/export', ['format' => 'excel'] + $body)->assertOk()->json('url');
        $response = $this->get($url)->assertOk();
        $sheet = IOFactory::load($response->baseResponse->getFile()->getPathname())->getActiveSheet();

        return $sheet->toArray(null, false, false);
    }

    #[Test]
    public function a_count_totalizer_works_with_a_join(): void
    {
        // `count(id)` with a JOIN was ambiguous: an SQL error on every database.
        $totals = $this->getJson('/ptah/api/crud/par2-joined')->assertOk()->json('totals');

        $this->assertSame([400, 3, 2], array_map(fn (array $t) => (int) $t['value'], $totals));
    }

    #[Test]
    public function a_screen_reads_its_route_config_and_falls_back_to_the_global_one(): void
    {
        $this->assertSame('Vendas com JOIN', $this->getJson('/ptah/api/crud/par2-joined/schema')->assertOk()->json('title'));
        $this->assertSame('Vendas', $this->getJson('/ptah/api/crud/par2-sales/schema')->assertOk()->json('title'));
        // The listing of the route sorts by the JOIN column.
        $codes = array_map(fn ($r) => $r['cells']['code']['value'], $this->getJson('/ptah/api/crud/par2-joined')->json('data'));
        $this->assertSame(['V2', 'V3', 'V1'], $codes);
    }

    #[Test]
    public function the_exported_sheet_shows_what_the_cells_show_in_the_listing_order(): void
    {
        $rows = $this->exportedRows('par2-sales');

        $this->assertSame(['ID', 'Código', 'Cliente', 'Região', 'Situação', 'Valor', 'Data'], $rows[0]);
        // Sorted by code desc (the listing), the relation's name, the nested
        // path, the select's label and a `date` without the time.
        $this->assertSame([3, 'V3', 'Agro Vida', 'Sul', 'Aberto', 50, '09/11/2026'], $rows[1]);
        $this->assertSame([1, 'V1', 'Pet Feliz', null, 'Aberto', 100, '01/11/2026'], $rows[3]);
    }

    #[Test]
    public function a_text_column_of_digits_stays_text_in_the_sheet(): void
    {
        Par2Sale::create(['code' => '0042', 'client_id' => null, 'status' => 'open', 'total' => 7, 'ordered_at' => '2026-11-10']);

        $rows = $this->exportedRows('par2-sales');
        $last = end($rows);

        // PhpSpreadsheet made it the number 42: a CPF or a zip code lost its zeros.
        $this->assertSame('0042', $last[1]);
        $this->assertSame(7, $last[5], 'a number column is still a number');
    }

    #[Test]
    public function the_exported_selection_follows_the_listing_order_with_a_join(): void
    {
        $rows = $this->exportedRows('par2-joined', ['ids' => [1, 2, 3]]);

        $this->assertSame(['V2', 'V3', 'V1'], array_column(array_slice($rows, 1), 1));
        $this->assertSame(['Agro Vida', 'Agro Vida', 'Pet Feliz'], array_column(array_slice($rows, 1), 2));
    }

    #[Test]
    public function the_pdf_totals_come_from_the_screen_route_with_the_column_labels(): void
    {
        $method = new \ReflectionMethod(ExportController::class, 'getTotalizers');
        $query = Par2Sale::query();
        CrudJoins::apply($query, new Par2Sale, CrudConfig::where('route', 'par2/joined')->first()->config['joins']);

        $totals = $method->invoke(app(ExportController::class), $query, Par2Sale::class, null, null, 'par2/joined');

        $this->assertSame(['Valor', 'ID', 'Região'], array_column($totals, 'label'));
        $this->assertSame([400, 3, 2], array_map('intval', array_column($totals, 'value')));
        $this->assertSame('3', ExportCell::total($totals[1]), 'a count is a whole number');
        // Os separadores seguem o idioma (1.68.0), como o Rust (number_dec_point / number_thousands).
        $this->assertSame('400.00', ExportCell::total($totals[0]));
        app()->setLocale('pt_BR');
        $this->assertSame('400,00', ExportCell::total($totals[0]));
        app()->setLocale('en');

        // The global config's totals for the plain screen.
        $global = $method->invoke(app(ExportController::class), Par2Sale::query(), Par2Sale::class, null, null, 'par2-sales');
        $this->assertSame(['Valor'], array_column($global, 'label'));
    }

    #[Test]
    public function a_column_the_saved_preferences_never_saw_is_still_in_the_column_menu(): void
    {
        // The two screens share the model's preferences (`crud.{Model}`).
        $this->putJson('/ptah/api/crud/par2-sales/preferences', ['columns' => ['code' => false]])->assertOk();

        $fields = array_column($this->getJson('/ptah/api/crud/par2-joined/columns')->assertOk()->json('data'), 'visible', 'field');

        // The saved map replaced the config's: client_name/zone_name were gone.
        $this->assertSame(['code' => false, 'client_name' => true, 'zone_name' => true, 'total' => true], $fields);
        $this->putJson('/ptah/api/crud/par2-joined/preferences', ['columns' => ['zone_name' => false]])->assertOk();
        $this->assertFalse($this->getJson('/ptah/api/crud/par2-joined/schema')->json('preferences.columns.zone_name'));
    }

    #[Test]
    public function an_export_column_carries_the_relation_path_and_the_select_options(): void
    {
        [$id, $code, $client, $zone, $status] = $this->cols();

        $this->assertSame([], ExportCell::describe($code));
        $this->assertSame(['path' => 'client.name'], ExportCell::describe($client));
        $this->assertSame(['path' => 'client.zone.name'], ExportCell::describe($zone));
        $this->assertSame(['options' => ['open' => 'Aberto', 'paid' => 'Pago']], ExportCell::describe($status));
        $this->assertSame(['client', 'client.zone'], ExportCell::relations([['path' => 'client.name'], ['path' => 'client.zone.name'], ['field' => 'x']]));
        $this->assertSame('d/m/Y', ExportCell::dateFormat(['type' => 'date']));
        $this->assertSame('d/m/Y H:i:s', ExportCell::dateFormat(['type' => 'datetime']));
    }
}
