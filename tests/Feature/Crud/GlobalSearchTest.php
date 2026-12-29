<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Crud;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Crud\CrudScreen;
use Ptah\Models\CrudConfig;
use Ptah\PtahServiceProvider;
use Ptah\Support\StackBoot;
use Ptah\Tests\TestCase;

class GlobalSearchStub extends Model
{
    protected $table = 'items';

    protected $guarded = [];
}

class GlobalSearchUser extends Authenticatable
{
    protected $table = 'users';

    protected $guarded = [];
}

/** 1.73.0: the search of the top bar (Ctrl+K). */
class GlobalSearchTest extends TestCase
{
    public function test_the_switch_reaches_a_config_published_before_it(): void
    {
        $this->assertContains('global_search', PtahServiceProvider::FILLED_NESTED_CONFIG['forge']);
    }

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('ptah.forge.global_search', true);
        CrudConfig::create(['model' => GlobalSearchStub::class, 'route' => '', 'config' => [
            'crud' => GlobalSearchStub::class,
            'displayName' => 'Products',
            'cols' => [
                ['colsNomeFisico' => 'id', 'colsNomeLogico' => 'ID', 'colsTipo' => 'number', 'colsGravar' => false],
                ['colsNomeFisico' => 'name', 'colsNomeLogico' => 'Name', 'colsTipo' => 'text', 'colsGravar' => true],
                ['colsNomeFisico' => 'status', 'colsNomeLogico' => 'Status', 'colsTipo' => 'text', 'colsGravar' => true, 'colsRenderer' => 'badge'],
            ],
            'permissions' => [],
        ]]);
        GlobalSearchStub::create(['name' => 'Bolt <M8> & nut', 'status' => 'active']);
        foreach (range(1, 7) as $n) {
            GlobalSearchStub::create(['name' => "Screw {$n}", 'status' => 'archived']);
        }
    }

    private function signIn(): void
    {
        $this->actingAs(GlobalSearchUser::create(['name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'x']));
    }

    /** @return array<int, mixed> */
    private function find(string $term): array
    {
        return $this->getJson('/ptah/search?'.http_build_query(['q' => $term]))->assertOk()->json('data');
    }

    #[Test]
    public function it_finds_the_records_of_the_screens_that_opt_in(): void
    {
        $this->signIn();
        CrudScreen::register('hidden-products', GlobalSearchStub::class);
        $this->assertSame([], $this->find('bolt'));

        CrudScreen::register('products', GlobalSearchStub::class)->globalSearch();
        $this->assertSame([[
            'screen' => 'products', 'title' => 'Products', 'url' => url('products'),
            'items' => [['id' => 1, 'title' => 'Bolt <M8> & nut', 'detail' => 'active', 'url' => url('products').'?f[id]=1']],
        ]], $this->find(' bolt '));

        $this->assertSame([8, 7, 6, 5, 4], array_column($this->find('screw')[0]['items'], 'id'));
        $this->assertSame([], $this->find('b'));
        $this->assertSame([], $this->find('nothing like it'));
        $this->getJson('/ptah/search?q[]=bolt')->assertOk()->assertExactJson(['data' => []]);
    }

    #[Test]
    public function the_locks_and_the_gate_of_the_screen_hold(): void
    {
        $this->signIn();
        CrudScreen::register('active', GlobalSearchStub::class)->lockedFilters(['status' => 'active'])->globalSearch('/shop/active/');
        CrudScreen::register('closed', GlobalSearchStub::class)->authorize(fn (Request $request): bool => false)->globalSearch();

        $this->assertSame([], $this->find('screw'));
        $found = $this->find('bolt');
        $this->assertSame(['active'], array_column($found, 'screen'));
        $this->assertSame(url('shop/active'), $found[0]['url']);
    }

    #[Test]
    public function a_broken_screen_does_not_take_the_others_with_it(): void
    {
        $this->signIn();
        CrudScreen::register('broken', GlobalSearchStub::class)->lockedFilters(['no_such_column' => 1])->globalSearch();
        CrudScreen::register('products', GlobalSearchStub::class)->globalSearch();

        $this->assertSame(['products'], array_column($this->find('bolt'), 'screen'));
    }

    #[Test]
    public function off_or_signed_out_there_is_none(): void
    {
        $this->getJson('/ptah/search?q=bolt')->assertUnauthorized();
        $this->signIn();
        $this->assertSame(['url' => '/ptah/search'], StackBoot::menu()['search']);
        $this->assertStringContainsString("dispatch('ptah-search')", (string) $this->blade('<x-forge-navbar />'));

        config()->set('ptah.forge.global_search', false);
        $this->getJson('/ptah/search?q=bolt')->assertNotFound();
        $this->assertArrayNotHasKey('search', StackBoot::menu());
        $this->assertStringNotContainsString('ptah-search', (string) $this->blade('<x-forge-navbar />'));
    }

    #[Test]
    public function the_layout_has_the_dialog(): void
    {
        $this->signIn();

        $this->blade('<x-forge-dashboard-layout>x</x-forge-dashboard-layout>')->assertSee('ptah-search-list', false)->assertSee('Search screens and records');
    }
}
