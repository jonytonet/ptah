<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Navbar;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Models\CrudConfig;
use Ptah\Models\Menu;
use Ptah\Models\PageObject;
use Ptah\Models\PermissionAudit;
use Ptah\Models\PtahPage;
use Ptah\Models\Role;
use Ptah\Models\RolePermission;
use Ptah\Models\UserRole;
use Ptah\Services\AI\Tools\FindMenuTool;
use Ptah\Services\Menu\MenuService;
use Ptah\Services\Permission\PermissionService;
use Ptah\Support\MenuResolver;
use Ptah\Support\PersonalMenu;
use Ptah\Support\StackBoot;
use Ptah\Tests\TestCase;

class MenuAccessUser extends Authenticatable
{
    protected $table = 'users';

    protected $guarded = [];
}

/**
 * 1.67.0: the menu hides what the signed-in user cannot open, instead of
 * showing it and letting the screen answer 403.
 *
 * The screen behind a link is found where it is enforced: an explicit
 * `permission` key on the item, the `ptah.can` / `ptah.master` middleware of the
 * route the URL resolves to, or the `permissionIdentifier` of the CrudConfig
 * whose route is the URL's path. Anything else stays — unknown is not forbidden.
 */
class MenuHidesForbiddenTest extends TestCase
{
    private const TREE = [
        ['label' => 'Painel', 'url' => '/open', 'icon' => 'bx bx-home'],
        ['label' => 'Relatórios', 'url' => '/reports', 'icon' => 'bx bx-bar-chart'],
        ['label' => 'Financeiro', 'type' => 'menuGroup', 'icon' => 'bx bx-wallet', 'children' => [
            ['label' => 'Contas a pagar', 'url' => '/payables'],
            ['label' => 'Contas a receber', 'url' => '/receivables'],
        ]],
        ['label' => 'Cadastros', 'type' => 'menuGroup', 'icon' => 'bx bx-folder', 'children' => [
            ['label' => 'Produtos', 'url' => '/products'],
        ]],
        ['label' => 'Administração', 'url' => '/admin-area', 'icon' => 'bx bx-cog'],
        ['label' => 'Site', 'url' => 'https://example.org/site'],
        ['label' => 'Ajuda', 'url' => 'mailto:help@example.org'],
        ['label' => 'Âncora', 'url' => '#'],
    ];

    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);
        $app['config']->set('auth.providers.users.model', MenuAccessUser::class);
        $app['config']->set('ptah.menu.driver', 'config');
        $app['config']->set('ptah.forge.sidebar_items', self::TREE);
        $app['config']->set('ptah.modules.permissions', true);
        $app['config']->set('ptah.permissions.driver', 'ptah');
        // The headless API routes are registered at boot.
        $app['config']->set('ptah.modules.auth', true);
        $app['config']->set('ptah.crud_api.enabled', true);
        $app['config']->set('ptah.crud_api.middleware', ['web']);
    }

    protected function defineRoutes($router): void
    {
        Route::middleware('web')->group(function (): void {
            Route::get('/open', fn () => 'open');
            Route::get('/reports', fn () => 'reports')->middleware('ptah.can:reports,read');
            Route::get('/payables', fn () => 'payables')->middleware('ptah.can:payables');
            Route::get('/receivables', fn () => 'receivables')->middleware('ptah.can:receivables,read');
            Route::get('/products', fn () => 'products');
            Route::get('/admin-area', fn () => 'admin')->middleware('ptah.master');
        });
    }

    protected function setUp(): void
    {
        parent::setUp();
        PersonalMenu::flush();

        $page = PtahPage::create(['slug' => 'main', 'name' => 'Main', 'is_active' => true]);
        foreach (['reports', 'payables', 'receivables', 'products'] as $i => $key) {
            PageObject::create([
                'page_id' => $page->id, 'section' => 'main', 'obj_key' => $key, 'obj_label' => $key,
                'obj_type' => 'page', 'obj_order' => $i, 'is_active' => true,
            ]);
        }
    }

    private function user(string ...$readable): MenuAccessUser
    {
        $u = MenuAccessUser::create(['name' => 'U', 'email' => 'u'.uniqid().'@x.com', 'password' => bcrypt('secret')]);
        $role = Role::create(['name' => 'R'.uniqid(), 'is_master' => false, 'is_active' => true]);
        UserRole::create(['user_id' => $u->getKey(), 'role_id' => $role->id, 'company_id' => null, 'is_active' => true]);
        foreach ($readable as $key) {
            RolePermission::create([
                'role_id' => $role->id, 'page_object_id' => PageObject::where('obj_key', $key)->firstOrFail()->id,
                'can_create' => false, 'can_read' => true, 'can_update' => false, 'can_delete' => false,
            ]);
        }
        $this->actingAs($u);

        return $u;
    }

    private function master(): MenuAccessUser
    {
        $u = MenuAccessUser::create(['name' => 'M', 'email' => 'm'.uniqid().'@x.com', 'password' => bcrypt('secret')]);
        $role = Role::create(['name' => 'MASTER'.uniqid(), 'is_master' => true, 'is_active' => true]);
        UserRole::create(['user_id' => $u->getKey(), 'role_id' => $role->id, 'company_id' => null, 'is_active' => true]);
        $this->actingAs($u);

        return $u;
    }

    /** @return list<string> */
    private function labels(?array $tree = null): array
    {
        return array_column(MenuResolver::flatLinks($tree), 'label');
    }

    /** @param  array<int, array<string, mixed>>  $nodes */
    private static function top(array $nodes): array
    {
        return array_column($nodes, 'label');
    }

    #[Test]
    public function a_master_sees_every_item(): void
    {
        $this->master();

        $this->assertSame(
            ['Painel', 'Relatórios', 'Contas a pagar', 'Contas a receber', 'Produtos', 'Administração', 'Site', 'Ajuda'],
            $this->labels()
        );
    }

    #[Test]
    public function a_link_whose_route_demands_a_permission_the_user_lacks_is_hidden(): void
    {
        $this->user('reports', 'payables');

        $labels = $this->labels();

        $this->assertContains('Relatórios', $labels);
        $this->assertContains('Contas a pagar', $labels);
        $this->assertNotContains('Contas a receber', $labels);
        // ptah.master: not a master, not shown.
        $this->assertNotContains('Administração', $labels);
    }

    #[Test]
    public function the_action_of_the_middleware_is_the_one_asked(): void
    {
        // A route that demands `update`: a user who only reads does not see it.
        Route::middleware('web')->get('/edit-reports', fn () => 'x')->middleware('ptah.can:reports,update');
        $this->user('reports');

        $tree = [['label' => 'Editar', 'url' => '/edit-reports'], ['label' => 'Ver', 'url' => '/reports']];

        $this->assertSame(['Ver'], $this->labels($tree));
    }

    #[Test]
    public function a_group_left_without_visible_children_disappears_and_one_with_some_stays(): void
    {
        $this->user('payables');

        $tree = MenuResolver::tree();
        $byLabel = array_column($tree, null, 'label');

        $this->assertArrayHasKey('Financeiro', $byLabel);
        $this->assertSame(['Contas a pagar'], self::top($byLabel['Financeiro']['children']));

        $this->user();   // nothing readable
        $this->assertNotContains('Financeiro', self::top(MenuResolver::tree()));
    }

    #[Test]
    public function links_nobody_can_map_to_a_permission_external_urls_and_anchors_stay(): void
    {
        $this->user();

        $labels = $this->labels();

        $this->assertContains('Painel', $labels);     // route without a lock
        $this->assertContains('Site', $labels);       // another host
        $this->assertContains('Ajuda', $labels);      // mailto:
        $this->assertContains('Produtos', $labels);   // route without a lock, no CrudConfig
        $this->assertContains('Âncora', self::top(MenuResolver::tree()));
        // A URL that resolves to no route at all is unknown, not forbidden.
        $this->assertSame(['Fantasma'], $this->labels([['label' => 'Fantasma', 'url' => '/does-not-exist']]));
    }

    #[Test]
    public function a_crud_config_permission_identifier_guards_the_link_of_its_route(): void
    {
        CrudConfig::create(['model' => 'Product', 'route' => 'products', 'config' => [
            'permissions' => ['permissionIdentifier' => 'products'],
        ]]);

        $this->user();
        $this->assertNotContains('Produtos', $this->labels());
        // Cadastros held only that link.
        $this->assertNotContains('Cadastros', self::top(MenuResolver::tree()));

        $this->user('products');
        $this->assertContains('Produtos', $this->labels());
    }

    #[Test]
    public function a_screen_is_hidden_only_when_the_user_reads_none_of_the_configs_on_its_route(): void
    {
        // Two configs on one route (a leftover from a screen no longer on the page).
        CrudConfig::create(['model' => 'A', 'route' => 'products', 'config' => ['permissions' => ['permissionIdentifier' => 'reports']]]);
        CrudConfig::create(['model' => 'B', 'route' => 'products', 'config' => ['permissions' => ['permissionIdentifier' => 'products']]]);

        $this->user('reports');

        $this->assertContains('Produtos', $this->labels());
    }

    #[Test]
    public function an_explicit_permission_key_wins_and_takes_an_action(): void
    {
        $this->user('reports');

        $tree = [
            ['label' => 'Com', 'url' => '/open', 'permission' => 'reports'],
            ['label' => 'Sem', 'url' => '/open', 'permission' => 'payables'],
            ['label' => 'Acao', 'url' => '/open', 'permission' => 'reports,update'],
            // The route says reports/read, which the user has; the item says otherwise.
            ['label' => 'Vence a rota', 'url' => '/reports', 'permission' => 'payables'],
            ['label' => 'Grupo', 'type' => 'menuGroup', 'permission' => 'payables', 'children' => [['label' => 'Filha', 'url' => '/open']]],
        ];

        $this->assertSame(['Com'], $this->labels($tree));
        $this->assertSame(['Com'], self::top(MenuResolver::tree($tree)));
    }

    #[Test]
    public function with_the_permissions_module_off_the_menu_is_unchanged(): void
    {
        config(['ptah.modules.permissions' => false]);
        $this->user();

        $this->assertCount(8, $this->labels());
    }

    #[Test]
    public function a_guest_gets_the_menu_unchanged(): void
    {
        $this->assertCount(8, $this->labels());
    }

    #[Test]
    public function the_gate_driver_asks_the_gate_the_screens_use(): void
    {
        config(['ptah.permissions.driver' => 'gate', 'ptah.modules.permissions' => false]);
        CrudConfig::create(['model' => 'Product', 'route' => 'products', 'config' => [
            'permissions' => ['permissionIdentifier' => 'products'],
        ]]);
        $this->user();

        Gate::define('products.read', fn () => false);
        $this->assertNotContains('Produtos', $this->labels());

        Gate::define('products.read', fn () => true);
        $this->assertContains('Produtos', $this->labels());

        // ptah.can is ptah's ACL: it means nothing under the gate driver.
        $this->assertContains('Relatórios', $this->labels());
    }

    #[Test]
    public function the_gate_ability_pattern_is_honoured(): void
    {
        config(['ptah.permissions.driver' => 'gate', 'ptah.permissions.gate_ability' => '{action} {identifier}']);
        $this->user();
        Gate::define('read reports', fn () => false);
        Gate::define('read other', fn () => true);

        $tree = [['label' => 'R', 'url' => '/open', 'permission' => 'reports'], ['label' => 'O', 'url' => '/open', 'permission' => 'other']];

        $this->assertSame(['O'], $this->labels($tree));
    }

    #[Test]
    public function the_react_vue_payload_and_the_api_endpoint_are_filtered(): void
    {
        $this->user('payables');

        $boot = StackBoot::menu();
        $this->assertNotContains('Relatórios', self::top($boot['data']));
        $this->assertNotContains('Relatórios', array_column($boot['flat'], 'label'));
        $this->assertContains('Contas a pagar', array_column($boot['flat'], 'label'));

        $json = $this->getJson('/ptah/api/menu')->assertOk()->json();
        $this->assertNotContains('Relatórios', array_column($json['flat'], 'label'));
        $this->assertNotContains('Administração', self::top($json['data']));
        $this->assertContains('Painel', self::top($json['data']));
    }

    #[Test]
    public function the_jump_box_and_find_menu_do_not_point_to_screens_the_user_cannot_open(): void
    {
        $this->user('payables');

        $this->assertSame([], MenuResolver::search('relatorios'));
        $this->assertCount(1, MenuResolver::search('pagar'));

        $tool = new FindMenuTool;
        $this->assertSame(0, $tool->execute(['query' => 'relatorios'])['found']);
        $this->assertSame(1, $tool->execute(['query' => 'pagar'])['found']);
        $listed = array_column($tool->execute([])['results'], 'screen');
        $this->assertContains('Contas a pagar', $listed);
        $this->assertNotContains('Contas a receber', $listed);
    }

    #[Test]
    public function the_sidebar_does_not_draw_what_the_user_cannot_open(): void
    {
        $this->user('payables');
        $this->get('/open');

        $html = (string) $this->blade('<x-forge-sidebar appName="Test" />');

        $this->assertStringContainsString('Contas a pagar', $html);
        $this->assertStringNotContainsString('Relatórios', $html);
        $this->assertStringNotContainsString('Contas a receber', $html);
    }

    #[Test]
    public function the_database_menu_is_filtered_per_user_while_the_shared_tree_and_the_admin_stay_whole(): void
    {
        config(['ptah.menu.driver' => 'database', 'ptah.modules.menu' => true]);
        Menu::create(['text' => 'Relatórios', 'url' => '/reports', 'icon' => 'bx bx-circle', 'type' => 'menuLink', 'target' => '_self', 'link_order' => 1, 'is_active' => true]);
        Menu::create(['text' => 'Contas a pagar', 'url' => '/payables', 'icon' => 'bx bx-circle', 'type' => 'menuLink', 'target' => '_self', 'link_order' => 2, 'is_active' => true]);
        app(MenuService::class)->clearCache();

        $this->user('payables');
        $restricted = $this->labels();
        $this->assertNotContains('Relatórios', $restricted);
        $this->assertContains('Contas a pagar', $restricted);

        // The cached tree was not filtered for the next person.
        $this->master();
        $this->assertContains('Relatórios', $this->labels());

        $this->assertSame(['Relatórios', 'Contas a pagar'], self::top(app(MenuService::class)->getTree()));
        $this->assertCount(2, app(MenuService::class)->allForAdmin());
    }

    #[Test]
    public function a_favorite_of_a_link_the_user_can_no_longer_open_is_dropped(): void
    {
        config(['ptah.menu.personal' => true]);
        $u = $this->user('payables');

        $this->putJson('/ptah/menu/personal', ['favorites' => ['l:u:/payables']])->assertOk();
        PersonalMenu::flush();
        $this->assertCount(1, MenuResolver::personal()['favorites']);

        // The grant is revoked: the layer still names the link, the menu no longer has it.
        RolePermission::query()->update(['can_read' => false]);
        app(PermissionService::class)->clearCache($u);
        PersonalMenu::flush();

        $this->assertSame([], MenuResolver::personal()['favorites']);

        // And a favorite of a forbidden link cannot be saved in the first place.
        $saved = $this->putJson('/ptah/menu/personal', ['favorites' => ['l:u:/reports']])->assertOk()->json('data');
        $this->assertSame([], $saved['favorites']);
    }

    #[Test]
    public function filtering_the_menu_writes_no_audit_rows(): void
    {
        config(['ptah.permissions.audit' => true, 'ptah.permissions.audit_denied' => true, 'ptah.permissions.audit_master' => true]);
        $this->user('reports');

        $this->labels();
        $this->master();
        $this->labels();

        $this->assertSame(0, PermissionAudit::query()->count());
    }

    #[Test]
    public function a_failure_while_deciding_leaves_the_menu_whole(): void
    {
        $this->user();
        $this->app->instance(PermissionService::class, new class extends PermissionService
        {
            public function isMaster(mixed $user = null): bool
            {
                throw new \RuntimeException('tables are not there');
            }
        });
        $this->withoutExceptionHandling();

        $this->assertCount(8, $this->labels());
    }
}
