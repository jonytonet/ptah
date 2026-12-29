<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Crud;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Commands\Config\Parsers\ColumnParser;
use Ptah\Crud\CrudScreen;
use Ptah\Exceptions\ConfigValidationException;
use Ptah\Livewire\BaseCrud\BaseCrud;
use Ptah\Models\CrudConfig;
use Ptah\Services\Validation\ConfigSchemaValidator;
use Ptah\Support\ExportCell;
use Ptah\Support\Repeater;
use Ptah\Tests\TestCase;

class RepeaterStub extends Model
{
    protected $table = 'items';

    protected $guarded = [];

    protected $casts = ['parts' => 'array'];
}

/** 1.73.0: `colsTipo: repeater`. */
class CrudRepeaterTest extends TestCase
{
    private const FIELDS = "product=Product,required\nqty=Quantity,number; unit=Unit,select(Box=box|can)\nday,date; ok=Checked,boolean";

    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);
        $app['config']->set('ptah.crud_api.enabled', true);
        $app['config']->set('ptah.crud_api.middleware', ['web']);
    }

    /** @return array<string, mixed> */
    private static function col(array $extra = []): array
    {
        return $extra + ['colsNomeFisico' => 'parts', 'colsNomeLogico' => 'Parts', 'colsTipo' => 'repeater', 'colsGravar' => true, 'colsIsFilterable' => true, 'colsRepeater' => self::FIELDS];
    }

    private function screen(array $extra = []): void
    {
        Schema::table('items', static function (Blueprint $table): void {
            $table->json('parts')->nullable();
            $table->text('raw')->nullable();
        });
        CrudConfig::create(['model' => RepeaterStub::class, 'route' => '', 'config' => [
            'crud' => RepeaterStub::class,
            'compare' => ['enabled' => true],
            'cols' => [
                ['colsNomeFisico' => 'id', 'colsNomeLogico' => 'ID', 'colsTipo' => 'number', 'colsGravar' => false],
                ['colsNomeFisico' => 'name', 'colsNomeLogico' => 'Name', 'colsTipo' => 'text', 'colsGravar' => true],
                self::col($extra),
                self::col(['colsNomeFisico' => 'raw', 'colsNomeLogico' => 'Raw', 'colsRepeater' => 'a']),
            ],
        ]]);
        CrudScreen::register('repeater-items', RepeaterStub::class);
    }

    #[Test]
    public function the_definition_is_one_line_per_field(): void
    {
        $this->assertSame([
            ['name' => 'product', 'label' => 'Product', 'type' => 'text', 'required' => true, 'options' => null],
            ['name' => 'qty', 'label' => 'Quantity', 'type' => 'number', 'required' => false, 'options' => null],
            ['name' => 'unit', 'label' => 'Unit', 'type' => 'select', 'required' => false, 'options' => [['label' => 'Box', 'value' => 'box'], ['label' => 'can', 'value' => 'can']]],
            ['name' => 'day', 'label' => 'Day', 'type' => 'date', 'required' => false, 'options' => null],
            ['name' => 'ok', 'label' => 'Checked', 'type' => 'boolean', 'required' => false, 'options' => null],
        ], Repeater::parse(self::FIELDS)['fields']);
        $cli = (new ColumnParser)->parse('parts:repeater:repeater=a=A,required;b=B,number:repeater_max=20');
        $this->assertSame(['repeater', 'a=A,required;b=B,number', '20'], [$cli['colsTipo'], $cli['colsRepeater'], (string) $cli['colsRepeaterMax']]);

        foreach (['1a' => 'not a valid name', 'a;a' => 'is repeated', 'a,money' => '"money" of "a" is not known', 'a,select' => 'needs its options', 'a,select()' => 'needs its options'] as $bad => $says) {
            $this->assertStringContainsString($says, (string) Repeater::parse($bad)['problem'], $bad);
        }
        $this->assertCount(1, Repeater::parse('ok;1a')['fields'], 'a wrong field stays out');
    }

    /** @return array<string, array{mixed, mixed}> the same pairs run in the Go and Rust ports */
    public static function lines(): array
    {
        $row = static fn (array $cells): array => $cells + ['product' => null, 'qty' => null, 'unit' => null, 'day' => null, 'ok' => false];

        return [
            'nothing' => [null, []],
            'not a list' => [['product' => 'A'], []],
            'broken json' => ['[{', []],
            'json' => ['[{"product":" A "}]', [$row(['product' => 'A'])]],
            'numbers' => [[['qty' => '1.234,50'], ['qty' => 3.0], ['qty' => '007'], ['qty' => '-0.5'], ['qty' => 'x'], ['qty' => '1234567890123456']], [
                $row(['qty' => 1234.5]), $row(['qty' => 3]), $row(['qty' => 7]), $row(['qty' => -0.5]), $row(['qty' => 'x']), $row(['qty' => '1234567890123456']),
            ]],
            'dates' => [[['day' => '2026-02-28T10:00'], ['day' => '2026-02-30'], ['day' => '28/02/2026']], [$row(['day' => '2026-02-28']), $row(['day' => '2026-02-30']), $row(['day' => '28/02/2026'])]],
            'booleans' => [[['ok' => 'true'], ['ok' => 1], ['ok' => '0'], ['ok' => false]], [$row(['ok' => true]), $row(['ok' => true])]],
            'empty lines and unknown fields' => [[[], 'x', null, ['admin' => 1], ['product' => ' '], ['product' => ['a']]], []],
        ];
    }

    #[Test]
    #[DataProvider('lines')]
    public function lines_are_read_with_their_types(mixed $given, mixed $rows): void
    {
        $this->assertEquals($rows, array_map(static fn (array $row): array => $row, Repeater::rows(self::col(), $given)));
        $this->assertSame(json_encode(Repeater::rows(self::col(), $given)), json_encode(Repeater::rows(self::col(), Repeater::rows(self::col(), $given))));
    }

    #[Test]
    public function the_first_problem_is_said(): void
    {
        $says = static fn (array $rows, array $extra = [], bool $required = false): ?string => Repeater::problem(self::col($extra), Repeater::rows(self::col(), $rows), $required);
        $ok = ['product' => 'A', 'qty' => 1, 'unit' => 'box', 'day' => '2026-01-31'];

        $this->assertNull($says([$ok]));
        $this->assertNull($says([], ['colsRepeaterMin' => 2]));
        $this->assertSame('Parts is required.', $says([], [], true));
        $this->assertSame('Parts needs at least 2 lines.', $says([$ok], ['colsRepeaterMin' => '2']));
        $this->assertSame('Parts takes at most 1 lines.', $says([$ok, $ok], ['colsRepeaterMax' => 1]));
        $this->assertSame('Line 2: Product is required.', $says([$ok, ['qty' => 1]]));
        $this->assertSame('Line 1: Quantity must be a numeric value.', $says([['qty' => 'x'] + $ok]));
        $this->assertStringStartsWith('Line 1: ', (string) $says([['day' => '2026-02-30'] + $ok]));
        $this->assertStringStartsWith('Line 1: ', (string) $says([['unit' => 'bag'] + $ok]));
    }

    #[Test]
    public function the_form_saves_the_lines_and_the_list_shows_them(): void
    {
        $this->screen();

        $form = Livewire::test(BaseCrud::class, ['model' => RepeaterStub::class])
            ->call('openCreate')
            ->assertSeeHtml('data-ptah-repeater-add="parts"')
            ->set('formData.name', 'A')
            ->set('formData.parts', [['product' => '', 'qty' => '2']])
            ->call('save')
            ->assertSee('Line 1: Product is required.');
        $form->set('formData.parts', [['product' => 'Cable <b>', 'qty' => '1,5', 'unit' => 'box', 'day' => '2026-01-31', 'ok' => true, 'hack' => 1], ['product' => '']])
            ->set('formData.raw', [['a' => 'é']])
            ->call('save')
            ->assertSet('formErrors', [])
            ->assertSeeHtml('Cable &lt;b&gt;, 1.5, Box, 31/01/2026, Checked');

        $saved = RepeaterStub::sole();
        $this->assertEquals([['product' => 'Cable <b>', 'qty' => 1.5, 'unit' => 'box', 'day' => '2026-01-31', 'ok' => true]], $saved->parts);
        $this->assertSame('[{"a":"é"}]', $saved->raw, 'a column without a cast keeps the JSON');

        $form->call('openEdit', $saved->id)->assertSet('formData.raw', [['a' => 'é']])->set('formData.parts', [])->call('save')->assertSet('formErrors', []);
        $this->assertNull($saved->fresh()->parts);
        $this->assertSame('[{"a":"é"}]', $saved->fresh()->raw);
    }

    #[Test]
    public function the_api_describes_and_takes_the_lines(): void
    {
        $this->screen(['colsRepeaterMax' => 2]);
        $url = '/ptah/api/crud/repeater-items';

        $schema = $this->getJson($url.'/schema')->assertOk()->json();
        $field = collect($schema['form'])->firstWhere('field', 'parts');
        $this->assertSame([0, 2, 5], [$field['repeater']['min'], $field['repeater']['max'], count($field['repeater']['fields'])]);
        $this->assertArrayNotHasKey('repeater', collect($schema['form'])->firstWhere('field', 'name'));
        $this->assertNotContains('parts', array_column($schema['filters'], 'field'));
        $this->assertNull(collect($schema['columns'])->firstWhere('field', 'parts')['sortBy']);

        $id = $this->postJson($url, ['data' => ['name' => 'A', 'parts' => [['product' => 'A'], ['product' => 'B', 'qty' => 2]]]])->assertCreated()->json('id');
        $this->postJson($url, ['data' => ['name' => 'B', 'parts' => [['product' => 'A'], ['product' => 'B'], ['product' => 'C']]]])->assertStatus(422);
        $this->assertSame(['value' => 'A; B, 2', 'html' => 'A; B, 2'], $this->getJson($url)->json('data.0.cells.parts'));
        $this->assertSame('B', $this->getJson($url.'/'.$id)->json('data.parts.1.product'));
        $this->assertSame('A; B, 2', ExportCell::value(RepeaterStub::sole(), ['field' => 'parts', 'type' => 'repeater', 'colsRepeater' => self::FIELDS]));
    }

    #[Test]
    public function a_column_with_a_text_cast_keeps_json(): void
    {
        $model = new class extends Model
        {
            protected $casts = ['a' => 'string', 'b' => 'array'];
        };
        $rows = [['product' => 'Açaí']];

        $this->assertSame(['[{"product":"Açaí"}]', $rows, '[{"product":"Açaí"}]', null], [
            Repeater::stored($rows, 'a', $model, true), Repeater::stored($rows, 'b', $model, true), Repeater::stored($rows, 'c', $model, true), Repeater::stored([], 'a', $model, true),
        ]);
    }

    #[Test]
    public function a_wrong_definition_is_not_saved(): void
    {
        foreach (['' => 'requires "colsRepeater"', 'a;a' => 'The list "parts" has a mistake: "a" is repeated'] as $definition => $says) {
            try {
                app(ConfigSchemaValidator::class)->validate(['cols' => [self::col(['colsRepeater' => $definition])]], 'X');
                $this->fail('accepted');
            } catch (ConfigValidationException $e) {
                $this->assertStringContainsString($says, $e->getMessage());
            }
        }
    }
}
