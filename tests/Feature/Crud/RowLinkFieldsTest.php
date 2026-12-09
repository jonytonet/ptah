<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Crud;

use Illuminate\Auth\GenericUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Crud\CrudScreen;
use Ptah\Livewire\BaseCrud\BaseCrud;
use Ptah\Models\CrudConfig;
use Ptah\Support\RowTemplate;
use Ptah\Support\UrlFilterText;
use Ptah\Tests\TestCase;

class LinkedVaccine extends Model
{
    protected $table = 'linked_vaccines';

    protected $fillable = ['name', 'pet_id', 'status', 'secret'];

    protected $hidden = ['secret'];
}

/**
 * 1.70.1 — PetPlace: `configLinkLinha: "/pets/%pet_id%"` was followed
 * literally (only %id% was replaced), and the "Link filters" banner showed
 * the stored values instead of the option labels.
 */
class RowLinkFieldsTest extends TestCase
{
    private const BADGES = [
        ['value' => 'pending', 'label' => 'Pendente', 'color' => 'warn'],
        ['value' => 'partial', 'label' => 'Parcial', 'color' => 'info'],
        ['value' => 'done', 'label' => 'Aplicada', 'color' => 'success'],
    ];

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

        Schema::create('linked_vaccines', function (Blueprint $t): void {
            $t->id();
            $t->string('name');
            $t->unsignedBigInteger('pet_id')->nullable();
            $t->string('status')->default('pending');
            $t->string('secret')->nullable();
            $t->timestamps();
        });
    }

    private function configure(string $link): void
    {
        CrudScreen::register('linked-vaccines', LinkedVaccine::class);
        CrudConfig::updateOrCreate(['model' => LinkedVaccine::class, 'route' => ''], ['config' => [
            'crud' => LinkedVaccine::class,
            'configLinkLinha' => $link,
            'cols' => [
                ['colsNomeFisico' => 'name', 'colsNomeLogico' => 'Vacina', 'colsTipo' => 'text', 'colsGravar' => true],
                ['colsNomeFisico' => 'status', 'colsNomeLogico' => 'Situação', 'colsTipo' => 'select', 'colsGravar' => true,
                    'colsIsFilterable' => true, 'colsRenderer' => 'badge', 'colsRendererBadges' => self::BADGES,
                    'colsSelect' => ['Pendente' => 'pending', 'Parcial' => 'partial', 'Aplicada' => 'done']],
            ],
            'permissions' => [],
        ]]);
    }

    // ── RowTemplate ─────────────────────────────────────────────────

    #[Test]
    public function the_template_fills_fields_encoded_and_never_a_hidden_one(): void
    {
        $row = ['id' => 7, 'pet_id' => 42, 'name' => 'V8 & raiva', 'secret' => 's3', 'none' => null];

        $this->assertSame('/pets/42?v=V8%20%26%20raiva', RowTemplate::fill('/pets/%pet_id%?v=%name%', $row));
        $this->assertSame('/x/', RowTemplate::fill('/x/%secret%', $row, ['secret']), 'a never column is empty');
        $this->assertNull(RowTemplate::fill('/x/%secret%', $row, ['secret'], nullOnEmpty: true));
        $this->assertNull(RowTemplate::fill('/clients/%none%', $row, [], nullOnEmpty: true), 'a null field: no link');
        $this->assertNull(RowTemplate::fill('/clients/%missing%', $row, [], nullOnEmpty: true));
        $this->assertSame('/store/pedidos?pedido=7', RowTemplate::fill('/store/pedidos?pedido=%id%', $row, [], nullOnEmpty: true));
        $this->assertSame('/flag/0', RowTemplate::fill('/flag/%f%', ['f' => false], [], nullOnEmpty: true), 'false is a value');
    }

    // ── the row link ────────────────────────────────────────────────

    #[Test]
    public function the_table_and_cards_link_to_the_field_and_skip_rows_without_it(): void
    {
        $this->configure('/pets/%pet_id%');
        LinkedVaccine::create(['name' => 'V8', 'pet_id' => 42]);
        LinkedVaccine::create(['name' => 'Raiva', 'pet_id' => null]);

        foreach (['table', 'cards'] as $mode) {
            $html = Livewire::test(BaseCrud::class, ['model' => LinkedVaccine::class])->set('viewMode', $mode)->html();

            // Js::from() escapes the slash: \/pets\/42.
            $this->assertSame(2, preg_match_all('#ptahRowNav\(\$event, [^)]*pets\\\\?/42#', $html), $mode.': one row links to the pet (click + auxclick)');
            $this->assertSame(0, preg_match('#ptahRowNav\(\$event, [^)]*pets\\\\?/[^0-9]#', $html), $mode.': the row without a pet has no link');
        }
    }

    #[Test]
    public function a_hidden_attribute_never_reaches_the_row_link(): void
    {
        $this->configure('/secret/%secret%');
        LinkedVaccine::create(['name' => 'V8', 'pet_id' => 1, 'secret' => 'abc123']);

        $html = Livewire::test(BaseCrud::class, ['model' => LinkedVaccine::class])->html();
        $this->assertStringNotContainsString('/secret/abc123', $html);

        $rows = $this->getJson('/ptah/api/crud/linked-vaccines')->assertOk()->json('data');
        $this->assertNull($rows[0]['link']);
    }

    #[Test]
    public function the_api_sends_the_filled_link_or_none(): void
    {
        $this->configure('/pets/%pet_id%');
        LinkedVaccine::create(['name' => 'V8', 'pet_id' => 42]);
        LinkedVaccine::create(['name' => 'Raiva', 'pet_id' => null]);

        $links = collect($this->getJson('/ptah/api/crud/linked-vaccines')->assertOk()->json('data'))->pluck('link')->all();
        sort($links);

        $this->assertSame([null, '/pets/42'], $links);
    }

    // ── the link filters banner ─────────────────────────────────────

    #[Test]
    public function the_banner_text_uses_option_labels_and_the_operator_in_words(): void
    {
        $col = ['colsRendererBadges' => self::BADGES];
        $this->assertSame('Pendente, Parcial, overdue', UrlFilterText::of($col, ['op' => 'IN', 'val' => ['pending', 'partial', 'overdue']]));
        $this->assertSame(__('ptah::ui.url_filter_except').' Aplicada', UrlFilterText::of($col, ['op' => 'NOT IN', 'val' => ['done']]));
        $this->assertSame(__('ptah::ui.url_filter_except').' Pendente', UrlFilterText::of($col, ['op' => '!=', 'val' => 'pending']));

        $select = ['colsSelect' => ['Ativo' => 'A', 'Inativo' => 'I']];
        $this->assertSame('Inativo', UrlFilterText::of($select, ['op' => '=', 'val' => 'I']));

        $bool = ['colsRenderer' => 'boolean'];
        $this->assertSame(__('ptah::ui.bool_yes'), UrlFilterText::of($bool, ['op' => '=', 'val' => '1']));
        $this->assertSame(__('ptah::ui.bool_no'), UrlFilterText::of($bool, ['op' => '=', 'val' => '0']));

        $this->assertSame('10 – 50', UrlFilterText::of(null, ['op' => 'BETWEEN', 'val' => ['10', '50']]));
        $this->assertSame(__('ptah::ui.url_filter_contains').' acme', UrlFilterText::of(null, ['op' => 'LIKE', 'val' => 'acme']));
        $this->assertSame('>= 3', UrlFilterText::of(null, ['op' => '>=', 'val' => 3]));
    }

    #[Test]
    public function the_livewire_banner_and_the_api_show_the_labels(): void
    {
        $this->configure('');
        LinkedVaccine::create(['name' => 'V8', 'status' => 'pending']);

        $html = Livewire::withQueryParams(['f' => ['status' => ['pending', 'partial']]])
            ->test(BaseCrud::class, ['model' => LinkedVaccine::class])->html();
        $this->assertStringContainsString('Pendente, Parcial', $html);

        $data = $this->getJson('/ptah/api/crud/linked-vaccines/filters/url?f[status][op]=NOT%20IN&f[status][val][]=done')->assertOk()->json('data');
        $this->assertSame(__('ptah::ui.url_filter_except').' Aplicada', $data[0]['value'] ?? null);
    }
}
