<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Crud;

use Illuminate\Database\Eloquent\Model;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Livewire\BaseCrud\BaseCrud;
use Ptah\Models\CrudConfig;
use Ptah\Tests\TestCase;

class ReadableTextStub extends Model
{
    protected $table = 'items';

    protected $fillable = ['name', 'status'];
}

/**
 * 1.67.7: a row painted by `contitionStyles` with a light background and no text
 * colour left the theme's text on it (light on light in dark mode). The table
 * row and the card both get a text colour that reads — as the React/Vue screens.
 */
class CrudRowReadableTextTest extends TestCase
{
    private function crud(string $style, string $mode): Testable
    {
        CrudConfig::updateOrCreate(
            ['model' => ReadableTextStub::class, 'route' => ''],
            ['config' => [
                'crud' => ReadableTextStub::class,
                'cols' => [['colsNomeFisico' => 'name', 'colsNomeLogico' => 'Nome', 'colsTipo' => 'text', 'colsVisibleList' => true]],
                'contitionStyles' => [['field' => 'name', 'condition' => '==', 'value' => 'urgente', 'style' => $style]],
                'permissions' => [],
            ]]
        );
        ReadableTextStub::create(['name' => 'urgente', 'status' => 'x']);

        return Livewire::test(BaseCrud::class, ['model' => ReadableTextStub::class])->call('setViewMode', $mode);
    }

    #[Test]
    public function the_table_row_gets_a_readable_text_colour(): void
    {
        $this->crud('background-color:#fef3c7', 'table')
            ->assertSeeHtml('background-color:#fef3c7;color:#1e293b')
            // 1.68.0: the fixed actions cell follows the row; the checkboxes take its scheme.
            ->assertSeeHtml('color-scheme:light;--pc-sticky-bg:#fef3c7;--pc-sticky-hover:#fef3c7');
    }

    #[Test]
    public function the_card_gets_a_readable_text_colour(): void
    {
        $this->crud('background-color:#7f1d1d', 'cards')->assertSeeHtml('background-color:#7f1d1d;color:#f8fafc');
    }

    #[Test]
    public function a_colour_the_style_chose_is_kept(): void
    {
        $this->crud('background-color:#fef3c7; color:#92400e', 'table')
            ->assertSeeHtml('background-color:#fef3c7; color:#92400e')
            ->assertDontSeeHtml('color:#1e293b');
    }
}
