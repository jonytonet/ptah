<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Crud;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Livewire\BaseCrud\BaseCrud;
use Ptah\Models\CrudConfig;
use Ptah\Tests\TestCase;

class BoardTask extends Model
{
    protected $table = 'board_tasks';

    protected $fillable = ['title', 'status', 'due_date', 'end_date', 'company_id', 'board_owner_id'];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(BoardOwner::class, 'board_owner_id');
    }

    public function getOwnerLabelAttribute(): string
    {
        return $this->title.' — '.($this->owner?->name ?? '');
    }
}

class BoardOwner extends Model
{
    protected $table = 'board_owners';

    protected $fillable = ['name'];
}

/**
 * Kanban and calendar are views of the SAME listing: the table's filters and
 * scope apply, and moving a card is an update held to an update's rules.
 */
class CrudBoardsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('board_tasks', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('status');
            $t->date('due_date')->nullable();
            $t->date('end_date')->nullable();
            $t->unsignedBigInteger('company_id')->nullable();
            $t->unsignedBigInteger('board_owner_id')->nullable();
            $t->timestamps();
        });

        Schema::create('board_owners', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->timestamps();
        });

        session(['ptah_company_id' => 1]);

        BoardTask::create(['title' => 'Orçar cliente A', 'status' => 'todo', 'due_date' => '2026-09-10', 'company_id' => 1]);
        BoardTask::create(['title' => 'Entregar pedido B', 'status' => 'doing', 'due_date' => '2026-09-15', 'end_date' => '2026-09-17', 'company_id' => 1]);
        BoardTask::create(['title' => 'Tarefa de outra empresa', 'status' => 'todo', 'due_date' => '2026-09-10', 'company_id' => 2]);

        $this->configure();
    }

    private function configure(array $permissions = [], array $kanban = [], array $calendar = []): void
    {
        CrudConfig::updateOrCreate(['model' => BoardTask::class, 'route' => ''], ['config' => [
            'crud' => BoardTask::class,
            'cols' => [
                ['colsNomeFisico' => 'title', 'colsNomeLogico' => 'Título', 'colsTipo' => 'text', 'colsGravar' => true],
                ['colsNomeFisico' => 'status', 'colsNomeLogico' => 'Situação', 'colsTipo' => 'select', 'colsGravar' => true, 'colsSelect' => ['A fazer' => 'todo', 'Fazendo' => 'doing', 'Feito' => 'done']],
            ],
            'permissions' => $permissions,
            'kanbanConfig' => array_merge(['field' => 'status'], $kanban),
            'calendarConfig' => array_merge(['start' => 'due_date', 'end' => 'end_date'], $calendar),
        ]]);
    }

    private function crud()
    {
        return Livewire::test(BaseCrud::class, ['model' => BoardTask::class]);
    }

    #[Test]
    public function the_board_groups_the_listing_by_status_inside_the_company(): void
    {
        $crud = $this->crud()->call('setViewMode', 'kanban')->assertSet('viewMode', 'kanban');

        $columns = collect($crud->instance()->kanbanColumns())->keyBy('value');

        $this->assertSame(['todo', 'doing', 'done'], $columns->keys()->all());
        $this->assertSame(['Orçar cliente A'], array_column($columns['todo']['cards'], 'title'), 'A tarefa de outra empresa nao pode aparecer.');
        $this->assertSame(1, $columns['doing']['total']);
        $crud->assertSee('Fazendo')->assertSee('Entregar pedido B');
    }

    #[Test]
    public function a_record_whose_value_is_not_an_option_is_not_lost_from_the_board(): void
    {
        // Achado rodando no petplace: status "waiting" sem opcao no select.
        BoardTask::create(['title' => 'Aguardando peça', 'status' => 'waiting', 'company_id' => 1]);

        $crud = $this->crud();
        $columns = collect($crud->instance()->kanbanColumns())->keyBy('value');
        $other = $columns[BaseCrud::KANBAN_OTHER];

        $this->assertSame(1, $other['total']);
        $this->assertSame(['Aguardando peça'], array_column($other['cards'], 'title'));

        // Dali sai para uma coluna valida; para ela ninguem entra.
        $task = BoardTask::where('title', 'Aguardando peça')->first();
        $crud->call('moveCard', $task->id, 'doing');
        $this->assertSame('doing', $task->fresh()->status);

        $crud->call('moveCard', $task->id, BaseCrud::KANBAN_OTHER);
        $this->assertSame('doing', $task->fresh()->status);
    }

    #[Test]
    public function the_other_column_does_not_exist_when_every_value_is_an_option(): void
    {
        $values = array_column($this->crud()->instance()->kanbanColumns(), 'value');

        $this->assertNotContains(BaseCrud::KANBAN_OTHER, $values);
    }

    #[Test]
    public function the_board_follows_the_search_like_the_table(): void
    {
        $crud = $this->crud()->set('search', 'Entregar');
        $columns = collect($crud->instance()->kanbanColumns())->keyBy('value');

        $this->assertSame(0, $columns['todo']['total']);
        $this->assertSame(1, $columns['doing']['total']);
    }

    #[Test]
    public function moving_a_card_updates_the_record(): void
    {
        $task = BoardTask::where('title', 'Orçar cliente A')->first();

        $this->crud()->call('moveCard', $task->id, 'done');

        $this->assertSame('done', $task->fresh()->status);
    }

    #[Test]
    public function a_card_cannot_move_to_a_value_outside_the_options_nor_to_another_company(): void
    {
        $task = BoardTask::where('title', 'Orçar cliente A')->first();
        $other = BoardTask::where('company_id', 2)->first();

        $this->crud()
            ->call('moveCard', $task->id, 'hacked')
            ->call('moveCard', $other->id, 'done');

        $this->assertSame('todo', $task->fresh()->status);
        $this->assertSame('todo', $other->fresh()->status);
    }

    #[Test]
    public function moving_is_refused_without_update_permission(): void
    {
        $this->configure(permissions: ['showEditButton' => false]);
        $task = BoardTask::where('title', 'Orçar cliente A')->first();

        $this->crud()->call('moveCard', $task->id, 'done');

        $this->assertSame('todo', $task->fresh()->status);
    }

    #[Test]
    public function a_workflow_status_is_not_reachable_by_dragging(): void
    {
        // Achado #3 do PetPlace: arrastar para "Concluido" pulava a OS, o
        // prontuario e a cobranca que o painel do setor cria.
        $this->configure(kanban: [
            'locked' => ['done'],
            'transitions' => ['todo' => ['doing'], 'doing' => ['todo']],
            'lockedMessage' => 'Concluir é feito pelo painel do setor.',
        ]);
        $todo = BoardTask::where('title', 'Orçar cliente A')->first();

        $crud = $this->crud();
        $crud->call('moveCard', $todo->id, 'done')->assertDispatched('ptah-toast', title: 'Concluir é feito pelo painel do setor.');
        $this->assertSame('todo', $todo->fresh()->status, 'Coluna locked nao aceita card.');

        $crud->call('moveCard', $todo->id, 'doing');
        $this->assertSame('doing', $todo->fresh()->status, 'Transicao declarada passa.');

        $todo->update(['status' => 'done']);
        $crud->call('moveCard', $todo->id, 'todo');
        $this->assertSame('done', $todo->fresh()->status, 'De coluna locked o card nao sai.');

        $this->assertSame(['todo' => ['doing'], 'doing' => ['todo'], 'done' => [], BaseCrud::KANBAN_OTHER => ['todo', 'doing']], $crud->instance()->kanbanTargets());
    }

    #[Test]
    public function an_origin_missing_from_transitions_moves_nowhere(): void
    {
        $this->configure(kanban: ['transitions' => ['todo' => ['doing']]]);
        $doing = BoardTask::where('title', 'Entregar pedido B')->first();

        $this->crud()->call('moveCard', $doing->id, 'todo')->call('moveCard', $doing->id, 'done');

        $this->assertSame('doing', $doing->fresh()->status);
    }

    #[Test]
    public function the_board_offers_only_the_allowed_destinations(): void
    {
        $this->configure(kanban: ['locked' => ['done'], 'transitions' => ['todo' => ['doing']], 'lockedMessage' => 'Pelo painel.']);

        $html = $this->crud()->call('setViewMode', 'kanban')->html();

        $this->assertStringContainsString('value="doing"', $html);
        $this->assertStringNotContainsString('<option value="done"', $html, 'Destino locked nao pode ser oferecido.');
        $this->assertStringContainsString('data-ptah-kanban-locked', $html);
        $this->assertStringContainsString('Pelo painel.', $html);
    }

    #[Test]
    public function with_eager_loads_the_relation_an_accessor_title_reads(): void
    {
        // Achado #10: title por accessor que le relacao = 1 query por card.
        $owner = BoardOwner::create(['name' => 'Ana']);
        foreach (range(1, 5) as $i) {
            BoardTask::create(['title' => "Extra {$i}", 'status' => 'todo', 'company_id' => 1, 'board_owner_id' => $owner->id]);
        }

        $count = function (array $kanban): array {
            $this->configure(kanban: $kanban);
            $crud = $this->crud();
            DB::flushQueryLog();
            DB::enableQueryLog();
            $columns = collect($crud->instance()->kanbanColumns())->keyBy('value');
            $queries = count(DB::getQueryLog());
            DB::disableQueryLog();

            return [$queries, array_column($columns['todo']['cards'], 'title')];
        };

        [$lazy, $titles] = $count(['title' => 'owner_label']);
        [$eager, $eagerTitles] = $count(['title' => 'owner_label', 'with' => ['owner', 'notARelation']]);

        $this->assertContains('Extra 1 — Ana', $titles);
        $this->assertSame($titles, $eagerTitles);
        $this->assertLessThan($lazy, $eager, "Sem o with: {$lazy} queries; com: {$eager}.");
    }

    #[Test]
    public function the_calendar_places_records_on_their_days_spanning_to_the_end_date(): void
    {
        $crud = $this->crud()->set('calendarMonth', '2026-09')->call('setViewMode', 'calendar')->assertSet('viewMode', 'calendar');

        $days = [];
        foreach ($crud->instance()->calendarGrid()['weeks'] as $week) {
            foreach ($week as $day) {
                $days[$day['date']] = array_column($day['items'], 'title');
            }
        }

        $this->assertSame(['Orçar cliente A'], $days['2026-09-10']);
        foreach (['2026-09-15', '2026-09-16', '2026-09-17'] as $d) {
            $this->assertSame(['Entregar pedido B'], $days[$d], "Evento de 15 a 17 deveria estar em {$d}.");
        }
        $this->assertSame([], $days['2026-09-18']);
        $crud->assertSee('Orçar cliente A');
    }

    #[Test]
    public function the_calendar_navigates_months(): void
    {
        $this->crud()
            ->set('calendarMonth', '2026-09')
            ->call('calendarShift', 1)->assertSet('calendarMonth', '2026-10')
            ->call('calendarShift', -2)->assertSet('calendarMonth', '2026-08');
    }

    #[Test]
    public function the_modes_do_not_exist_on_a_screen_that_does_not_configure_them(): void
    {
        CrudConfig::where('model', BoardTask::class)->update(['config' => json_encode([
            'crud' => BoardTask::class,
            'cols' => [['colsNomeFisico' => 'title', 'colsNomeLogico' => 'Título', 'colsTipo' => 'text']],
            'permissions' => [],
        ])]);

        $this->crud()
            ->call('setViewMode', 'kanban')->assertNotSet('viewMode', 'kanban')
            ->call('setViewMode', 'calendar')->assertNotSet('viewMode', 'calendar');
    }

    #[Test]
    public function a_cards_move_select_starts_on_a_placeholder_and_lists_only_the_other_columns(): void
    {
        // 1.61.0: the card already in "A fazer" showed "Mover para: A fazer".
        $html = $this->crud()->call('setViewMode', 'kanban')->html();

        $this->assertStringContainsString('<option value="" selected disabled>'.e(__('ptah::ui.kanban_move_placeholder')).'</option>', $html);
        $this->assertStringNotContainsString(__('ptah::ui.kanban_move_to').': ', $html);
        preg_match('/<select id="kanban-move-\d+".*?<\/select>/s', $html, $m);
        $this->assertNotEmpty($m, 'No move select.');
        $this->assertStringNotContainsString('value="todo"', $m[0], 'The card of "A fazer" was offered its own column.');
    }

    #[Test]
    public function an_impossible_calendar_month_falls_back_to_the_current_one(): void
    {
        $today = CarbonImmutable::today()->format('Y-m');

        foreach (['2026-13', '2026-00', '2026-99', '0000-05'] as $month) {
            $crud = $this->crud()->call('setViewMode', 'calendar')->set('calendarMonth', $month);

            $this->assertSame($today, $crud->instance()->calendarGrid()['month'], $month);
        }
    }

    #[Test]
    public function an_empty_calendar_month_says_so_and_points_at_the_closest_month_with_records(): void
    {
        $crud = $this->crud()->call('setViewMode', 'calendar')->set('calendarMonth', '2026-11');
        $grid = $crud->instance()->calendarGrid();

        $this->assertTrue($grid['empty']);
        $this->assertSame('2026-09', $grid['nearest']);
        $crud->assertSee(__('ptah::ui.calendar_empty_month'));

        $crud->call('calendarGoTo', $grid['nearest'])->assertSet('calendarMonth', '2026-09');
        $this->assertFalse($crud->instance()->calendarGrid()['empty']);

        // A month the server would not read is ignored.
        $crud->call('calendarGoTo', '2026-13')->assertSet('calendarMonth', '2026-09');

        // Fora de 1900-2199 (a faixa do calendarStart) tambem: 0000 e 9999 nao ficam gravados.
        $crud->call('calendarGoTo', '0000-05')->assertSet('calendarMonth', '2026-09');
        $crud->call('calendarGoTo', '9999-05')->assertSet('calendarMonth', '2026-09');
        $crud->call('calendarGoTo', '2199-12')->assertSet('calendarMonth', '2199-12');
    }

    #[Test]
    public function each_card_is_painted_with_its_row_style_and_readable_text(): void
    {
        // 1.68.0: o card do kanban usa o contitionStyles da linha, com o mesmo
        // RowStyle::readable da tabela e da visao Cards. O travado mantem a
        // regra (a opacidade vem antes, a regra ganha); "outros valores" tambem.
        BoardTask::create(['title' => 'Fechar caixa', 'status' => 'done', 'company_id' => 1]);
        BoardTask::create(['title' => 'Aguardando peça', 'status' => 'waiting', 'company_id' => 1]);
        BoardTask::create(['title' => 'Sem regra', 'status' => 'doing', 'company_id' => 1]);
        $this->configure(kanban: ['locked' => ['done']]);
        $row = CrudConfig::where('model', BoardTask::class)->where('route', '')->firstOrFail();
        $row->update(['config' => $row->config + ['contitionStyles' => [
            ['field' => 'status', 'condition' => '==', 'value' => 'todo', 'style' => 'background-color:#fef3c7'],
            ['field' => 'status', 'condition' => '==', 'value' => 'done', 'style' => 'background-color:#1e3a8a'],
            ['field' => 'status', 'condition' => '==', 'value' => 'waiting', 'style' => 'background-color:#dcfce7'],
            ['field' => 'title', 'condition' => '==', 'value' => 'Entregar pedido B', 'style' => 'color:#b91c1c'],
        ]]]);

        $crud = $this->crud()->call('setViewMode', 'kanban');
        $columns = collect($crud->instance()->kanbanColumns())->keyBy('value');
        $this->assertSame('background-color:#fef3c7', $columns['todo']['cards'][0]['style']);
        $this->assertSame(['', 'color:#b91c1c'], array_column($columns['doing']['cards'], 'style'));

        $html = $crud->html();
        $this->assertStringContainsString('style="background: var(--ptah-surface); background-color:#fef3c7;color:#1e293b;color-scheme:light;--pc-sticky-bg:#fef3c7;--pc-sticky-hover:#fef3c7;--pc-hexbadge-ink:#000;--pc-row-ink:#1e293b"', $html);
        $this->assertStringContainsString('style="background: var(--ptah-surface); background-color:#1e3a8a;color:#f8fafc;color-scheme:dark;--pc-sticky-bg:#1e3a8a;--pc-sticky-hover:#1e3a8a;--pc-hexbadge-ink:#fff;--pc-row-ink:#f8fafc"', $html);
        $this->assertStringContainsString('style="background: var(--ptah-surface); background-color:#dcfce7;color:#1e293b;color-scheme:light;--pc-sticky-bg:#dcfce7;--pc-sticky-hover:#dcfce7;--pc-hexbadge-ink:#000;--pc-row-ink:#1e293b"', $html);
        $this->assertStringContainsString('style="background: var(--ptah-surface); color:#b91c1c"', $html);
        // Sem regra: o card e o texto ficam com o tema.
        $this->assertStringContainsString('style="background: var(--ptah-surface)"', $html);
        // O titulo segue a cor do card pintado; o do card sem regra, a do tema.
        $this->assertSame(4, substr_count($html, 'style="color: inherit"'));
        $this->assertSame(1, substr_count($html, 'style="color: var(--ptah-text)"'));
    }

    #[Test]
    public function a_card_somebody_else_already_moved_stays_where_it_is(): void
    {
        $task = BoardTask::create(['title' => 'X', 'status' => 'todo', 'company_id' => 1]);
        $task->update(['status' => 'doing']);

        $this->crud()->call('moveCard', $task->id, 'done', 'todo')
            ->assertDispatched('ptah-toast', title: trans('ptah::ui.kanban_already_moved'));
        $this->assertSame('doing', $task->refresh()->status);

        $this->crud()->call('moveCard', $task->id, 'done', 'doing');
        $this->assertSame('done', $task->refresh()->status);
    }
}
