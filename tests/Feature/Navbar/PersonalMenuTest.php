<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Navbar;

use Illuminate\Foundation\Auth\User as Authenticatable;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Models\UserPreference;
use Ptah\PtahServiceProvider;
use Ptah\Support\MenuResolver;
use Ptah\Support\PersonalMenu;
use Ptah\Support\StackBoot;
use Ptah\Tests\TestCase;

class PersonalMenuUser extends Authenticatable
{
    protected $table = 'users';

    protected $guarded = [];
}

/**
 * 1.65.0: each user orders their own menu — siblings only, favorites and
 * personal folders — as a layer over the shared menu, never a copy of it.
 */
class PersonalMenuTest extends TestCase
{
    private const TREE = [
        ['label' => 'Painel', 'url' => '/dashboard', 'icon' => 'bx bx-home'],
        ['label' => 'Financeiro', 'icon' => 'bx bx-wallet', 'type' => 'menuGroup', 'children' => [
            ['label' => 'Contas a pagar', 'url' => '/payable'],
            ['label' => 'Contas a receber', 'url' => '/receivable'],
            ['label' => 'Bancos', 'url' => '/bank'],
        ]],
        ['label' => 'Vendas', 'icon' => 'bx bx-cart', 'type' => 'menuGroup', 'children' => [
            ['label' => 'Pedidos', 'url' => '/order'],
            ['label' => 'Comissões', 'url' => '/commission'],
        ]],
    ];

    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);
        $app['config']->set('auth.providers.users.model', PersonalMenuUser::class);
        $app['config']->set('ptah.menu.driver', 'config');
        $app['config']->set('ptah.forge.sidebar_items', self::TREE);
        $app['config']->set('ptah.menu.personal', true);
    }

    protected function setUp(): void
    {
        parent::setUp();
        PersonalMenu::flush();
    }

    private function login(): PersonalMenuUser
    {
        $u = PersonalMenuUser::create(['name' => 'A', 'email' => 'a'.uniqid().'@x.com', 'password' => bcrypt('secret')]);
        $this->actingAs($u);
        PersonalMenu::flush();

        return $u;
    }

    /** @param  array<int, array<string, mixed>>  $nodes */
    private static function labels(array $nodes): array
    {
        return array_map(static fn (array $n) => $n['label'], $nodes);
    }

    #[Test]
    public function without_a_layer_the_menu_is_the_default_one_and_nothing_is_saved(): void
    {
        $this->login();
        $mine = MenuResolver::personal();

        $this->assertTrue($mine['personal']);
        $this->assertSame(['Painel', 'Financeiro', 'Vendas'], self::labels($mine['tree']));
        $this->assertSame([], $mine['favorites']);
        $this->assertSame('u:/payable', $mine['tree'][1]['children'][0]['ptah_key']);
    }

    #[Test]
    public function the_saved_order_reorders_siblings_and_favorites_and_folders_come_resolved(): void
    {
        $u = $this->login();

        $this->putJson('/ptah/menu/personal', [
            'order' => ['_root' => ['g:Vendas', 'g:Financeiro', 'u:/dashboard'], 'g:Financeiro' => ['u:/bank', 'u:/payable']],
            'favorites' => ['l:u:/order', 'f:p1'],
            'folders' => ['p1' => ['name' => 'Fechamento', 'items' => ['u:/payable', 'u:/receivable']]],
        ])->assertOk()->assertJsonPath('data.favorites', ['l:u:/order', 'f:p1']);

        $this->assertNotNull(UserPreference::get($u->getKey(), PersonalMenu::PREFERENCE));
        PersonalMenu::flush();
        $mine = MenuResolver::personal();

        $this->assertSame(['Vendas', 'Financeiro', 'Painel'], self::labels($mine['tree']));
        // Receber was not in the saved order: it comes after, where it was.
        $this->assertSame(['Bancos', 'Contas a pagar', 'Contas a receber'], self::labels($mine['tree'][1]['children']));
        $this->assertSame('link', $mine['favorites'][0]['type']);
        $this->assertSame('Pedidos', $mine['favorites'][0]['node']['label']);
        $this->assertSame('Fechamento', $mine['favorites'][1]['name']);
        $this->assertSame(['Contas a pagar', 'Contas a receber'], self::labels($mine['favorites'][1]['items']));
    }

    #[Test]
    public function an_item_never_leaves_its_group_and_unknown_keys_are_dropped(): void
    {
        $this->login();

        $saved = $this->putJson('/ptah/menu/personal', [
            // Pedidos (Vendas) sent into Financeiro, and keys the menu does not have.
            'order' => ['g:Financeiro' => ['u:/order', 'u:/bank'], 'g:Nada' => ['u:/x']],
            'favorites' => ['l:u:/nao-existe', 'l:javascript:alert(1)', 'f:missing', 'x:bad'],
            'folders' => ['../evil' => ['name' => 'x', 'items' => []]],
        ])->assertOk()->json('data');

        $this->assertSame(['g:Financeiro' => ['u:/bank']], $saved['order']);
        $this->assertSame([], $saved['favorites']);
        $this->assertSame([], $saved['folders']);
    }

    #[Test]
    public function an_empty_layer_removes_the_preference_back_to_the_default(): void
    {
        $u = $this->login();
        $this->putJson('/ptah/menu/personal', ['favorites' => ['l:u:/order']])->assertOk();
        $this->assertNotNull(UserPreference::get($u->getKey(), PersonalMenu::PREFERENCE));

        $this->putJson('/ptah/menu/personal', [])->assertOk();
        $this->assertNull(UserPreference::get($u->getKey(), PersonalMenu::PREFERENCE));
    }

    #[Test]
    public function a_folder_name_is_plain_text_and_short(): void
    {
        $this->login();
        $saved = $this->putJson('/ptah/menu/personal', [
            'favorites' => ['f:p1'],
            'folders' => ['p1' => ['name' => '<b>'.str_repeat('a', 80).'</b>', 'items' => ['u:/order']]],
        ])->json('data');

        $this->assertSame(str_repeat('a', 40), $saved['folders']['p1']['name']);
    }

    #[Test]
    public function what_the_admin_removes_disappears_and_what_they_add_comes_after_the_saved_order(): void
    {
        $this->login();
        $this->putJson('/ptah/menu/personal', [
            'order' => ['g:Vendas' => ['u:/commission', 'u:/order']],
            'favorites' => ['l:u:/commission'],
        ])->assertOk();

        $tree = self::TREE;
        $tree[2]['children'] = [['label' => 'Pedidos', 'url' => '/order'], ['label' => 'Metas', 'url' => '/goal']];
        config()->set('ptah.forge.sidebar_items', $tree);
        PersonalMenu::flush();
        $mine = MenuResolver::personal();

        $this->assertSame(['Pedidos', 'Metas'], self::labels($mine['tree'][2]['children']));
        $this->assertSame([], $mine['favorites'], 'A favorite the menu no longer has is dropped.');
    }

    #[Test]
    public function the_layers_are_per_user(): void
    {
        $this->login();
        $this->putJson('/ptah/menu/personal', ['favorites' => ['l:u:/order']])->assertOk();

        $this->login();
        $this->assertSame([], MenuResolver::personal()['favorites']);
    }

    #[Test]
    public function switched_off_or_signed_out_there_is_no_layer_and_no_route(): void
    {
        $this->assertFalse(MenuResolver::personal()['personal']);
        $this->putJson('/ptah/menu/personal', [])->assertUnauthorized();

        config()->set('ptah.menu.personal', false);
        $this->login();
        $this->assertFalse(MenuResolver::personal()['personal']);
        $this->putJson('/ptah/menu/personal', ['favorites' => ['l:u:/order']])->assertNotFound();
    }

    #[Test]
    public function the_react_and_vue_payload_carries_the_order_the_favorites_and_the_save_url(): void
    {
        $this->login();
        $this->putJson('/ptah/menu/personal', ['order' => ['_root' => ['g:Vendas']], 'favorites' => ['l:u:/order']])->assertOk();
        PersonalMenu::flush();

        $menu = StackBoot::menu();
        $this->assertSame('Vendas', $menu['data'][0]['label']);
        $this->assertTrue($menu['personal']['enabled']);
        $this->assertSame('/ptah/menu/personal', $menu['personal']['url']);
        $this->assertSame('Pedidos', $menu['personal']['favorites'][0]['node']['label']);
        $this->assertSame(['l:u:/order'], $menu['personal']['layer']['favorites']);
    }

    #[Test]
    public function the_livewire_sidebar_draws_the_users_order_their_favorites_and_the_tools(): void
    {
        $this->login();
        $this->putJson('/ptah/menu/personal', [
            'order' => ['_root' => ['g:Vendas', 'g:Financeiro', 'u:/dashboard']],
            'favorites' => ['l:u:/order', 'f:p1'],
            'folders' => ['p1' => ['name' => 'Fechamento', 'items' => ['u:/bank']]],
        ])->assertOk();
        PersonalMenu::flush();

        $html = (string) $this->blade('<x-forge-sidebar appName="Test" />');

        $this->assertTrue(strpos($html, 'data-mp-key="g:Vendas"') < strpos($html, 'data-mp-key="g:Financeiro"'), 'Vendas comes first.');
        $this->assertStringContainsString('data-mp-list="_root"', $html);
        $this->assertStringContainsString('data-mp-list="g:Financeiro"', $html);
        // The server copy of the favorites: no jump when the page loads.
        $this->assertStringContainsString('Fechamento', $html);
        $this->assertMatchesRegularExpression('#ptah-mp-favs" x-show="false">.*href="/order"#s', $html);
        $this->assertStringContainsString('ptah-mp-grip', $html);
        $this->assertStringContainsString(__('ptah::ui.menu_personal_organize'), $html);
    }

    #[Test]
    public function it_is_off_until_the_project_turns_it_on(): void
    {
        $config = require __DIR__.'/../../../config/ptah.php';

        $this->assertFalse($config['menu']['personal']);
    }

    #[Test]
    public function the_env_switch_reaches_a_config_published_before_the_key_existed(): void
    {
        config(['ptah.menu' => ['driver' => 'config']]);
        putenv('PTAH_MENU_PERSONAL=true');
        $_ENV['PTAH_MENU_PERSONAL'] = $_SERVER['PTAH_MENU_PERSONAL'] = 'true';

        try {
            $provider = new PtahServiceProvider($this->app);
            (fn () => $this->fillMissingNestedConfig('menu', ['personal']))->call($provider);
        } finally {
            putenv('PTAH_MENU_PERSONAL');
            unset($_ENV['PTAH_MENU_PERSONAL'], $_SERVER['PTAH_MENU_PERSONAL']);
        }

        $this->assertTrue(config('ptah.menu.personal'));
        $source = (string) file_get_contents(dirname(__DIR__, 3).'/src/PtahServiceProvider.php');
        // The provider fills every key of FILLED_NESTED_CONFIG (1.66.0: one list).
        $this->assertStringContainsString('foreach (self::FILLED_NESTED_CONFIG as $block => $keys)', $source);
        $this->assertContains('personal', PtahServiceProvider::FILLED_NESTED_CONFIG['menu']);
    }

    #[Test]
    public function the_organize_button_waits_behind_the_arrow(): void
    {
        $this->login();
        $html = (string) $this->blade('<x-forge-sidebar appName="Test" />');

        $this->assertStringContainsString('aria-controls="ptah-mp-organize"', $html);
        $this->assertMatchesRegularExpression('#id="ptah-mp-organize"\s+x-show="!iconOnly\(\) && \(mpMore \|\| mpOrg\)" x-cloak#', $html);
    }

    #[Test]
    public function switched_off_the_sidebar_has_no_trace_of_it(): void
    {
        config()->set('ptah.menu.personal', false);
        $this->login();

        $html = (string) $this->blade('<x-forge-sidebar appName="Test" />');

        $this->assertStringNotContainsString('data-mp-key', $html);
        $this->assertStringNotContainsString('ptah-mp-grip', $html);
        $this->assertStringNotContainsString(__('ptah::ui.menu_personal_organize'), $html);
    }
}
