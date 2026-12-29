<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Crud;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Crud\CrudScreen;
use Ptah\Livewire\BaseCrud\BaseCrud;
use Ptah\Models\CrudConfig;
use Ptah\Tests\TestCase;

class RelationLinkStub extends Model
{
    protected $table = 'items';

    protected $guarded = [];

    public function category(): BelongsTo
    {
        return $this->belongsTo(self::class, 'category_id');
    }
}

class RelationLinkUser extends Authenticatable
{
    protected $table = 'users';

    protected $guarded = [];
}

/** 1.73.0: `colsRelacaoLink`, the text of a relation as a link to its screen. */
class CrudRelationLinkTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);
        $app['config']->set('ptah.crud_api.enabled', true);
        $app['config']->set('ptah.crud_api.middleware', ['web']);
    }

    /** @param  array<string, mixed>  $column */
    private function screen(array $column = []): RelationLinkStub
    {
        CrudConfig::create(['model' => RelationLinkStub::class, 'route' => '', 'config' => [
            'crud' => RelationLinkStub::class,
            'cols' => [
                ['colsNomeFisico' => 'id', 'colsNomeLogico' => 'ID', 'colsTipo' => 'number', 'colsGravar' => false],
                ['colsNomeFisico' => 'name', 'colsNomeLogico' => 'Name', 'colsTipo' => 'text', 'colsGravar' => true],
                $column + ['colsNomeFisico' => 'category_id', 'colsNomeLogico' => 'Category', 'colsTipo' => 'number', 'colsGravar' => true,
                    'colsRelacao' => 'category', 'colsRelacaoExibe' => 'name', 'colsRelacaoLink' => 'categories'],
            ],
            'permissions' => [],
        ]]);
        $parent = RelationLinkStub::create(['name' => 'Tools & <b>more</b>', 'status' => 'active']);
        RelationLinkStub::create(['name' => 'Bolt', 'status' => 'active', 'category_id' => $parent->id]);

        return $parent;
    }

    #[Test]
    public function the_text_opens_the_screen_on_that_record(): void
    {
        $parent = $this->screen();

        Livewire::test(BaseCrud::class, ['model' => RelationLinkStub::class])
            ->assertSeeHtml('href="'.url('categories').'?f[id]='.$parent->id.'"')
            ->assertSeeHtml('>Tools &amp; &lt;b&gt;more&lt;/b&gt;</a>');
    }

    #[Test]
    public function the_api_sends_the_same_link_and_a_record_without_a_relation_none(): void
    {
        $parent = $this->screen();
        CrudScreen::register('relation-items', RelationLinkStub::class);

        $rows = collect($this->getJson('/ptah/api/crud/relation-items')->assertOk()->json('data'))->keyBy('id');
        $this->assertStringContainsString('?f[id]='.$parent->id.'"', $rows[$parent->id + 1]['cells']['category_id']['html']);
        $this->assertStringNotContainsString('<a ', $rows[$parent->id]['cells']['category_id']['html']);
    }

    #[Test]
    public function without_permission_on_that_screen_it_stays_text(): void
    {
        $this->screen();
        CrudConfig::create(['model' => 'Category', 'route' => 'categories', 'config' => ['permissions' => ['permissionIdentifier' => 'categories.view']]]);
        config()->set('ptah.permissions.driver', 'gate');
        $allowed = false;
        Gate::before(function () use (&$allowed) {
            return $allowed;
        });
        $this->actingAs(RelationLinkUser::create(['name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'x']));

        Livewire::test(BaseCrud::class, ['model' => RelationLinkStub::class])->assertDontSeeHtml('ptah-rel-link')->assertSee('Tools');
        $this->app->forgetScopedInstances();
        $allowed = true;
        Livewire::test(BaseCrud::class, ['model' => RelationLinkStub::class])->assertSeeHtml('ptah-rel-link');
    }

    /** @return array<string, array{string}> */
    public static function otherAddresses(): array
    {
        return ['script' => ['javascript:alert(1)'], 'host' => ['//evil.test/x'], 'full url' => ['https://evil.test'], 'quote' => ['x" onclick="y'], 'empty' => [' ']];
    }

    #[Test]
    #[DataProvider('otherAddresses')]
    public function only_a_page_of_the_application_is_linked(string $target): void
    {
        $this->screen(['colsRelacaoLink' => $target]);

        $html = Livewire::test(BaseCrud::class, ['model' => RelationLinkStub::class])->html();
        preg_match_all('/<a [^>]*class="ptah-rel-link"[^>]*>/', $html, $links);
        foreach ($links[0] as $link) {
            $this->assertStringStartsWith('<a href="'.url('/').'/', $link);
        }
        $this->assertStringNotContainsString('onclick="y', $html);
    }

    #[Test]
    public function the_link_filters_the_screen_it_opens(): void
    {
        $parent = $this->screen();

        Livewire::withQueryParams(['f' => ['id' => (string) $parent->id]])
            ->test(BaseCrud::class, ['model' => RelationLinkStub::class])
            ->assertSee('Tools')
            ->assertDontSee('Bolt');
    }
}
