<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Crud;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Crud\CrudScreen;
use Ptah\Livewire\BaseCrud\BaseCrud;
use Ptah\Livewire\BaseCrud\CrudConfig as ConfigEditor;
use Ptah\Models\CrudConfig;
use Ptah\Support\ListingCharts;
use Ptah\Tests\TestCase;

class ChartsStub extends Model
{
    protected $table = 'items';

    protected $guarded = [];

    protected $hidden = ['notes'];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'category_id');
    }
}

class LimitedCharts extends BaseCrud
{
    protected function applyHostScope(Builder $query): void
    {
        $query->orderBy('id')->limit(2);
    }
}

/** 1.75.0: `charts`, the charts over the listing. */
class CrudChartsTest extends TestCase
{
    private const STATUS = ['key' => 'status', 'type' => 'breakdown', 'label' => 'By status', 'group_by' => 'status', 'limit' => 2];

    private const MONTH = ['key' => 'month', 'type' => 'trend', 'label' => 'Amount', 'aggregate' => 'sum', 'field' => 'amount', 'format' => 'money', 'group' => 'month', 'days' => 90];

    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);
        $app['config']->set('ptah.crud_api.enabled', true);
        $app['config']->set('ptah.crud_api.middleware', ['web']);
    }

    /**
     * @param  list<array<string, mixed>>  $charts
     * @param  array<string, mixed>  $amount
     */
    private function screen(array $charts = [self::STATUS, self::MONTH], array $amount = []): void
    {
        Carbon::setTestNow('2026-03-15 12:00:00');
        CrudConfig::create(['model' => ChartsStub::class, 'route' => '', 'config' => [
            'crud' => ChartsStub::class,
            'cols' => [
                ['colsNomeFisico' => 'id', 'colsNomeLogico' => 'ID', 'colsTipo' => 'number', 'colsGravar' => false],
                ['colsNomeFisico' => 'name', 'colsNomeLogico' => 'Name', 'colsTipo' => 'text', 'colsGravar' => true],
                ['colsNomeFisico' => 'status', 'colsNomeLogico' => 'Status', 'colsTipo' => 'select', 'colsSelect' => ['Aberto' => 'open', 'Pago' => 'paid'], 'colsIsFilterable' => 'S'],
                ['colsNomeFisico' => 'amount', 'colsNomeLogico' => 'Amount', 'colsTipo' => 'number'] + $amount,
                ['colsNomeFisico' => 'is_active', 'colsNomeLogico' => 'Active', 'colsTipo' => 'boolean'],
            ],
            'charts' => $charts,
        ]]);
        $at = 1;
        foreach (['Ana' => ['open', 100, '2026-01-31 23:59:59'], 'Bia' => ['open', 50, '2026-02-01 00:00:00'], 'Caio' => ['paid', 30, '2026-03-01 08:00:00'], 'Davi' => ['late', 7, '2026-03-15 09:00:00'], 'Eva' => ['', 3, '2025-10-01 09:00:00']] as $name => [$status, $amount, $date]) {
            ChartsStub::create(['name' => $name, 'status' => $status, 'amount' => $amount, 'created_at' => $date, 'is_active' => $name !== 'Eva', 'category_id' => $at++ > 3 ? 1 : null]);
        }
        CrudScreen::register('chart-items', ChartsStub::class);
    }

    /** @return array<string, array<string, mixed>> */
    private function charts(string $query = ''): array
    {
        return array_column($this->getJson('/ptah/api/crud/chart-items/charts'.$query)->assertOk()->json('data'), null, 'key');
    }

    /** @return array<string, mixed> label => value */
    private static function bars(array $chart): array
    {
        return array_column($chart['points'] ?? $chart['items'], 'value', 'label');
    }

    /** @return list<string> */
    private function names(string $query = ''): array
    {
        $names = array_column(array_column(array_column($this->getJson('/ptah/api/crud/chart-items'.$query)->assertOk()->json('data'), 'cells'), 'name'), 'value');
        sort($names);

        return $names;
    }

    #[Test]
    public function they_count_the_records_of_the_listing(): void
    {
        $this->screen();
        $charts = $this->charts();

        $this->assertSame(['Aberto' => 2, trans('ptah::ui.dashboard_no_value') => 1, trans('ptah::ui.dashboard_others') => 2], self::bars($charts['status']));
        $this->assertSame(['=open', '=', null], array_column($charts['status']['items'], 'filter'));
        $this->assertSame('5', $charts['status']['display_total']);
        $this->assertEquals(['01/2026' => 100, '02/2026' => 50, '03/2026' => 37], self::bars($charts['month']));
        $this->assertSame(['=2026-01-01', '=2026-02-01', '=2026-03-01'], array_column($charts['month']['points'], 'filter'));
        $this->assertSame('R$ 187,00', $charts['month']['display_total']);
        $this->assertNull($charts['month']['selected']);

        $this->assertEquals(['01/2026' => 0, '02/2026' => 50, '03/2026' => 0], self::bars($this->charts('?search=Bia')['month']));
        $this->assertSame(['Aberto' => 2], self::bars($this->charts('?filters[status]=open')['status']));
    }

    #[Test]
    public function a_bar_filters_the_listing_and_the_other_charts(): void
    {
        $this->screen();
        $query = '?charts[status]==open';

        $this->assertSame(['Ana', 'Bia'], $this->names($query));
        $charts = $this->charts($query);
        $this->assertEquals(['01/2026' => 100, '02/2026' => 50, '03/2026' => 0], self::bars($charts['month']));
        // Its own bars stay, for another to be chosen.
        $this->assertCount(3, $charts['status']['items']);
        $this->assertSame(['value' => '=open', 'label' => 'Aberto'], $charts['status']['selected']);

        // The month goes from its first to its last second, and the two add up.
        $this->assertSame(['Ana'], $this->names('?charts[month]==2026-01-01'));
        $this->assertSame(['Bia'], $this->names('?charts[month]==2026-02-01&charts[status]==open'));
        $this->assertSame(['Eva'], $this->names('?charts[status]=='));
        $this->assertSame(['value' => '=2026-02-01', 'label' => '02/2026'], $this->charts('?charts[month]==2026-02-01')['month']['selected']);
    }

    #[Test]
    public function a_wrong_filter_is_no_filter(): void
    {
        $this->screen();

        foreach (['charts[month]==2026-02-31', 'charts[month]=null', 'charts[nope]==1', 'charts[status]=open', 'charts[status][]==open', 'charts=x'] as $query) {
            $this->assertCount(5, $this->names('?'.$query), $query);
        }
        $this->getJson('/ptah/api/crud/chart-items?charts[nope]==1&charts[status]==paid')->assertJsonPath('state.charts', ['status' => '=paid']);
    }

    #[Test]
    public function the_schema_the_state_and_the_preferences(): void
    {
        $this->screen();

        $this->getJson('/ptah/api/crud/chart-items/schema')
            ->assertJsonPath('charts', [['key' => 'status', 'type' => 'breakdown', 'style' => 'bar', 'label' => 'By status'], ['key' => 'month', 'type' => 'trend', 'style' => 'bar', 'label' => 'Amount']])
            ->assertJsonPath('preferences.charts_hidden', false);
        $this->putJson('/ptah/api/crud/chart-items/preferences', ['charts_hidden' => true])->assertJsonPath('charts_hidden', true);
        $this->getJson('/ptah/api/crud/chart-items/preferences')->assertJsonPath('charts_hidden', true);
    }

    #[Test]
    public function without_charts_the_answers_have_nothing_new(): void
    {
        $this->screen([]);

        $this->getJson('/ptah/api/crud/chart-items/schema')->assertJsonMissingPath('charts')->assertJsonMissingPath('preferences.charts_hidden');
        $this->getJson('/ptah/api/crud/chart-items?charts[status]==open')->assertJsonMissingPath('state.charts')->assertJsonPath('meta.total', 5);
        $this->getJson('/ptah/api/crud/chart-items/charts')->assertNotFound();
        Livewire::test(BaseCrud::class, ['model' => ChartsStub::class])->assertDontSeeHtml('ptah-charts');
    }

    #[Test]
    public function a_column_that_is_hidden_or_missing_has_no_chart(): void
    {
        $this->screen([
            ['group_by' => 'notes', 'key' => 'a'] + self::STATUS,
            ['group_by' => 'nothing', 'key' => 'b'] + self::STATUS,
            ['group_by' => 'parent.notes', 'key' => 'c'] + self::STATUS,
            ['group_by' => 'delete.id', 'key' => 'd'] + self::STATUS,
            ['date_field' => 'nothing', 'key' => 'e'] + self::MONTH,
            self::STATUS,
        ]);

        $this->assertSame(['status'], array_keys($this->charts()));

        $component = Livewire::test(BaseCrud::class, ['model' => ChartsStub::class]);
        $component->instance()->crudConfig['charts'] = [self::STATUS, self::MONTH, ['group_by' => 'parent.name', 'key' => 'parent'] + self::STATUS];
        $denied = new \ReflectionProperty(BaseCrud::class, 'deniedColumns');
        $keys = function (array $columns) use ($component, $denied): array {
            $denied->setValue($component->instance(), $columns);

            return array_column($component->instance()->listingCharts(), 'key');
        };
        $this->assertSame(['status', 'month', 'parent'], $keys([]));
        $this->assertSame(['month', 'parent'], $keys(['status']));
        $this->assertSame(['status', 'parent'], $keys(['amount']));
        $this->assertSame(['status', 'month'], $keys(['category_id']));
    }

    #[Test]
    public function a_relation_a_boolean_and_an_empty_group(): void
    {
        $this->screen([
            ['key' => 'parent', 'group_by' => 'parent.name'] + self::STATUS,
            ['key' => 'active', 'group_by' => 'is_active'] + self::STATUS,
            ['key' => 'owner', 'group_by' => 'owner_id'] + self::STATUS,
            ['key' => 'named', 'labels' => ['open' => 'Em aberto']] + self::STATUS,
        ]);
        $charts = $this->charts();
        $none = trans('ptah::ui.dashboard_no_value');

        $this->assertSame([$none => 3, 'Ana' => 2], self::bars($charts['parent']));
        $this->assertSame(['null', '=Ana'], array_column($charts['parent']['items'], 'filter'));
        $this->assertSame(['Davi', 'Eva'], $this->names('?charts[parent]==Ana'));
        $this->assertSame(['Ana', 'Bia', 'Caio'], $this->names('?charts[parent]=null'));
        $this->assertSame([trans('ptah::ui.bool_yes') => 4, trans('ptah::ui.bool_no') => 1], self::bars($charts['active']));
        $this->assertSame(['Eva'], $this->names('?charts[active]==0'));
        $this->assertCount(5, $this->names('?charts[owner]=null'));
        // A number column holds no "abc".
        $this->assertSame([], $this->names('?charts[owner]==abc'));
        $this->assertArrayHasKey('Em aberto', self::bars($charts['named']));
    }

    #[Test]
    public function a_group_of_dates_reads_as_a_date(): void
    {
        $this->screen([['key' => 'at', 'group_by' => 'created_at', 'limit' => 1] + self::STATUS]);

        $bar = $this->charts()['at']['items'][0];
        $this->assertSame(['01/10/2025 09:00', '=2025-10-01 09:00:00'], [$bar['label'], $bar['filter']]);
        $this->assertSame(['Eva'], $this->names('?charts[at]='.urlencode($bar['filter'])));
        $this->assertSame('01/10/2025 09:00', $this->charts('?charts[at]='.urlencode($bar['filter']))['at']['selected']['label']);

        $this->assertSame(['value' => '2026-02-01', 'label' => '01/02/2026'], ListingCharts::moment('2026-02-01'));
        $this->assertSame(['value' => '2026-02-01 10:00:00.5', 'label' => '01/02/2026 10:00'], ListingCharts::moment('2026-02-01T10:00:00.500000+00:00'));
        $this->assertNull(ListingCharts::moment('2026-02'));
    }

    #[Test]
    public function a_group_without_a_value_is_the_last_of_a_tie(): void
    {
        $this->screen([['key' => 'sum', 'aggregate' => 'sum', 'field' => 'owner_id', 'group_by' => 'category_id', 'limit' => 5] + self::STATUS]);
        ChartsStub::query()->where('name', 'Ana')->update(['category_id' => 2, 'owner_id' => 5]);
        ChartsStub::query()->where('name', 'Bia')->update(['category_id' => 1]);

        $this->assertSame(['=2', '=1', 'null'], array_column($this->charts()['sum']['items'], 'filter'));
    }

    #[Test]
    public function a_column_in_cents_is_summed_in_reais(): void
    {
        $this->screen([['key' => 'sum', 'aggregate' => 'sum', 'field' => 'amount', 'format' => 'money'] + self::STATUS, self::MONTH], ['colsRenderer' => 'money', 'colsRendererCents' => true]);
        $charts = $this->charts();

        $this->assertSame('R$ 1,90', $charts['sum']['display_total']);
        $this->assertSame(['R$ 1,50', 'R$ 0,30', 'R$ 0,10'], array_column($charts['sum']['items'], 'display'));
        $this->assertSame('R$ 1,87', $charts['month']['display_total']);
    }

    #[Test]
    public function a_scope_of_the_host_that_limits_the_records_limits_the_charts(): void
    {
        $this->screen();
        $component = Livewire::test(LimitedCharts::class, ['model' => ChartsStub::class])->instance();

        $this->assertSame(['Aberto' => 2], self::bars($component->chartsData()[0]));
        $this->assertEquals(150, $component->chartsData()[1]['total']);
    }

    #[Test]
    public function the_livewire_screen_draws_them_apart_and_a_click_filters(): void
    {
        $this->screen();
        $component = Livewire::test(BaseCrud::class, ['model' => ChartsStub::class])->assertSeeHtml('data-signature')->assertDontSee('R$ 187,00');
        $signature = fn (): string => $component->instance()->chartsSignature();
        $first = $signature();
        $html = $component->instance()->chartsHtml();
        $this->assertStringContainsString('R$ 187,00', $html);
        $this->assertStringContainsString('data-chart="status" data-value="=open"', $html);

        $component->call('sortBy', 'name');
        $this->assertSame($first, $signature(), 'another order is not another listing');

        $component->set('selectedRows', ['1'])->call('selectChart', 'status', '=paid')
            ->assertSet('selectedRows', [])->assertSee('Caio')->assertDontSee('Bia');
        $this->assertNotSame($first, $signature());
        $this->assertStringContainsString(e(trans('ptah::ui.charts_clear', ['label' => 'By status: Pago'])), $component->instance()->chartsHtml());

        $component->call('selectChart', 'status', '=paid')->assertSee('Bia');
        $this->assertSame($first, $signature());
        $component->call('selectChart', 'status', '=paid')->call('clearFilters')->assertSet('chartFilters', [])->assertSee('Bia');

        $component->call('selectChart', 'status', '=paid')->call('setChartsHidden', true)
            ->assertSet('chartFilters', [])->assertDontSeeHtml('ptah-charts-grid');
        $this->assertSame('', $component->instance()->chartsHtml());
        Livewire::test(BaseCrud::class, ['model' => ChartsStub::class])->assertSet('chartsHidden', true);
    }

    #[Test]
    public function a_line_an_area_and_a_donut(): void
    {
        $this->screen([['style' => 'donut'] + self::STATUS, ['style' => 'area'] + self::MONTH, ['key' => 'line', 'style' => 'line'] + self::MONTH]);

        $this->assertSame(['donut', 'area', 'line'], array_column($this->getJson('/ptah/api/crud/chart-items/schema')->json('charts'), 'style'));
        $charts = $this->charts();
        $this->assertSame(['donut', 'area', 'line'], array_column($charts, 'style'));
        $bars = count($charts['month']['points']);

        $component = Livewire::test(BaseCrud::class, ['model' => ChartsStub::class])->call('selectChart', 'status', '=open');
        $html = $component->instance()->chartsHtml();
        $this->assertSame(1, substr_count($html, '<polygon points="'));
        $this->assertSame(2, preg_match_all('/<polyline points="([^"]+)"/', $html, $lines));
        $this->assertCount($bars, explode(' ', $lines[1][0]));
        // Two of the five are open: 40%, less the gap between the slices.
        $this->assertStringContainsString('stroke-dasharray="39.2 60.8" stroke-dashoffset="25"', $html);
        $this->assertStringContainsString('<small>40%</small>', $html);
        $this->assertMatchesRegularExpression('/<button[^>]+data-chart="status" data-value="=open"[^>]*aria-pressed="true"/', $html);
        // The bars of both trends and the slices are the filters they were.
        $this->assertSame(2 * $bars, substr_count($html, 'data-chart="month"') + substr_count($html, 'data-chart="line"'));
    }

    #[Test]
    public function a_change_of_a_record_asks_for_them_again(): void
    {
        $this->screen();
        $component = Livewire::test(BaseCrud::class, ['model' => ChartsStub::class]);
        $first = $component->instance()->chartsSignature();

        $component->call('confirmDelete', 1)->call('deleteRecord');
        $this->assertSame(4, ChartsStub::count());
        $this->assertNotSame($first, $component->instance()->chartsSignature());
    }

    #[Test]
    public function a_line_says_a_chart_and_back(): void
    {
        $line = 'month:type=trend:label=Revenue: total:aggregate=sum:field=amount:format=money:date_field=paid_at:group=month:days=365:color=success';
        $chart = ListingCharts::fromLine($line);
        $this->assertNull(ListingCharts::problem($chart));
        $this->assertSame(365, $chart['days']);
        $this->assertSame('Revenue: total', $chart['label']);
        $this->assertSame($line, ListingCharts::toLine($chart));

        $line = 'by_status:type=breakdown:label=By Status:group_by=status:limit=3:labels=open=Aberto;paid=Pago';
        $this->assertSame(['open' => 'Aberto', 'paid' => 'Pago'], ListingCharts::fromLine($line)['labels']);
        $this->assertSame($line, ListingCharts::toLine(ListingCharts::fromLine('by_status:type=breakdown:group_by=status:limit=3:labels=open=Aberto; paid=Pago')));
        $line = 'a:type=breakdown:style=donut:label=A:aggregate=sum:field=amount:group_by=status';
        $this->assertNull(ListingCharts::problem(ListingCharts::fromLine($line)));
        $this->assertSame($line, ListingCharts::toLine(ListingCharts::fromLine($line)));

        foreach (['x', 'x:type=pie:group_by=a', 'x y:type=breakdown:group_by=a', 'x:type=breakdown', 'x:type=breakdown:group_by=a.b.c', 'x:type=breakdown:group_by=a;b', 'x:type=trend:aggregate=sum',
            'x:type=trend:aggregate=max:field=a', 'x:type=trend:group=year', 'x:type=trend:days=900', 'x:type=trend:days=ten', 'x:type=trend:date_field=a.b', 'x:type=trend:format=hex', 'x:type=trend:color=pink',
            'x:type=trend:style=donut', 'x:type=breakdown:group_by=a:style=line', 'x:type=breakdown:group_by=a:style=donut:aggregate=avg:field=b'] as $wrong) {
            $this->assertNotNull(ListingCharts::problem(ListingCharts::fromLine($wrong)), $wrong);
        }
    }

    #[Test]
    public function the_command_adds_replaces_refuses_and_the_doctor_tells(): void
    {
        $this->screen([]);
        $charts = fn (): array => CrudConfig::latest('id')->first()->config['charts'];

        $this->artisan('ptah:config', ['model' => ChartsStub::class, '--chart' => ['a:type=breakdown:group_by=status', 'b:type=trend']])->assertSuccessful();
        $this->artisan('ptah:config', ['model' => ChartsStub::class, '--chart' => ['a:type=breakdown:label=New:group_by=status']])->assertSuccessful();
        $this->assertSame(['a', 'b'], array_column($charts(), 'key'));
        $this->assertSame('New', $charts()[0]['label']);
        $this->artisan('ptah:config', ['model' => ChartsStub::class, '--chart' => ['c:type=pie']])->assertFailed();
        $this->artisan('ptah:config', ['model' => ChartsStub::class, '--list' => true])->expectsOutputToContain('a:type=breakdown:label=New:group_by=status');

        $row = CrudConfig::latest('id')->first();
        $row->config = ['charts' => [['key' => 'z']]] + $row->config;
        $row->save();
        $this->artisan('ptah:config:doctor')->expectsOutputToContain("'z': it has no label");
    }

    #[Test]
    public function the_editor_writes_the_charts_and_refuses_a_wrong_line(): void
    {
        $this->screen();
        $stored = fn (): array => CrudConfig::latest('id')->first()->config['charts'];
        $before = $stored();
        config()->set('ptah.modules.permissions', false);
        config()->set('ptah.crud.config_editor', true);

        $editor = Livewire::test(ConfigEditor::class, ['model' => ChartsStub::class])->call('openModal')->call('save');
        $this->assertSame($before, $stored(), 'an untouched text keeps what is stored');

        $editor->call('openModal')->set('chartsText', "a:type=trend\na:type=trend")->call('save')->assertDispatched('ptah-toast');
        $this->assertSame($before, $stored());

        $editor->set('chartsText', 'a:type=trend')->call('save');
        $this->assertSame([['key' => 'a', 'label' => 'A', 'type' => 'trend']], $stored());
    }

    #[Test]
    public function the_export_follows_the_bar(): void
    {
        $this->screen();
        $component = Livewire::test(BaseCrud::class, ['model' => ChartsStub::class])->call('selectChart', 'status', '=open');
        $method = new \ReflectionMethod(BaseCrud::class, 'buildBaseQuery');

        $this->assertSame(['Ana', 'Bia'], $method->invoke($component->instance(), new ChartsStub)[0]->orderBy('name')->pluck('name')->all());
    }
}
