<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Lang;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Livewire\Auth\LoginPage;
use Ptah\Support\ExportCell;
use Ptah\Tests\TestCase;

/** Unsaved row on the shared `items` table, only to fill the PDF view. */
class LangPdfStub extends Model
{
    protected $table = 'items';

    protected $fillable = ['name', 'active'];

    protected $casts = ['active' => 'boolean'];
}

/**
 * Auditoria de idioma (1.68.0): algumas telas renderizadas em en e pt_BR, e
 * nenhuma palavra do outro idioma no texto visivel. Antes: o e-mail do 2FA
 * saia inteiro em portugues, o forge-list vazio dizia "Nenhum item
 * encontrado." e o PDF "Sim"/"Não" e `lang="pt-BR"` mesmo com PTAH_LOCALE=en.
 */
class ScreenLanguageRenderTest extends TestCase
{
    /** Palavras que so aparecem num dos idiomas (o texto visivel e comparado palavra a palavra). */
    private const ONLY = [
        'pt_BR' => ['nenhum', 'nenhuma', 'encontrado', 'registros', 'olá', 'você', 'código', 'expira', 'sim', 'não', 'senha', 'entrar', 'exportação', 'segurança', 'direitos', 'reservados', 'lembrar'],
        'en' => ['no', 'found', 'records', 'hello', 'your', 'code', 'expires', 'yes', 'password', 'sign', 'export', 'security', 'rights', 'reserved', 'remember', 'the'],
    ];

    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);
        $app['config']->set('ptah.modules.auth', true);
    }

    /** @return iterable<string, array{string}> */
    public static function locales(): iterable
    {
        yield 'en' => ['en'];
        yield 'pt_BR' => ['pt_BR'];
    }

    private static function visibleWords(string $html): array
    {
        $html = (string) preg_replace('#<(script|style|svg)\b.*?</\1>#si', ' ', $html);
        $text = html_entity_decode(strip_tags((string) preg_replace('/<[^>]+(placeholder|title|aria-label|alt)="([^"]*)"[^>]*>/i', ' $2 ', $html)), ENT_QUOTES);

        return preg_split('/[^\p{L}]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    private function assertOnlyLanguage(string $locale, string $html, string $screen): void
    {
        $other = $locale === 'en' ? 'pt_BR' : 'en';
        $wrong = array_values(array_unique(array_intersect(self::visibleWords($html), self::ONLY[$other])));

        $this->assertSame([], $wrong, "{$screen} em {$locale} tem palavras de {$other}");
    }

    #[Test]
    #[DataProvider('locales')]
    public function the_empty_forge_list_and_table_follow_the_locale(string $locale): void
    {
        app()->setLocale($locale);

        $list = Blade::render('<x-forge-list :items="[]" />');
        $table = Blade::render('<x-forge-table :headers="[[\'key\' => \'n\', \'label\' => \'N\']]" :rows="[]" searchable />');

        $this->assertStringContainsString(__('ptah::ui.no_items_found'), $list);
        $this->assertStringContainsString(__('ptah::ui.empty_records_found'), $table);
        $this->assertOnlyLanguage($locale, $list.$table, 'forge-list/forge-table');
    }

    #[Test]
    #[DataProvider('locales')]
    public function the_two_factor_email_follows_the_locale(string $locale): void
    {
        app()->setLocale($locale);

        $html = view('ptah::mail.two-factor-code', ['code' => '123456'])->render();

        $this->assertStringContainsString(__('ptah::ui.mail_two_factor_never_share'), $html);
        $this->assertStringContainsString('lang="'.str_replace('_', '-', $locale).'"', $html);
        $this->assertOnlyLanguage($locale, $html, 'e-mail do 2FA');
    }

    #[Test]
    #[DataProvider('locales')]
    public function the_pdf_export_follows_the_locale(string $locale): void
    {
        app()->setLocale($locale);

        $html = view('ptah::exports.pdf', [
            'data' => collect([new LangPdfStub(['name' => 'Ana', 'active' => true])]),
            'columns' => [['field' => 'name', 'label' => 'Name'], ['field' => 'active', 'label' => 'On']],
            'modelName' => 'Items',
            'date' => '03/12/2026 10:00:00',
            'totalizers' => [],
        ])->render();

        $this->assertStringContainsString('lang="'.str_replace('_', '-', $locale).'"', $html);
        $this->assertStringContainsString(__('ptah::ui.bool_yes'), $html);
        $this->assertOnlyLanguage($locale, $html, 'PDF');
    }

    #[Test]
    #[DataProvider('locales')]
    public function the_login_page_follows_the_locale(string $locale): void
    {
        app()->setLocale($locale);

        $html = Livewire::test(LoginPage::class)->html();

        $this->assertStringContainsString(__('ptah::ui.users_field_email'), $html);
        $this->assertOnlyLanguage($locale, $html, 'login');
    }

    #[Test]
    public function numbers_and_booleans_of_the_export_follow_the_locale(): void
    {
        app()->setLocale('pt_BR');
        $this->assertSame('1.253,08', ExportCell::number(1253.08, 2));
        $this->assertSame('Sim', ExportCell::bool(true));

        app()->setLocale('en');
        $this->assertSame('1,253.08', ExportCell::number(1253.08, 2));
        $this->assertSame('No', ExportCell::bool(false));
    }
}
