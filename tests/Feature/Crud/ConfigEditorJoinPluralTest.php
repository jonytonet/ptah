<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Crud;

use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Livewire\BaseCrud\CrudConfig;
use Ptah\Models\CrudConfig as CrudConfigModel;
use Ptah\Tests\TestCase;

/**
 * resolveJoinDefaults() leva "relacao.coluna" (notacao Eloquent) para
 * "tabela.coluna". O casamento singular/plural era so "+s"/"-s": category <->
 * categories e address <-> addresses nao casavam, e a coluna ficava com a
 * notacao que o SQL nao entende.
 */
class ConfigEditorJoinPluralTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('ptah.modules.permissions', false);
        config()->set('ptah.crud.config_editor', true);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function tables(): array
    {
        return [
            'plural com -s (ja funcionava)' => ['products', 'product'],
            'plural com -ies' => ['categories', 'category'],
            'plural com -es' => ['addresses', 'address'],
            'a propria tabela' => ['suppliers', 'suppliers'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function resolve(string $table, string $source): array
    {
        CrudConfigModel::updateOrCreate(['model' => 'Widget', 'route' => ''], ['config' => ['crud' => 'Widget', 'cols' => []]]);

        $editor = Livewire::test(CrudConfig::class, ['model' => 'Widget'])->call('openModal');
        $component = $editor->instance();
        $component->joins = [['type' => 'left', 'table' => $table, 'first' => 'w.x_id', 'second' => $table.'.id', 'select' => []]];

        $method = new \ReflectionMethod($component, 'resolveJoinDefaults');

        return $method->invoke($component, ['colsNomeFisico' => 'x', 'colsNomeLogico' => 'X', 'colsSource' => $source, 'colsGravar' => true]);
    }

    #[Test]
    #[DataProvider('tables')]
    public function a_two_part_source_resolves_to_the_joined_table(string $table, string $relation): void
    {
        $resolved = $this->resolve($table, $relation.'.name');

        $this->assertSame($table.'.name', $resolved['colsSource']);
        $this->assertSame($table === $relation ? true : false, $resolved['colsGravar']);
    }

    #[Test]
    #[DataProvider('tables')]
    public function a_chained_source_resolves_to_the_joined_table(string $table, string $relation): void
    {
        $resolved = $this->resolve($table, 'parent.'.$relation.'.name');

        $this->assertSame($table.'.name', $resolved['colsSource']);
        $this->assertFalse($resolved['colsGravar']);
    }

    #[Test]
    public function an_unrelated_table_is_left_alone(): void
    {
        $resolved = $this->resolve('orders', 'category.name');

        $this->assertSame('category.name', $resolved['colsSource']);
        $this->assertTrue($resolved['colsGravar']);
    }
}
