<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Crud;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Crud\CrudScreen;
use Ptah\Exceptions\ConfigValidationException;
use Ptah\Livewire\BaseCrud\BaseCrud;
use Ptah\Models\CrudConfig;
use Ptah\Models\RecordHistory;
use Ptah\Services\Validation\ConfigSchemaValidator;
use Ptah\Support\ExportCell;
use Ptah\Support\ManyToMany;
use Ptah\Tests\TestCase;
use Ptah\Traits\RecordsHistory;

class LinkTagStub extends Model
{
    use SoftDeletes;

    public $timestamps = false;

    protected $table = 'link_tags';

    protected $guarded = [];
}

class LinkItemStub extends Model
{
    use RecordsHistory;

    protected $table = 'items';

    protected $guarded = [];

    /** @return BelongsToMany<LinkTagStub, $this> */
    public function labels(): BelongsToMany
    {
        return $this->belongsToMany(LinkTagStub::class, 'item_tag', 'item_id', 'tag_id');
    }
}

/** 1.73.0: `colsTipo: manytomany`. */
class CrudManyToManyTest extends TestCase
{
    private const PIVOT = ['colsPivotTable' => 'item_tag', 'colsPivotForeign' => 'item_id', 'colsPivotRelated' => 'tag_id'];

    private const URL = '/ptah/api/crud/linked-items';

    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);
        $app['config']->set('ptah.crud_api.enabled', true);
        $app['config']->set('ptah.crud_api.middleware', ['web']);
    }

    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('link_tags', static function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->unsignedBigInteger('company_id')->nullable();
            $table->softDeletes();
        });
        Schema::create('item_tag', static function (Blueprint $table): void {
            $table->unsignedBigInteger('item_id');
            $table->unsignedBigInteger('tag_id');
            $table->timestamps();
            $table->unique(['item_id', 'tag_id']);
        });
        foreach (['Red', 'blue', 'Green', 'Gray', 'Pink', 'Teal', 'Gold <b>'] as $name) {
            LinkTagStub::create(['name' => $name]);
        }
    }

    /** @return array<string, mixed> */
    private static function col(array $extra = []): array
    {
        return $extra + self::PIVOT + ['colsNomeFisico' => 'tags', 'colsNomeLogico' => 'Tags', 'colsTipo' => 'manytomany', 'colsGravar' => true, 'colsIsFilterable' => true,
            'colsFilterMultiple' => true, 'colsSDModel' => LinkTagStub::class, 'colsSDLabel' => 'name'];
    }

    private function screen(array $extra = [], array $config = []): void
    {
        CrudConfig::create(['model' => LinkItemStub::class, 'route' => '', 'config' => $config + [
            'crud' => LinkItemStub::class,
            'cols' => [
                ['colsNomeFisico' => 'id', 'colsNomeLogico' => 'ID', 'colsTipo' => 'number', 'colsGravar' => false],
                ['colsNomeFisico' => 'name', 'colsNomeLogico' => 'Name', 'colsTipo' => 'text', 'colsGravar' => true, 'colsRequired' => true],
                self::col($extra),
            ],
        ]]);
        CrudScreen::register('linked-items', LinkItemStub::class);
    }

    /** @return list<int> */
    private function links(int $item): array
    {
        return DB::table('item_tag')->where('item_id', $item)->orderBy('tag_id')->pluck('tag_id')->map(intval(...))->all();
    }

    private function item(string $name, int ...$tags): int
    {
        $id = (int) LinkItemStub::create(['name' => $name])->id;
        foreach ($tags as $tag) {
            DB::table('item_tag')->insert(['item_id' => $id, 'tag_id' => $tag]);
        }

        return $id;
    }

    #[Test]
    public function the_form_links_and_the_list_shows_the_links(): void
    {
        $this->screen();
        $form = Livewire::test(BaseCrud::class, ['model' => LinkItemStub::class])
            ->call('openCreate')
            ->assertSeeHtml('data-ptah-links="tags"')
            ->call('openDropdown', 'tags')
            ->assertCount('sdResults.tags', 7)
            ->call('searchDropdown', 'tags', 're')
            ->assertCount('sdResults.tags', 2)
            ->set('formData.name', 'A')
            ->set('formData.tags', [['value' => '1', 'label' => '<i>forged</i>'], ['value' => '2', 'label' => 'x'], ['value' => '2', 'label' => 'twice']])
            ->call('save')
            ->assertSet('formErrors', [])
            ->assertSeeHtml('<span class="ptah-tags"><span class="ptah-tag">blue</span><span class="ptah-tag">Red</span></span>')
            ->assertDontSeeHtml('forged');
        $id = (int) LinkItemStub::sole()->id;
        $this->assertSame([1, 2], $this->links($id));
        $this->assertNotNull(DB::table('item_tag')->value('created_at'));

        // A link whose record is in the trash is not on the form, and stays.
        LinkTagStub::find(1)->delete();
        $form->call('openEdit', $id)
            ->assertSet('formData.tags', [['value' => '2', 'label' => 'blue']])
            ->set('formData.tags', [['value' => '3', 'label' => 'Green'], ['value' => '7', 'label' => '']])
            ->call('save')->assertSet('formErrors', [])
            ->assertSeeHtml('Gold &lt;b&gt;');
        $this->assertSame([1, 3, 7], $this->links($id));

        $form->call('duplicateRecord', $id)->assertSet('formData.tags', [['value' => '7', 'label' => 'Gold <b>'], ['value' => '3', 'label' => 'Green']])
            ->call('save')->assertSet('formErrors', []);
        $this->assertSame([3, 7], $this->links($id + 1));

        $form->call('openEdit', $id)->set('formData.tags', [])->call('save')->assertSet('formErrors', []);
        $this->assertSame([1], $this->links($id));
    }

    #[Test]
    public function only_an_option_of_the_field_can_be_linked(): void
    {
        $this->screen(['colsRequired' => true, 'colsSDFilters' => '[{"field":"id","op":"<","value":7}]']);
        $id = $this->item('A', 7);

        $this->putJson(self::URL.'/'.$id, ['data' => ['tags' => []]])->assertStatus(422)->assertJsonPath('errors.tags', 'Tags is required.');
        $this->putJson(self::URL.'/'.$id, ['data' => ['tags' => [7, 1]]])->assertOk();
        $this->assertSame([1, 7], $this->links($id), 'a link that it already had stays valid');
        $this->putJson(self::URL.'/'.$id, ['data' => ['tags' => [1]]])->assertOk();
        $this->putJson(self::URL.'/'.$id, ['data' => ['tags' => [1, 7]]])->assertStatus(422)->assertJsonPath('errors.tags', 'Choose an option from the list.');
        $this->putJson(self::URL.'/'.$id, ['data' => ['tags' => [1, 999]]])->assertStatus(422);
        $this->putJson(self::URL.'/'.$id, ['data' => ['name' => 'B']])->assertOk();
        $this->assertSame([1], $this->links($id), 'a field that was not sent does not change');
    }

    #[Test]
    public function a_link_that_the_database_refuses_undoes_the_record(): void
    {
        $this->screen();
        DB::statement('CREATE TRIGGER refuse BEFORE INSERT ON item_tag BEGIN SELECT RAISE(ABORT, "no"); END');
        $this->postJson(self::URL, ['data' => ['name' => 'A', 'tags' => [1]]])->assertStatus(422);
        $this->assertSame(0, LinkItemStub::count());
    }

    #[Test]
    public function the_api_describes_lists_and_filters_the_links(): void
    {
        $this->screen();
        $a = $this->item('A', 1, 2, 3, 4, 5, 6);
        $b = $this->item('B', 1);
        $c = $this->item('C');

        $schema = $this->getJson(self::URL.'/schema')->assertOk()->json();
        $field = collect($schema['form'])->firstWhere('field', 'tags');
        $this->assertSame(['manytomany', 'bottom'], [$field['type'], $field['lookup']['startList']]);
        $this->assertNull(collect($schema['columns'])->firstWhere('field', 'tags')['sortBy']);
        $this->assertSame('Red', $this->getJson(self::URL.'/lookup/tags?q=red')->assertOk()->json('data.0.label'));

        DB::enableQueryLog();
        $rows = collect($this->getJson(self::URL)->assertOk()->json('data'))->keyBy('id');
        $this->assertCount(1, array_filter(DB::getQueryLog(), static fn (array $q): bool => str_contains($q['query'], 'item_tag')), 'one query for the page');
        $this->assertSame('blue, Gray, Green, Pink, Red, Teal', $rows[$a]['cells']['tags']['value']);
        $this->assertStringContainsString('<span class="ptah-tag ptah-tag--more" title="Teal">+1</span>', $rows[$a]['cells']['tags']['html']);
        $this->assertSame(['value' => '', 'html' => ''], $rows[$c]['cells']['tags']);

        $ids = fn (array $query): array => collect($this->getJson(self::URL.'?'.http_build_query($query))->assertOk()->json('data'))->pluck('id')->sort()->values()->all();
        $this->assertSame([$a, $b], $ids(['filters' => ['tags' => 1]]));
        $this->assertSame([$a], $ids(['filters' => ['tags' => ['2', '3']]]));
        $this->assertSame([$b, $c], $ids(['filters' => ['tags' => 2], 'operators' => ['tags' => '!=']]));
        $this->assertSame([$c], $ids(['operators' => ['tags' => 'IS NULL']]));
        $this->assertSame([$a, $b], $ids(['operators' => ['tags' => 'IS NOT NULL']]));
        $this->assertSame([], $ids(['filters' => ['tags' => 'abc']]));
        $this->assertSame([$c], $ids(['filters' => ['tags' => '__ptah_empty__']]));
        $this->assertSame([$a], $ids(['f' => ['tags' => 2]]));
        $this->assertSame([$a, $b, $c], $ids(['sort' => 'tags']));

        $column = ExportCell::describe(self::col()) + ['field' => 'tags', 'type' => 'manytomany'];
        $this->assertSame('Red', ExportCell::value(LinkItemStub::with(ExportCell::relations([$column], new LinkItemStub))->find($b), json_decode((string) json_encode($column), true)));
    }

    #[Test]
    public function the_relation_of_the_model_is_enough(): void
    {
        $this->screen(['colsNomeFisico' => 'labels', 'colsPivotTable' => '', 'colsPivotForeign' => null, 'colsPivotRelated' => '', 'colsSDModel' => '']);
        $this->postJson(self::URL, ['data' => ['name' => 'A', 'labels' => [2]]])->assertCreated();
        $id = (int) LinkItemStub::sole()->id;
        $this->assertSame([['value' => '2', 'label' => 'blue']], $this->getJson(self::URL.'/'.$id)->json('data.labels'));
        $this->assertCount(7, $this->getJson(self::URL.'/lookup/labels')->json('data'));
        $this->assertTrue(ManyToMany::declares(new LinkItemStub, 'labels'));
        $this->assertFalse(ManyToMany::declares(new LinkItemStub, 'delete'));

        app(ConfigSchemaValidator::class)->validate(['cols' => [['colsNomeFisico' => 'labels', 'colsNomeLogico' => 'L', 'colsTipo' => 'manytomany']]], LinkItemStub::class);
        $this->expectException(ConfigValidationException::class);
        $this->expectExceptionMessage('requires "colsPivotRelated"');
        app(ConfigSchemaValidator::class)->validate(['cols' => [self::col(['colsPivotRelated' => 'tag id'])]], LinkItemStub::class);
    }

    #[Test]
    public function the_history_and_the_other_person(): void
    {
        if (! RecordHistory::tableExists()) {
            Schema::create(RecordHistory::TABLE, static function (Blueprint $table): void {
                $table->id();
                $table->string('subject_type');
                $table->string('subject_id');
                $table->string('event');
                $table->json('changes')->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('user_guard')->nullable();
                $table->unsignedBigInteger('company_id')->nullable();
                $table->timestamp('created_at')->nullable();
            });
            RecordHistory::flushTableCache();
        }
        $this->screen();

        $id = (int) $this->postJson(self::URL, ['data' => ['name' => 'A', 'tags' => [1, 2]]])->assertCreated()->json('id');
        $entry = RecordHistory::sole();
        $this->assertSame(['created', [null, 'blue, Red'], [null, 'A']], [$entry->event, $entry->changes['tags'], $entry->changes['name']]);

        $open = $this->getJson(self::URL.'/'.$id)->json();
        $this->putJson(self::URL.'/'.$id, ['data' => ['tags' => [1]]])->assertOk();
        $this->assertSame([['tags' => ['blue, Red', 'Red']], 2], [RecordHistory::latest('id')->first()->changes, RecordHistory::count()]);

        // The other person opened with [1, 2] and only changes the name.
        $this->putJson(self::URL.'/'.$id, ['data' => ['name' => 'B'] + $open['data'], 'base' => $open['base']])->assertOk();
        $this->assertSame([1], $this->links($id));
        // Now both changed the links.
        $answer = $this->putJson(self::URL.'/'.$id, ['data' => ['tags' => [3]], 'base' => $open['base']])->assertStatus(409)->json();
        $this->assertStringContainsString('Red', (string) json_encode($answer));
        $this->assertSame([1], $this->links($id));
    }
}
