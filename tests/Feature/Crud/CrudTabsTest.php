<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Crud;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Crud\CrudScreen;
use Ptah\Livewire\BaseCrud\BaseCrud;
use Ptah\Livewire\BaseCrud\CrudConfig as ConfigEditor;
use Ptah\Models\CrudConfig;
use Ptah\Support\ListingTabs;
use Ptah\Tests\TestCase;

class TabsStub extends Model
{
    protected $table = 'items';

    protected $guarded = [];

    protected $hidden = ['notes'];
}

/** 1.73.0: `tabs`, the tabs with a count over the listing. */
class CrudTabsTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);
        $app['config']->set('ptah.crud_api.enabled', true);
        $app['config']->set('ptah.crud_api.middleware', ['web']);
    }

    /** @param  list<array<string, mixed>>|null  $tabs */
    private function screen(?array $tabs = null): void
    {
        $tabs ??= [
            ['key' => 'open', 'label' => 'Open', 'color' => 'warning', 'filters' => [['field' => 'status', 'value' => 'open']]],
            ['key' => 'closed', 'label' => 'Closed', 'icon' => 'bx-check', 'filters' => [['field' => 'status', 'operator' => 'in', 'value' => 'paid, late']]],
        ];

        CrudConfig::create(['model' => TabsStub::class, 'route' => '', 'config' => [
            'crud' => TabsStub::class,
            'cols' => [
                ['colsNomeFisico' => 'id', 'colsNomeLogico' => 'ID', 'colsTipo' => 'number', 'colsGravar' => false],
                ['colsNomeFisico' => 'name', 'colsNomeLogico' => 'Name', 'colsTipo' => 'text', 'colsGravar' => true],
                ['colsNomeFisico' => 'status', 'colsNomeLogico' => 'Status', 'colsTipo' => 'text', 'colsIsFilterable' => true],
            ],
            'totalizadores' => ['enabled' => true, 'columns' => [['field' => 'id', 'aggregate' => 'count']]],
            'tabs' => $tabs,
        ]]);
        foreach (['Ana' => 'open', 'Bia' => 'open', 'Caio' => 'paid', 'Davi' => 'late', 'Eva' => 'draft'] as $name => $status) {
            TabsStub::create(['name' => $name, 'status' => $status]);
        }
        CrudScreen::register('tab-items', TabsStub::class);
    }

    #[Test]
    public function a_tab_lists_what_its_number_says(): void
    {
        $this->screen();

        Livewire::test(BaseCrud::class, ['model' => TabsStub::class])
            ->assertViewHas('tabCounts', ['' => 5, 'open' => 2, 'closed' => 2])
            ->call('selectTab', 'closed')
            ->assertSet('tab', 'closed')
            ->assertSee('Caio')->assertSee('Davi')->assertDontSee('Eva')
            ->assertViewHas('totData', ['id' => 2])
            // The numbers of the other tabs stay.
            ->assertViewHas('tabCounts', ['' => 5, 'open' => 2, 'closed' => 2])
            ->call('selectTab', '')
            ->assertSee('Eva');
    }

    #[Test]
    public function the_numbers_follow_the_search(): void
    {
        $this->screen();

        Livewire::test(BaseCrud::class, ['model' => TabsStub::class])
            ->set('search', 'Bia')
            ->assertViewHas('tabCounts', ['' => 1, 'open' => 1, 'closed' => 0]);
    }

    #[Test]
    public function the_address_opens_a_tab_and_an_unknown_one_is_all(): void
    {
        $this->screen();

        Livewire::withQueryParams(['tab' => 'open'])->test(BaseCrud::class, ['model' => TabsStub::class])
            ->assertSet('tab', 'open')->assertDontSee('Caio');
        Livewire::withQueryParams(['tab' => 'nope'])->test(BaseCrud::class, ['model' => TabsStub::class])
            ->assertSet('tab', '')->assertSee('Caio');
    }

    #[Test]
    public function the_selection_and_the_page_do_not_cross_tabs(): void
    {
        $this->screen();

        Livewire::test(BaseCrud::class, ['model' => TabsStub::class])
            ->set('selectedRows', ['1', '3'])
            ->set('tab', 'open')
            ->assertSet('selectedRows', []);
    }

    #[Test]
    public function the_api_answers_the_tabs_the_numbers_and_the_state(): void
    {
        $this->screen();

        $this->getJson('/ptah/api/crud/tab-items/schema')->assertOk()->assertJsonPath('tabs', [
            ['key' => 'open', 'label' => 'Open', 'icon' => null, 'color' => 'warning'],
            ['key' => 'closed', 'label' => 'Closed', 'icon' => 'bx bx-check', 'color' => null],
        ]);
        $answer = $this->getJson('/ptah/api/crud/tab-items?tab=open')->assertOk()
            ->assertJsonPath('meta.total', 2)->assertJsonPath('state.tab', 'open')->json();
        $this->assertSame(['' => 5, 'open' => 2, 'closed' => 2], $answer['tabCounts']);
    }

    #[Test]
    public function without_tabs_the_answers_have_nothing_new(): void
    {
        $this->screen([]);

        $this->assertArrayNotHasKey('tabs', $this->getJson('/ptah/api/crud/tab-items/schema')->json());
        $answer = $this->getJson('/ptah/api/crud/tab-items?tab=open')->assertJsonPath('meta.total', 5)->json();
        $this->assertArrayNotHasKey('tabCounts', $answer);
        $this->assertArrayNotHasKey('tab', $answer['state']);
        Livewire::test(BaseCrud::class, ['model' => TabsStub::class])->assertDontSeeHtml('ptah-tabs');
    }

    #[Test]
    public function a_tab_over_a_hidden_column_a_missing_one_or_a_wrong_filter_is_not_shown(): void
    {
        $filter = fn (string $key, mixed $filters): array => ['key' => $key, 'label' => $key, 'filters' => $filters];
        $this->screen([
            $filter('hidden', [['field' => 'notes', 'value' => 'x']]),
            $filter('missing', [['field' => 'nope', 'value' => 'x']]),
            $filter('operator', [['field' => 'status', 'operator' => 'LIKE', 'value' => 'x']]),
            $filter('half', [['field' => 'status', 'value' => 'open'], ['field' => 'status) or 1=1 --', 'value' => 'x']]),
            $filter('empty', []),
            $filter('no value', [['field' => 'status']]),
            $filter('ok', [['field' => 'status', 'operator' => 'is not null']]),
        ]);

        $this->assertSame(['' => 5, 'ok' => 5], $this->getJson('/ptah/api/crud/tab-items')->json('tabCounts'));
    }

    #[Test]
    public function the_words_in_a_value(): void
    {
        Carbon::setTestNow('2026-03-01 10:00');

        $this->assertSame('2026-03-01', ListingTabs::value('{today}'));
        $this->assertSame('2026-02-27', ListingTabs::value('{today-2}'));
        $this->assertSame(['2026-03-08', 'x'], ListingTabs::value(['{today+7}', 'x']));
        $this->assertNull(ListingTabs::value('{user}'));
        $this->assertTrue(ListingTabs::value('true'));

        // With nobody signed in, "mine" is empty, never everything.
        $this->screen([['key' => 'mine', 'label' => 'Mine', 'filters' => [['field' => 'category_id', 'value' => '{user}']]]]);
        $this->assertSame(['' => 5, 'mine' => 0], $this->getJson('/ptah/api/crud/tab-items')->json('tabCounts'));
    }

    #[Test]
    public function a_value_that_the_column_cannot_hold_matches_nothing(): void
    {
        $this->assertSame([null, '7', 1, null, [1], null, '2.5'], [
            ListingTabs::fitting('int4', 'abc'), ListingTabs::fitting('bigint', '7'), ListingTabs::fitting('integer', 1), ListingTabs::fitting('integer', '2.5'),
            ListingTabs::fitting('int8', [1, 'abc']), ListingTabs::fitting('numeric', '4,5'), ListingTabs::fitting('numeric', '2.5'),
        ]);
        $this->assertSame([null, null, '2026-12-01', true, null, 'abc', 'abc'], [
            ListingTabs::fitting('date', 'ontem'), ListingTabs::fitting('timestamp', '2026-02-30'), ListingTabs::fitting('date', '2026-12-01'),
            ListingTabs::fitting('bool', true), ListingTabs::fitting('bool', 'abc'), ListingTabs::fitting('varchar', 'abc'), ListingTabs::fitting('', 'abc'),
        ]);

        $this->screen([['key' => 'bad', 'label' => 'Bad', 'filters' => [['field' => 'id', 'operator' => '!=', 'value' => 'abc']]]]);
        $this->assertSame(0, Livewire::test(BaseCrud::class, ['model' => TabsStub::class])->instance()->tabCounts()['bad']);
    }

    #[Test]
    public function a_line_says_a_tab_and_back(): void
    {
        $line = 'late:label=Late: now:icon=bx bx-time:color=danger:where=due < {today};status NOT IN open,partial;paid=true;note IS NULL';
        $tab = ListingTabs::fromLine($line);

        $this->assertNull(ListingTabs::problem($tab));
        $this->assertSame('Late: now', $tab['label']);
        $this->assertSame([
            ['field' => 'due', 'operator' => '<', 'value' => '{today}'],
            ['field' => 'status', 'operator' => 'NOT IN', 'value' => 'open,partial'],
            ['field' => 'paid', 'operator' => '=', 'value' => 'true'],
            ['field' => 'note', 'operator' => 'IS NULL'],
        ], $tab['filters']);
        $this->assertSame(str_replace('paid=true', 'paid = true', $line), ListingTabs::toLine($tab));
        $this->assertSame('In Progress', ListingTabs::fromLine('in_progress:where=a=1')['label']);

        foreach (['x', 'x:where=', 'x:where=status', 'x:where=a=1;nonsense', 'a b:where=a=1', 'x:where=a LIKE b'] as $wrong) {
            $this->assertNotNull(ListingTabs::problem(ListingTabs::fromLine($wrong)), $wrong);
        }
    }

    #[Test]
    public function the_command_adds_replaces_and_refuses(): void
    {
        $this->screen([]);
        $tabs = fn (): array => CrudConfig::latest('id')->first()->config['tabs'];

        $this->artisan('ptah:config', ['model' => TabsStub::class, '--tab' => ['open:where=status = open', 'late:where=status = late']])->assertSuccessful();
        $this->artisan('ptah:config', ['model' => TabsStub::class, '--tab' => ['open:label=Abertos:where=status IN open,draft']])->assertSuccessful();
        $this->assertSame(['open', 'late'], array_column($tabs(), 'key'));
        $this->assertSame('Abertos', $tabs()[0]['label']);
        $this->artisan('ptah:config', ['model' => TabsStub::class, '--tab' => ['x:where=status LIKE a']])->assertFailed();
        $this->artisan('ptah:config', ['model' => TabsStub::class, '--list' => true])->expectsOutputToContain('open:label=Abertos:where=status IN open,draft');
        $this->assertCount(2, $tabs());
    }

    #[Test]
    public function the_editor_writes_the_tabs_and_refuses_a_wrong_line(): void
    {
        $this->screen();
        $stored = fn (): array => CrudConfig::latest('id')->first()->config['tabs'];
        $before = $stored();
        config()->set('ptah.modules.permissions', false);
        config()->set('ptah.crud.config_editor', true);

        $editor = Livewire::test(ConfigEditor::class, ['model' => TabsStub::class])
            ->call('openModal')
            ->assertSet('tabsText', "open:label=Open:color=warning:where=status = open\nclosed:label=Closed:icon=bx-check:where=status IN paid, late")
            ->call('save');
        $this->assertSame($before, $stored(), 'an untouched text keeps what is stored');

        $editor->call('openModal')->set('tabsText', "a:where=status = open\na:where=status = late")->call('save')->assertDispatched('ptah-toast');
        $this->assertSame($before, $stored());

        $editor->set('tabsText', '')->call('save');
        $this->assertSame([], $stored());
    }

    #[Test]
    public function the_export_follows_the_tab(): void
    {
        $this->screen();
        $component = Livewire::withQueryParams(['tab' => 'open'])->test(BaseCrud::class, ['model' => TabsStub::class]);
        $method = new \ReflectionMethod(BaseCrud::class, 'buildBaseQuery');

        $this->assertSame(['Ana', 'Bia'], $method->invoke($component->instance(), new TabsStub)[0]->orderBy('name')->pluck('name')->all());
    }
}
