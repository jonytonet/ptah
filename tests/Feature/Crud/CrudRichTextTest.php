<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Crud;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Crud\CrudScreen;
use Ptah\Livewire\BaseCrud\BaseCrud;
use Ptah\Models\CrudConfig;
use Ptah\Services\Crud\CrudImportReader;
use Ptah\Support\ExportCell;
use Ptah\Support\RichText;
use Ptah\Tests\TestCase;

class RichTextStub extends Model
{
    protected $table = 'items';

    protected $guarded = [];
}

/** 1.73.0: `colsTipo: richtext`. */
class CrudRichTextTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);
        $app['config']->set('ptah.crud_api.enabled', true);
        $app['config']->set('ptah.crud_api.middleware', ['web']);
    }

    private function screen(array $body = []): void
    {
        Schema::table('items', static fn (Blueprint $table) => $table->text('body')->nullable());
        CrudConfig::create(['model' => RichTextStub::class, 'route' => '', 'config' => [
            'crud' => RichTextStub::class,
            'compare' => ['enabled' => true],
            'cols' => [
                ['colsNomeFisico' => 'id', 'colsNomeLogico' => 'ID', 'colsTipo' => 'number', 'colsGravar' => false],
                ['colsNomeFisico' => 'name', 'colsNomeLogico' => 'Name', 'colsTipo' => 'text', 'colsGravar' => true],
                $body + ['colsNomeFisico' => 'body', 'colsNomeLogico' => 'Body', 'colsTipo' => 'richtext', 'colsGravar' => true, 'colsIsFilterable' => true],
            ],
        ]]);
        CrudScreen::register('rich-items', RichTextStub::class);
    }

    /** @return array<string, array{string, string}> the same pairs run in the Go and Rust ports */
    public static function texts(): array
    {
        $a = 'target="_blank" rel="noopener noreferrer"';

        return [
            'names of the browser' => ['<div>a <b>b</b> <i>c</i></div>', '<p>a <strong>b</strong> <em>c</em></p>'],
            'attributes' => ['<p class="x" onclick=\'go(">")\' style=color:red>a</p>', '<p>a</p>'],
            'script' => ['a<script>alert("</p>")</script >b<SCRIPT>x', 'ab'],
            'event' => ['<img src=x onerror=alert(1)>a<svg onload=alert(1)><b>x</b></svg>', 'a'],
            'comment' => ['a<!-- <b> -->b<!--', 'ab'],
            'text like a tag' => ['1 < 2 & 3 > 2 <b', '1 &lt; 2 &amp; 3 &gt; 2 &lt;b'],
            'entities' => ['&lt;b&gt; &amp;amp; &#60;i&#62; &x', '&lt;b&gt; &amp;amp; &#60;i&#62; &amp;x'],
            'tags left open' => ['<ul><li>a<li><b>b</ul>c</i>', '<ul><li>a</li><li><strong>b</strong></li></ul>c'],
            'item without a list' => ['<li>a</li>', '<p>a</p>'],
            'paragraph in a paragraph' => ['<p>a<p>b<h1>c</h1>', '<p>a</p><p>b</p><h2>c</h2>'],
            'crossed' => ['<b>a<i>b</b>c</i>', '<strong>a<em>b</em></strong>c'],
            'link' => ['<a data-href="/no" HREF = "https://x.io/?a=1&b=2" onclick=go()>x</a>', '<a href="https://x.io/?a=1&amp;b=2" '.$a.'>x</a>'],
            'link without quotes' => ['<a href=/x>x</a>', '<a href="/x" '.$a.'>x</a>'],
            'link with a script' => ['<a href="javascript:alert(1)">x</a>', 'x'],
            'link with a hidden script' => ['<a href="java&#115;cript:alert(1)">x</a><a href=" java'."\t".'script:alert(1)">y</a>', 'xy'],
            'link that leaves its quotes' => ["<a href='/\"><script>x'>x</a>", '<a href="/&quot;&gt;&lt;script&gt;x" '.$a.'>x</a>'],
            'link in a link' => ['<a href="/a">a<a href="/b">b', '<a href="/a" '.$a.'>a</a><a href="/b" '.$a.'>b</a>'],
            'quote that never closes' => ['<p title="a>b', '<p>b</p>'],
            'only tags' => ['<p><br></p><p>&nbsp;</p>', ''],
        ];
    }

    #[Test]
    #[DataProvider('texts')]
    public function only_the_allowed_tags_get_through(string $from, string $to): void
    {
        $this->assertSame($to, RichText::clean($from));
        $this->assertSame($to, RichText::clean($to), 'cleaning twice changes nothing');
    }

    #[Test]
    public function the_text_has_no_tags(): void
    {
        $this->assertSame('Olá, você a b 1 < 2', RichText::text('<h2>Ol&aacute;, voc&ecirc;</h2><ul><li>a</li><li><b>b</b></li></ul>1 &lt; 2'));
        $this->assertSame(str_repeat('á', 5).'…', RichText::inline(str_repeat('á', 9), 5));
        $this->assertSame([null, null], CrudImportReader::coerce('<p> </p>', ['colsTipo' => 'richtext']));
        $this->assertSame(['<strong>a</strong>', null], CrudImportReader::coerce('<b onclick="x">a</b>', ['colsTipo' => 'richtext']));
        $this->assertSame('a b', ExportCell::value(['body' => '<p>a</p><p>b</p>'], ['field' => 'body', 'type' => 'richtext']));
    }

    #[Test]
    public function the_form_saves_clean_html_and_the_list_shows_text(): void
    {
        $this->screen(['colsRequired' => true]);

        $form = Livewire::test(BaseCrud::class, ['model' => RichTextStub::class])
            ->call('openCreate')
            ->assertSeeHtml('ptah-rich-area')
            ->set('formData.name', 'A')
            ->set('formData.body', '<p><br></p>')
            ->call('save');
        $this->assertArrayHasKey('body', $form->get('formErrors'));

        $form->set('formData.body', '<div onclick="x">Hi <b>you</b><script>bad()</script></div>')
            ->call('save')
            ->assertSet('formErrors', [])
            ->assertSeeHtml('Hi <strong>you</strong>')
            ->assertDontSeeHtml('<p>Hi');
        $this->assertSame('<p>Hi <strong>you</strong></p>', RichTextStub::sole()->body);

        // Written by another program: it opens clean.
        RichTextStub::query()->update(['body' => '<img src=x onerror=alert(1)>old']);
        Livewire::test(BaseCrud::class, ['model' => RichTextStub::class])
            ->call('openEdit', RichTextStub::sole()->id)
            ->assertSet('formData.body', 'old');
    }

    #[Test]
    public function the_cell_keeps_bold_italic_and_underline(): void
    {
        $long = '<p>'.str_repeat('a', 116).' <b>bold tail</b></p>';
        // The same pairs run in the Go and Rust ports.
        foreach ([
            '<blockquote><p>Cobrar na segunda. <strong>teste</strong></p></blockquote>' => 'Cobrar na segunda. <strong>teste</strong>',
            "<h2>T</h2><ul><li>a</li><li><i>b</i></li></ul><p><s>c</s> <a href='/x'><u>d</u></a></p>" => 'T a <em>b</em> c <u>d</u>',
            '<b> a <i>b</i> </b>c<b> </b>' => '<strong>a <em>b</em></strong> c',
            'bo<b>ld</b><br><u>x&nbsp;y</u>' => 'bo<strong>ld</strong> <u>x y</u>',
            '<b onclick=x>1 &lt; 2 & "3"</b><script>x</script>' => '<strong>1 &lt; 2 &amp; &quot;3&quot;</strong>',
            $long => str_repeat('a', 116).' <strong>bol</strong>…',
            '<b>'.str_repeat('é', 119).'</b> <u>x</u>' => '<strong>'.str_repeat('é', 119).'</strong>…',
            '<p> </p>' => '',
        ] as $from => $to) {
            $this->assertSame($to, RichText::inline($from));
        }
        $this->assertStringEndsWith('<strong>bold tail</strong>', RichText::inline($long, null));

        $crud = new BaseCrud;
        $col = ['colsNomeFisico' => 'body', 'colsTipo' => 'richtext'];
        $row = new RichTextStub(['body' => '<p onclick="x">Hi <b>you</b></p>']);
        $this->assertSame('Hi <strong>you</strong>', $crud->formatCell($col, $row));
        $this->assertStringContainsString('<span>Hi <strong>you</strong></span>', $crud->formatCell($col + ['colsCellIcon' => 'bx-note'], $row));
        $this->assertStringNotContainsString('strong', $crud->formatCell($col + ['colsRenderer' => 'truncate'], $row));
    }

    #[Test]
    public function a_read_only_text_keeps_its_format(): void
    {
        $this->screen(['colsReadonly' => true]);
        $id = RichTextStub::create(['name' => 'A', 'body' => '<p onclick="x">Hi <b>you</b></p>'])->id;

        Livewire::test(BaseCrud::class, ['model' => RichTextStub::class])
            ->call('openEdit', $id)
            ->assertSeeHtml('<p>Hi <strong>you</strong></p>')
            ->assertDontSeeHtml('ptah-rich-area');
    }

    #[Test]
    public function the_api_speaks_the_same_type(): void
    {
        $this->screen();
        $long = str_repeat('word ', 40);

        $id = $this->postJson('/ptah/api/crud/rich-items', ['data' => ['name' => 'A', 'body' => '<b>'.$long.'</b>']])->assertCreated()->json('id');
        $this->postJson('/ptah/api/crud/rich-items', ['data' => ['name' => 'B', 'body' => 'b']])->assertCreated();

        $cell = $this->getJson('/ptah/api/crud/rich-items')->assertOk()->collect('data')->firstWhere('id', $id)['cells']['body'];
        $this->assertSame(trim($long), $cell['value']);
        $this->assertSame('<strong>'.rtrim(mb_substr($long, 0, 120)).'</strong>…', $cell['html']);
        $this->assertStringNotContainsString('…', json_encode($this->postJson('/ptah/api/crud/rich-items/compare', ['ids' => [1, 2]])->json('fields'), JSON_UNESCAPED_UNICODE));
    }

    #[Test]
    public function a_long_text_has_a_field_of_many_lines(): void
    {
        $this->screen(['colsTipo' => 'textarea']);

        Livewire::test(BaseCrud::class, ['model' => RichTextStub::class])
            ->call('openCreate')
            ->assertSeeHtml('<textarea id="ptah-field-body"');
    }
}
