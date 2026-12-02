<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Export;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Contracts\PdfRenderer;
use Ptah\Exceptions\PdfDriverUnavailableException;
use Ptah\Jobs\GenerateCrudExportJob;
use Ptah\Models\CrudConfig;
use Ptah\Models\Export;
use Ptah\PtahServiceProvider;
use Ptah\Support\Pdf\DompdfRenderer;
use Ptah\Support\Pdf\FpdfRenderer;
use Ptah\Support\Pdf\PdfDocumentSpec;
use Ptah\Support\Pdf\PdfDriver;
use Ptah\Support\Pdf\PtahFpdf;
use Ptah\Tests\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;

class FpdfItem extends Model
{
    protected $table = 'items';

    protected $fillable = ['name', 'status', 'amount', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];
}

/** Stand-in for the `dompdf.wrapper` binding: records what reaches the view. */
class FpdfDriverDompdfStandIn
{
    /** @var array<string, mixed> */
    public array $data = [];

    public function loadView(string $view, array $data = []): static
    {
        $this->data = $data;

        return $this;
    }

    public function setPaper(string $paper, string $orientation = 'portrait'): static
    {
        return $this;
    }

    public function save(string $path, ?string $disk = null): static
    {
        return $this;
    }
}

/**
 * ptah.export.pdf_driver: `fpdf` (default, streams the rows) or `dompdf`.
 * The FPDF document must show what the dompdf view shows.
 */
class FpdfPdfDriverTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('pt_BR');
    }

    protected function tearDown(): void
    {
        PdfDriver::pretendFpdfInstalled(null);

        parent::tearDown();
    }

    /** @return array<int, array<string, mixed>> */
    private function columns(): array
    {
        return [
            ['field' => 'name', 'label' => 'Descrição', 'type' => 'text'],
            ['field' => 'amount', 'label' => 'Preço', 'type' => 'money', 'cents' => true],
            ['field' => 'is_active', 'label' => 'Ativo', 'type' => 'boolean'],
        ];
    }

    /** The text drawn by every page, in order, in the cp1252 the file holds. */
    private function pdfText(string $pdf): string
    {
        preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdf, $streams);

        $content = '';
        foreach ($streams[1] as $stream) {
            $content .= @gzuncompress($stream) ?: $stream;
        }

        preg_match_all('/\((.*?)(?<!\\\\)\) Tj/s', $content, $texts);

        return str_replace(['\\(', '\\)', '\\\\'], ['(', ')', '\\'], implode("\n", $texts[1]));
    }

    private function cp1252(string $utf8): string
    {
        return (string) iconv('UTF-8', 'windows-1252', $utf8);
    }

    private function pages(string $pdf): int
    {
        return (int) preg_match_all('/\/Type \/Page(?!s)/', $pdf);
    }

    /**
     * @param  array<int, array<string, mixed>>  $totalizers
     * @param  array<int, array<string, mixed>>|null  $columns
     */
    private function render(string $orientation = 'portrait', array $totalizers = [], ?array $columns = null): string
    {
        $disk = Storage::fake('local');
        (new FpdfRenderer)->store(
            FpdfItem::query()->orderBy('items.id'),
            'x.pdf',
            'local',
            new PdfDocumentSpec($columns ?? $this->columns(), 'Produtos', $orientation, $totalizers),
        );

        return (string) $disk->get('x.pdf');
    }

    // ── Driver resolution ────────────────────────────────────────────────────

    #[Test]
    public function the_default_driver_is_fpdf(): void
    {
        $this->assertSame('fpdf', config('ptah.export.pdf_driver'));
        $this->assertSame('fpdf', PdfDriver::name());
        $this->assertInstanceOf(FpdfRenderer::class, app(PdfRenderer::class));
    }

    #[Test]
    public function dompdf_is_chosen_by_the_config_regardless_of_case_and_spaces(): void
    {
        config(['ptah.export.pdf_driver' => ' DomPDF ']);

        $this->assertSame('dompdf', PdfDriver::name());
        $this->assertInstanceOf(DompdfRenderer::class, app(PdfRenderer::class));
    }

    #[Test]
    public function an_unknown_or_empty_driver_falls_back_to_the_default(): void
    {
        foreach (['wkhtml', '', null, 5] as $value) {
            config(['ptah.export.pdf_driver' => $value]);

            $this->assertSame('fpdf', PdfDriver::name());
        }
    }

    #[Test]
    public function a_published_config_without_the_key_still_gets_the_default(): void
    {
        $provider = new PtahServiceProvider($this->app);
        config(['ptah.export' => ['disk' => 'local']]);

        (fn () => $this->fillMissingNestedConfig('export', ['pdf_driver']))->call($provider);

        $this->assertSame('fpdf', config('ptah.export.pdf_driver'));
        $this->assertSame('local', config('ptah.export.disk'));
        $this->assertStringContainsString("env('PTAH_PDF_DRIVER', 'fpdf')", (string) file_get_contents(__DIR__.'/../../../config/ptah.php'));
    }

    #[Test]
    public function without_the_fpdf_package_the_error_says_how_to_install_it_and_is_logged(): void
    {
        PdfDriver::pretendFpdfInstalled(false);
        Log::spy();

        try {
            app(PdfRenderer::class);
            $this->fail('A missing package must not resolve a renderer.');
        } catch (PdfDriverUnavailableException $e) {
            $this->assertStringContainsString('composer require setasign/fpdf', $e->getMessage());
            $this->assertStringContainsString('PTAH_PDF_DRIVER=dompdf', $e->getMessage());
        }

        Log::shouldHaveReceived('error')->once();

        config(['ptah.export.pdf_driver' => 'dompdf']);
        $this->assertInstanceOf(DompdfRenderer::class, app(PdfRenderer::class), 'dompdf does not need FPDF.');
    }

    // ── The document ─────────────────────────────────────────────────────────

    #[Test]
    public function it_draws_a_valid_pdf_with_the_title_the_formatted_cells_and_the_footer(): void
    {
        FpdfItem::create(['name' => 'Ação rápida', 'status' => 'x', 'amount' => 123456, 'is_active' => true]);
        FpdfItem::create(['name' => 'Coração', 'status' => 'x', 'amount' => 5, 'is_active' => false]);

        $pdf = $this->render();
        $text = $this->pdfText($pdf);

        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertSame(1, $this->pages($pdf));
        $this->assertStringContainsString('Produtos', $text);
        $this->assertStringContainsString('Total de registros: 2', $text);
        $this->assertStringContainsString($this->cp1252('DESCRIÇÃO'), $text);
        $this->assertStringContainsString($this->cp1252('Ação rápida'), $text);
        $this->assertStringContainsString($this->cp1252('Coração'), $text);
        $this->assertStringContainsString('1.234,56', $text, 'Cents come out as currency, as in the dompdf view.');
        $this->assertStringContainsString('0,05', $text);
        $this->assertStringContainsString('Sim', $text);
        $this->assertStringContainsString($this->cp1252('Não'), $text);
        $this->assertStringContainsString($this->cp1252('Página 1 de 1'), $text);
    }

    #[Test]
    public function many_rows_make_many_pages_with_the_header_on_each_one(): void
    {
        $now = now();
        foreach (array_chunk(range(1, 400), 100) as $chunk) {
            FpdfItem::query()->insert(array_map(fn (int $i): array => ['name' => "Item {$i}", 'status' => 'x', 'amount' => $i, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now], $chunk));
        }

        $pdf = $this->render();
        $text = $this->pdfText($pdf);
        $pages = $this->pages($pdf);

        $this->assertGreaterThan(3, $pages);
        $this->assertSame($pages, substr_count($text, $this->cp1252('DESCRIÇÃO')), 'The table header repeats on every page.');
        $this->assertStringContainsString('Item 1', $text);
        $this->assertStringContainsString('Item 400', $text);
        $this->assertStringContainsString($this->cp1252("Página {$pages} de {$pages}"), $text);
        $this->assertStringContainsString('Total de registros: 400', $text);
    }

    #[Test]
    public function the_rows_keep_the_order_of_the_query(): void
    {
        foreach (['Alfa', 'Bravo', 'Charlie'] as $name) {
            FpdfItem::create(['name' => $name, 'status' => 'x', 'amount' => 1]);
        }

        $disk = Storage::fake('local');
        (new FpdfRenderer)->store(FpdfItem::query()->orderBy('items.id', 'desc'), 'x.pdf', 'local', new PdfDocumentSpec($this->columns(), 'P', 'portrait'));
        $text = $this->pdfText((string) $disk->get('x.pdf'));

        $this->assertLessThan(strpos($text, 'Bravo'), strpos($text, 'Charlie'));
        $this->assertLessThan(strpos($text, 'Alfa'), strpos($text, 'Bravo'));
    }

    #[Test]
    public function only_the_given_columns_are_drawn(): void
    {
        FpdfItem::create(['name' => 'Visível', 'status' => 'SEGREDO', 'amount' => 777]);

        $text = $this->pdfText($this->render('portrait', [], [['field' => 'name', 'label' => 'Nome']]));

        $this->assertStringContainsString($this->cp1252('Visível'), $text);
        $this->assertStringNotContainsString('SEGREDO', $text);
        $this->assertStringNotContainsString('777', $text);
    }

    #[Test]
    public function the_orientation_sets_the_page_size(): void
    {
        FpdfItem::create(['name' => 'A', 'status' => 'x', 'amount' => 1]);

        $this->assertStringContainsString('/MediaBox [0 0 595.28 841.89]', $this->render('portrait'));
        $this->assertStringContainsString('/MediaBox [0 0 841.89 595.28]', $this->render('landscape'));
    }

    #[Test]
    public function long_text_is_wrapped_and_cut_instead_of_running_off_the_page(): void
    {
        FpdfItem::create(['name' => str_repeat('palavra ', 80), 'status' => 'x', 'amount' => 1]);
        FpdfItem::create(['name' => str_repeat('X', 90), 'status' => 'x', 'amount' => 2]);

        $text = $this->pdfText($this->render());

        $this->assertStringContainsString('...', $text);
        $this->assertStringContainsString('palavra', $text);
        $this->assertLessThan(40, substr_count($text, 'palavra'), 'A cell is cut, not printed whole.');
    }

    #[Test]
    public function the_totalizers_box_is_drawn_with_the_dompdf_formatting(): void
    {
        FpdfItem::create(['name' => 'A', 'status' => 'x', 'amount' => 1]);

        $text = $this->pdfText($this->render('portrait', [
            ['field' => 'amount', 'label' => 'Valor total', 'aggregate' => 'sum', 'value' => 1234.5],
        ]));

        $this->assertStringContainsString('Totalizadores', $text);
        $this->assertStringContainsString('Valor total (Soma)', $text);
        $this->assertStringContainsString('1.234,50', $text);
    }

    #[Test]
    public function characters_outside_windows_1252_become_a_question_mark_not_a_failure(): void
    {
        $this->assertSame($this->cp1252('Ação €'), PtahFpdf::encode('Ação €'));
        $this->assertSame('', PtahFpdf::encode(''));

        $encoded = PtahFpdf::encode('A日B');
        $this->assertStringStartsWith('A', $encoded);
        $this->assertStringEndsWith('B', $encoded);
        $this->assertStringNotContainsString('日', $encoded);
    }

    // ── The two paths that render PDFs ───────────────────────────────────────

    private function configure(): void
    {
        CrudConfig::create(['model' => FpdfItem::class, 'route' => '', 'config' => [
            'crud' => FpdfItem::class,
            'cols' => [['colsNomeFisico' => 'name', 'colsNomeLogico' => 'Nome', 'colsTipo' => 'text']],
            'permissions' => [],
        ]]);
    }

    /** @param  array<int, int|string>  $ids */
    private function putToken(string $token, array $ids, ?string $orientation = null): void
    {
        Cache::put('ptah:export:'.$token, [
            'version' => 1, 'userId' => null, 'model' => FpdfItem::class, 'ids' => $ids,
            'columns' => [['field' => 'name', 'label' => 'Nome']], 'order' => 'id', 'direction' => 'DESC',
            'format' => 'pdf', 'orientation' => $orientation,
        ], now()->addMinutes(5));
    }

    #[Test]
    public function the_synchronous_download_returns_the_fpdf_document(): void
    {
        $this->configure();
        $a = FpdfItem::create(['name' => 'Ação', 'status' => 'x', 'amount' => 1]);
        $this->putToken('tok', [$a->id], 'landscape');

        $response = $this->get(route('ptah.export.download', ['token' => 'tok']))->assertOk();

        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('attachment; filename=', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('.pdf', (string) $response->headers->get('Content-Disposition'));
        $content = (string) $response->baseResponse->getContent();
        $this->assertStringStartsWith('%PDF-', $content);
        $this->assertStringContainsString($this->cp1252('Ação'), $this->pdfText($content));
        $this->assertStringContainsString('/MediaBox [0 0 841.89 595.28]', $content);
    }

    #[Test]
    public function the_synchronous_download_with_no_rows_is_still_a_404(): void
    {
        $this->configure();
        $this->putToken('none', [999]);

        $this->get(route('ptah.export.download', ['token' => 'none']))->assertNotFound();
    }

    #[Test]
    public function the_synchronous_download_explains_a_missing_fpdf_package(): void
    {
        PdfDriver::pretendFpdfInstalled(false);
        $this->configure();
        $a = FpdfItem::create(['name' => 'A', 'status' => 'x', 'amount' => 1]);
        $this->putToken('miss', [$a->id]);

        $this->withoutExceptionHandling();

        try {
            $this->get(route('ptah.export.download', ['token' => 'miss']));
            $this->fail('A missing package must abort the download.');
        } catch (HttpException $e) {
            $this->assertSame(500, $e->getStatusCode());
            $this->assertStringContainsString('composer require setasign/fpdf', $e->getMessage());
        }
    }

    /** @param  array<int, int|string>  $ids */
    private function queuedExport(array $ids): Export
    {
        $this->configure();

        return Export::create([
            'user_id' => 1, 'company_id' => null, 'model' => FpdfItem::class, 'route' => 'items', 'format' => 'pdf', 'status' => 'queued',
            'payload' => [
                'version' => 1, 'userId' => 1, 'model' => FpdfItem::class, 'route' => 'items', 'companyId' => null,
                'ids' => $ids, 'columns' => [['field' => 'name', 'label' => 'Nome', 'type' => 'text']],
                'order' => 'id', 'direction' => 'ASC', 'format' => 'pdf',
            ],
        ]);
    }

    #[Test]
    public function the_queued_export_writes_the_fpdf_document(): void
    {
        Storage::fake('local');
        $a = FpdfItem::create(['name' => 'Fila Ação', 'status' => 'x', 'amount' => 1]);
        $export = $this->queuedExport([$a->id]);

        (new GenerateCrudExportJob($export->id))->handle();

        $export->refresh();
        $this->assertSame('done', $export->status);
        $this->assertSame(1, $export->rows);
        $content = (string) Storage::disk('local')->get((string) $export->file_path);
        $this->assertStringStartsWith('%PDF-', $content);
        $this->assertStringContainsString($this->cp1252('Fila Ação'), $this->pdfText($content));
    }

    #[Test]
    public function the_queued_export_honours_the_dompdf_driver(): void
    {
        config(['ptah.export.pdf_driver' => 'dompdf']);
        Storage::fake('local');
        $standIn = new FpdfDriverDompdfStandIn;
        $this->app->instance('dompdf.wrapper', $standIn);
        $a = FpdfItem::create(['name' => 'A', 'status' => 'x', 'amount' => 1]);

        (new GenerateCrudExportJob($this->queuedExport([$a->id])->id))->handle();

        $this->assertSame('name', $standIn->data['columns'][0]['field'], 'The dompdf view received the data.');
    }

    #[Test]
    public function the_queued_export_fails_with_the_install_hint_when_fpdf_is_missing(): void
    {
        PdfDriver::pretendFpdfInstalled(false);
        Storage::fake('local');
        $a = FpdfItem::create(['name' => 'A', 'status' => 'x', 'amount' => 1]);
        $export = $this->queuedExport([$a->id]);

        (new GenerateCrudExportJob($export->id))->handle();

        $export->refresh();
        $this->assertSame('failed', $export->status);
        $this->assertStringContainsString('composer require setasign/fpdf', (string) $export->error);
    }

    #[Test]
    public function the_queued_export_takes_more_ids_than_a_database_binds(): void
    {
        Storage::fake('local');
        $a = FpdfItem::create(['name' => 'Única', 'status' => 'x', 'amount' => 1]);
        $export = $this->queuedExport([$a->id, ...range(100000, 140000)]);

        (new GenerateCrudExportJob($export->id))->handle();

        $this->assertSame('done', $export->refresh()->status);
        $this->assertStringContainsString($this->cp1252('Única'), $this->pdfText((string) Storage::disk('local')->get((string) $export->file_path)));
    }
}
