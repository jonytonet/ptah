<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Crud;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Livewire\BaseCrud\BaseCrud;
use Ptah\Livewire\BaseCrud\CrudConfig as CrudConfigComponent;
use Ptah\Models\CrudConfig;
use Ptah\Services\Permission\PermissionService;
use Ptah\Support\SelectOptions;
use Ptah\Tests\TestCase;

class OrderedOrder extends Model
{
    protected $table = 'ordered_orders';

    protected $fillable = ['title', 'status'];
}

/**
 * 1.69.3 — `crud_configs.config` is a json column: MySQL (and PostgreSQL's
 * jsonb) re-order the keys of a JSON object by length, so a `colsSelect` map
 * comes back shortest label first. The order survives in a list:
 * `colsSelectOrder`, `colsRendererBadges`, or `colsSelect` as a list; the
 * board can also be ordered by `kanbanConfig.columns` (PetPlace's request).
 *
 * SQLite keeps the text as written, so these configs are stored already in
 * the order MySQL would hand back.
 */
class SelectOrderTest extends TestCase
{
    /** The map as MySQL returns `{"Aguardando pagamento", "Pagamento aprovado", "Em separação", "Pronto", "Entregue", "Cancelado"}`. */
    private const SCRAMBLED = [
        'Pronto' => 'ready',
        'Entregue' => 'delivered',
        'Cancelado' => 'cancelled',
        'Em separação' => 'preparing',
        'Pagamento aprovado' => 'payment_approved',
        'Aguardando pagamento' => 'pending_payment',
    ];

    private const FLOW = ['pending_payment', 'payment_approved', 'preparing', 'ready', 'delivered', 'cancelled'];

    private static function badges(): array
    {
        return array_map(fn (string $v) => ['value' => $v, 'label' => $v, 'color' => 'gray'], self::FLOW);
    }

    #[Test]
    public function the_order_comes_from_cols_select_order_then_the_badges_then_a_list(): void
    {
        $this->assertSame(self::FLOW, array_values(SelectOptions::ordered(['colsSelect' => self::SCRAMBLED, 'colsSelectOrder' => self::FLOW])));
        $this->assertSame(self::FLOW, array_values(SelectOptions::ordered(['colsSelect' => self::SCRAMBLED, 'colsRendererBadges' => self::badges()])));

        // colsSelectOrder wins over the badges; it may name labels too.
        $this->assertSame(
            ['Cancelado', 'Pronto'],
            array_slice(array_keys(SelectOptions::ordered([
                'colsSelect' => self::SCRAMBLED,
                'colsSelectOrder' => ['Cancelado', 'ready'],
                'colsRendererBadges' => self::badges(),
            ])), 0, 2),
            'the named ones first, the rest after in their place',
        );

        // colsSelect as a list keeps its own order.
        $this->assertSame(
            ['Aberto' => 'open', 'Em andamento' => 'doing', 'Ok' => 'ok'],
            SelectOptions::ordered(['colsSelect' => [
                ['value' => 'open', 'label' => 'Aberto'], ['value' => 'doing', 'label' => 'Em andamento'], ['value' => 'ok', 'label' => 'Ok'],
            ]]),
        );

        // A map keeps its values' types.
        $this->assertSame(['Pendente' => 1, 'Ok' => 3], SelectOptions::ordered(['colsSelect' => ['Ok' => 3, 'Pendente' => 1], 'colsSelectOrder' => [1, 3]]));
    }

    private function configure(array $status, array $kanban = []): void
    {
        CrudConfig::updateOrCreate(['model' => OrderedOrder::class, 'route' => ''], ['config' => [
            'crud' => OrderedOrder::class,
            'cols' => [
                ['colsNomeFisico' => 'title', 'colsNomeLogico' => 'Título', 'colsTipo' => 'text', 'colsGravar' => true],
                ['colsNomeFisico' => 'status', 'colsNomeLogico' => 'Situação', 'colsTipo' => 'select', 'colsGravar' => true] + $status,
            ],
            'kanbanConfig' => ['field' => 'status'] + $kanban,
        ]]);
    }

    private function crud()
    {
        Schema::create('ordered_orders', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('status');
            $t->timestamps();
        });

        return Livewire::test(BaseCrud::class, ['model' => OrderedOrder::class]);
    }

    #[Test]
    public function the_board_follows_the_badges_and_kanban_columns_wins(): void
    {
        $this->configure(['colsSelect' => self::SCRAMBLED, 'colsRendererBadges' => self::badges()]);
        $crud = $this->crud();
        $this->assertSame(self::FLOW, array_column($crud->instance()->kanbanColumns(), 'value'));

        // The form and filter read the same normalised list.
        $status = collect($crud->instance()->crudConfig['cols'])->firstWhere('colsNomeFisico', 'status');
        $this->assertSame(self::FLOW, array_values($status['colsSelect']));

        $this->configure(['colsSelect' => self::SCRAMBLED], ['columns' => ['cancelled', 'pending_payment']]);
        $values = array_column(Livewire::test(BaseCrud::class, ['model' => OrderedOrder::class])->instance()->kanbanColumns(), 'value');
        $this->assertSame(['cancelled', 'pending_payment', 'ready', 'delivered', 'preparing', 'payment_approved'], $values);
    }

    #[Test]
    public function the_config_editor_saves_the_order_beside_the_map(): void
    {
        config(['ptah.modules.permissions' => true]);
        $this->app->instance(PermissionService::class, new class extends PermissionService
        {
            public function isMaster(mixed $user = null): bool
            {
                return true;
            }
        });
        CrudConfig::create(['model' => 'Task', 'route' => '', 'config' => [
            'cols' => [['colsNomeFisico' => 'status', 'colsNomeLogico' => 'Situação', 'colsTipo' => 'select',
                'colsSelect' => ['Ok' => 'ok', 'Pendente' => 'pending', 'Em atendimento' => 'doing'],
                'colsSelectOrder' => ['pending', 'doing', 'ok']]],
        ]]);

        // Opened in the saved order (not the json column's), saved with it.
        $editor = Livewire::test(CrudConfigComponent::class, ['model' => 'Task'])->call('openModal');
        $this->assertSame('Pendente;pending;;Em atendimento;doing;;Ok;ok', $editor->get('formEditFields')[0]['colsSelect']);
        $editor->call('save');

        $col = CrudConfig::where('model', 'Task')->latest('id')->first()->config['cols'][0];
        $this->assertSame(['pending', 'doing', 'ok'], $col['colsSelectOrder']);
    }
}
