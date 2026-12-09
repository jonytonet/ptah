<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Crud;

use Illuminate\Auth\GenericUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Commands\Config\Wizards\ActionWizard;
use Ptah\Crud\CrudScreen;
use Ptah\Livewire\BaseCrud\BaseCrud;
use Ptah\Livewire\BaseCrud\CrudConfig as CrudConfigComponent;
use Ptah\Models\CrudConfig;
use Ptah\Services\Permission\PermissionService;
use Ptah\Support\ActionVisibility;
use Ptah\Tests\TestCase;

class VisibleBill extends Model
{
    protected $table = 'visible_bills';

    protected $fillable = ['title', 'status', 'total', 'secret'];

    protected $hidden = ['secret'];
}

/** Decides from the row: only pending bills with something to pay. */
class CanSettleBill
{
    public function __invoke(Model $row): bool
    {
        return $row->status === 'pending' && (float) $row->total > 0;
    }
}

class ThrowingDecider
{
    public function __invoke(Model $row): bool
    {
        throw new \RuntimeException('boom');
    }
}

/**
 * 1.70.0 — `actionVisibleWhen` (PetPlace's request): a row action shows only
 * on the rows that call for it — rules ANDed, or a class that decides — and
 * `actionWhenHidden: "disable"` draws it disabled with the reason instead.
 * Fails closed.
 */
class ActionVisibleWhenTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);
        $app['config']->set('ptah.crud_api.enabled', true);
        $app['config']->set('ptah.crud_api.middleware', ['web']);
        $app['config']->set('cache.default', 'array');
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(new GenericUser(['id' => 9]));

        Schema::create('visible_bills', function (Blueprint $t): void {
            $t->id();
            $t->string('title');
            $t->string('status');
            $t->decimal('total', 10, 2)->default(0);
            $t->string('secret')->nullable();
            $t->timestamps();
        });
    }

    private static function bill(array $attrs): VisibleBill
    {
        $b = new VisibleBill;
        $b->forceFill($attrs + ['id' => 1, 'title' => 'x', 'status' => 'pending', 'total' => 10]);
        $b->syncOriginal();

        return $b;
    }

    // ── the rules ───────────────────────────────────────────────────

    #[Test]
    public function every_condition_compares_like_the_row_styles(): void
    {
        $row = self::bill(['status' => 'pending', 'total' => 50]);
        $is = fn (array $rule) => ActionVisibility::state(['actionVisibleWhen' => [$rule]], $row) === ActionVisibility::SHOW;

        $this->assertTrue($is(['field' => 'status', 'condition' => '==', 'value' => 'pending']));
        $this->assertFalse($is(['field' => 'status', 'condition' => '==', 'value' => 'paid']));
        $this->assertTrue($is(['field' => 'status', 'condition' => '!=', 'value' => 'paid']));
        $this->assertTrue($is(['field' => 'total', 'condition' => '>', 'value' => 10]));
        $this->assertFalse($is(['field' => 'total', 'condition' => '<', 'value' => 10]));
        $this->assertTrue($is(['field' => 'total', 'condition' => '>=', 'value' => '50']));
        $this->assertTrue($is(['field' => 'total', 'condition' => '<=', 'value' => 50]));
        $this->assertTrue($is(['field' => 'total', 'condition' => 'gte', 'value' => 50]), 'aliases');
        $this->assertTrue($is(['field' => 'status', 'condition' => '*']));
        $this->assertTrue($is(['field' => 'status', 'value' => 'pending']), 'no condition = ==');

        $this->assertTrue($is(['field' => 'status', 'condition' => 'in', 'value' => ['pending', 'partial']]));
        $this->assertTrue($is(['field' => 'status', 'condition' => 'in', 'value' => 'partial, pending']), 'a,b');
        $this->assertFalse($is(['field' => 'status', 'condition' => 'in', 'value' => ['paid']]));
        $this->assertTrue($is(['field' => 'status', 'condition' => 'not in', 'value' => ['paid', 'cancelled']]));
        $this->assertFalse($is(['field' => 'status', 'condition' => 'not_in', 'value' => ['pending']]));
    }

    #[Test]
    public function the_rules_are_anded_and_one_object_counts_as_a_list(): void
    {
        $when = [
            ['field' => 'status', 'condition' => 'in', 'value' => ['pending', 'partial']],
            ['field' => 'total', 'condition' => '>', 'value' => 0],
        ];
        $this->assertSame(ActionVisibility::SHOW, ActionVisibility::state(['actionVisibleWhen' => $when], self::bill(['total' => 5])));
        $this->assertSame(ActionVisibility::HIDE, ActionVisibility::state(['actionVisibleWhen' => $when], self::bill(['total' => 0])));
        $this->assertSame(ActionVisibility::HIDE, ActionVisibility::state(['actionVisibleWhen' => $when], self::bill(['status' => 'paid'])));

        $one = ['field' => 'status', 'condition' => '==', 'value' => 'pending'];
        $this->assertSame(ActionVisibility::SHOW, ActionVisibility::state(['actionVisibleWhen' => $one], self::bill([])));

        // No rule (absent, empty) = always.
        $this->assertSame(ActionVisibility::SHOW, ActionVisibility::state([], self::bill([])));
        $this->assertSame(ActionVisibility::SHOW, ActionVisibility::state(['actionVisibleWhen' => []], self::bill([])));
        $this->assertSame(ActionVisibility::SHOW, ActionVisibility::state(['actionVisibleWhen' => ' '], self::bill([])));
    }

    #[Test]
    public function it_fails_closed(): void
    {
        $row = self::bill([]);
        $state = fn (array $rule, array $never = []) => ActionVisibility::state(['actionVisibleWhen' => [$rule]], $row, $never);

        $this->assertSame(ActionVisibility::HIDE, $state(['field' => 'nope', 'condition' => '!=', 'value' => 'x']), 'a field the row lacks');
        $this->assertSame(ActionVisibility::HIDE, $state(['field' => 'status', 'condition' => 'like', 'value' => 'p']), 'unknown condition');
        $this->assertSame(ActionVisibility::HIDE, $state(['field' => 'status', 'condition' => '!=', 'value' => 'x'], ['status']), 'a denied/hidden column');
        $this->assertSame(ActionVisibility::HIDE, $state(['condition' => '*']), 'no field');
        $this->assertSame(ActionVisibility::HIDE, $state(['field' => 'nope', 'condition' => '*']), '* still needs the field');
        $this->assertSame(ActionVisibility::HIDE, $state(['field' => 'status', 'condition' => '*'], ['status']), '* on a denied column');
        $this->assertSame(ActionVisibility::SHOW, $state(['field' => 'status', 'condition' => ' IN ', 'value' => ['pending']]), 'trimmed, any case');
        $this->assertSame(ActionVisibility::HIDE, $state(['field' => 'status', 'condition' => 'in', 'value' => null]), 'in with no list');
        $this->assertSame(ActionVisibility::SHOW, $state(['field' => 'status', 'condition' => 'not in', 'value' => null]));
        $this->assertSame(ActionVisibility::HIDE, ActionVisibility::state(['actionVisibleWhen' => CanSettleBill::class], $row), 'a class needs the @');

        // disable instead of hide, with the default or the configured reason.
        $col = ['actionVisibleWhen' => [['field' => 'status', 'value' => 'paid']], 'actionWhenHidden' => 'disable'];
        $this->assertSame(ActionVisibility::DISABLE, ActionVisibility::state($col, $row));
        $this->assertSame(__('ptah::ui.row_action_unavailable'), ActionVisibility::reason($col));
        $this->assertSame('Already paid', ActionVisibility::reason($col + ['actionDisabledReason' => 'Already paid']));
    }

    #[Test]
    public function a_class_decides_and_a_missing_or_throwing_one_hides(): void
    {
        $this->assertSame(ActionVisibility::SHOW, ActionVisibility::state(['actionVisibleWhen' => '@'.CanSettleBill::class], self::bill(['total' => 3])));
        $this->assertSame(ActionVisibility::HIDE, ActionVisibility::state(['actionVisibleWhen' => '@'.CanSettleBill::class], self::bill(['status' => 'paid'])));
        $this->assertSame(ActionVisibility::SHOW, ActionVisibility::state(['actionVisibleWhen' => '@\\'.CanSettleBill::class], self::bill([])), 'a leading backslash');

        $this->assertSame(ActionVisibility::HIDE, ActionVisibility::state(['actionVisibleWhen' => '@App\\Nope\\Missing'], self::bill([])));
        $this->assertSame(ActionVisibility::HIDE, ActionVisibility::state(['actionVisibleWhen' => '@'.ThrowingDecider::class], self::bill([])));
    }

    // ── the screens ─────────────────────────────────────────────────

    private function configure(array $action): void
    {
        CrudScreen::register('visible-bills', VisibleBill::class);
        CrudConfig::updateOrCreate(['model' => VisibleBill::class, 'route' => ''], ['config' => [
            'crud' => VisibleBill::class,
            'cols' => [
                ['colsNomeFisico' => 'id', 'colsNomeLogico' => 'ID', 'colsTipo' => 'number', 'colsGravar' => false],
                ['colsNomeFisico' => 'title', 'colsNomeLogico' => 'Título', 'colsTipo' => 'text', 'colsGravar' => true],
                ['colsNomeFisico' => 'status', 'colsNomeLogico' => 'Situação', 'colsTipo' => 'text', 'colsGravar' => true],
                ['colsNomeFisico' => 'settle', 'colsNomeLogico' => 'Quitar', 'colsTipo' => 'action',
                    'actionType' => 'link', 'actionValue' => '/bills/%id%/settle', 'actionIcon' => 'bx bx-check'] + $action,
            ],
            'permissions' => [],
        ]]);

        VisibleBill::create(['title' => 'Aberta', 'status' => 'pending', 'total' => 10, 'secret' => 'pending']);
        VisibleBill::create(['title' => 'Paga', 'status' => 'paid', 'total' => 10, 'secret' => 'pending']);
    }

    #[Test]
    public function the_table_shows_the_action_only_on_the_rows_that_call_for_it(): void
    {
        $this->configure(['actionVisibleWhen' => [['field' => 'status', 'condition' => 'in', 'value' => ['pending', 'partial']]]]);

        $html = Livewire::test(BaseCrud::class, ['model' => VisibleBill::class])->html();

        $this->assertStringContainsString('/bills/1/settle', $html);
        $this->assertStringNotContainsString('/bills/2/settle', $html);
        $this->assertStringNotContainsString('ptah-c-act_disabled', $html);
    }

    #[Test]
    public function disable_draws_it_disabled_with_the_reason_and_no_target(): void
    {
        $this->configure([
            'actionVisibleWhen' => [['field' => 'status', 'value' => 'pending']],
            'actionWhenHidden' => 'disable',
            'actionDisabledReason' => 'Conta já quitada',
        ]);

        foreach (['table', 'cards'] as $mode) {
            $html = Livewire::test(BaseCrud::class, ['model' => VisibleBill::class])->set('viewMode', $mode)->html();

            $this->assertStringContainsString('/bills/1/settle', $html, $mode);
            $this->assertStringNotContainsString('/bills/2/settle', $html, $mode);
            $this->assertStringContainsString('ptah-c-act_disabled', $html, $mode);
            $this->assertStringContainsString('aria-disabled="true"', $html, $mode);
            $this->assertStringContainsString('Conta já quitada', $html, $mode);
        }
    }

    #[Test]
    public function a_hidden_model_attribute_never_decides(): void
    {
        // `secret` is in $hidden: a rule on it fails closed even though the value matches.
        $this->configure(['actionVisibleWhen' => [['field' => 'secret', 'value' => 'pending']]]);

        $html = Livewire::test(BaseCrud::class, ['model' => VisibleBill::class])->html();
        $this->assertStringNotContainsString('/bills/1/settle', $html);
        $this->assertStringNotContainsString('/bills/2/settle', $html);
    }

    #[Test]
    public function the_api_leaves_out_hidden_ones_and_sends_disabled_ones_without_a_target(): void
    {
        $this->configure(['actionVisibleWhen' => '@'.CanSettleBill::class]);
        $rows = $this->getJson('/ptah/api/crud/visible-bills')->assertOk()->json('data');
        $byId = collect($rows)->keyBy(fn ($r) => $r['id'] ?? $r['key'] ?? null);

        $open = $byId->first(fn ($r) => collect($r['actions'])->isNotEmpty());
        $this->assertNotNull($open);
        $this->assertSame(['disabled' => false, 'reason' => null], array_intersect_key($open['actions'][0], ['disabled' => 1, 'reason' => 1]));
        $this->assertSame(1, collect($rows)->filter(fn ($r) => collect($r['actions'])->isNotEmpty())->count(), 'the paid one has none');

        CrudConfig::query()->delete();
        VisibleBill::query()->delete();
        $this->configure(['actionVisibleWhen' => '@'.CanSettleBill::class, 'actionWhenHidden' => 'disable']);
        $rows = $this->getJson('/ptah/api/crud/visible-bills')->assertOk()->json('data');
        $disabled = collect($rows)->flatMap(fn ($r) => $r['actions'])->firstWhere('disabled', true);

        $this->assertNotNull($disabled);
        $this->assertSame('', $disabled['value']);
        $this->assertSame(__('ptah::ui.row_action_unavailable'), $disabled['reason']);
    }

    // ── the editor and the CLI ──────────────────────────────────────

    #[Test]
    public function the_editor_round_trips_the_three_keys(): void
    {
        config(['ptah.modules.permissions' => true]);
        $this->app->instance(PermissionService::class, new class extends PermissionService
        {
            public function isMaster(mixed $user = null): bool
            {
                return true;
            }
        });
        $action = ['colsNomeFisico' => 'settle', 'colsNomeLogico' => 'Quitar', 'colsTipo' => 'action',
            'actionType' => 'link', 'actionValue' => '/bills/%id%/settle',
            'actionVisibleWhen' => [
                ['field' => 'status', 'condition' => 'in', 'value' => ['pending', 'partial']],
                ['field' => 'total', 'condition' => '>', 'value' => '0'],
            ],
            'actionWhenHidden' => 'disable', 'actionDisabledReason' => 'Já quitada'];
        CrudConfig::create(['model' => 'Bill', 'route' => '', 'config' => ['cols' => [$action]]]);

        $editor = Livewire::test(CrudConfigComponent::class, ['model' => 'Bill'])->call('openModal');
        $editor->call('editAction', 0);

        $this->assertSame('pending, partial', $editor->get('formDataAction._visibleRules.0.value'));
        $this->assertSame('in', $editor->get('formDataAction._visibleRules.0.condition'));
        $editor->call('addAction')->call('save');

        $saved = collect(CrudConfig::where('model', 'Bill')->latest('id')->first()->config['cols'])->firstWhere('colsTipo', 'action');
        $this->assertSame($action['actionVisibleWhen'], $saved['actionVisibleWhen']);
        $this->assertSame('disable', $saved['actionWhenHidden']);
        $this->assertSame('Já quitada', $saved['actionDisabledReason']);
    }

    #[Test]
    public function the_react_vue_editor_writes_action_visible_when_itself(): void
    {
        config(['ptah.modules.permissions' => true]);
        $this->app->instance(PermissionService::class, new class extends PermissionService
        {
            public function isMaster(mixed $user = null): bool
            {
                return true;
            }
        });
        CrudConfig::create(['model' => 'Bill', 'route' => '', 'config' => ['cols' => [
            ['colsNomeFisico' => 'id', 'colsNomeLogico' => 'Quitar', 'colsTipo' => 'action', 'actionType' => 'link', 'actionValue' => '/x/%id%',
                'actionVisibleWhen' => [['field' => 'status', 'condition' => '==', 'value' => 'pending']]],
        ]]]);
        $rules = [['field' => 'status', 'condition' => 'not in', 'value' => ['paid', 'cancelled']]];

        // Edited: the client changes actionVisibleWhen and sends the stale rows back.
        $editor = Livewire::test(CrudConfigComponent::class, ['model' => 'Bill'])->call('openModal')->call('editAction', 0)
            ->set('formDataAction.actionVisibleWhen', $rules)
            ->call('addAction');
        $this->assertSame($rules, $editor->get('formEditFields')[0]['actionVisibleWhen']);

        // New: no editor rows at all, a class.
        $editor->set('formDataAction', ['colsNomeLogico' => 'Outra', 'actionType' => 'link', 'actionValue' => '/y', 'actionVisibleWhen' => '@'.CanSettleBill::class])
            ->call('addAction');
        $this->assertSame('@'.CanSettleBill::class, $editor->get('formEditFields')[1]['actionVisibleWhen']);
        $this->assertArrayNotHasKey('_visibleOriginal', $editor->get('formEditFields')[0]);
    }

    #[Test]
    public function the_cli_wizard_reads_and_writes_the_rule_text(): void
    {
        $this->assertSame([
            ['field' => 'status', 'condition' => 'in', 'value' => ['pending', 'partial']],
            ['field' => 'total', 'condition' => '>', 'value' => '0'],
        ], ActionWizard::parseVisibleWhen('status in pending|partial; total > 0'));
        $this->assertSame('@App\\X', ActionWizard::parseVisibleWhen('@App\\X'));
        $this->assertNull(ActionWizard::parseVisibleWhen('  '));
        $this->assertSame('status in pending|partial; total > 0', ActionWizard::describeVisibleWhen(ActionWizard::parseVisibleWhen('status in pending|partial; total > 0')));
    }
}
