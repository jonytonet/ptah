<?php

declare(strict_types=1);

namespace Ptah\Support\Pdf;

use Illuminate\Support\Facades\Log;
use Ptah\Contracts\PdfRenderer;
use Ptah\Exceptions\PdfDriverUnavailableException;

/**
 * Picks the PDF renderer from `ptah.export.pdf_driver` (env PTAH_PDF_DRIVER):
 * `fpdf` (default) or `dompdf`. Any other value is the default.
 */
final class PdfDriver
{
    public const FPDF = 'fpdf';

    public const DOMPDF = 'dompdf';

    /** Test seam: pretend setasign/fpdf is (or is not) installed. `null` = check the class. */
    private static ?bool $fpdfInstalled = null;

    /** @internal */
    public static function pretendFpdfInstalled(?bool $installed): void
    {
        self::$fpdfInstalled = $installed;
    }

    public static function name(): string
    {
        $driver = strtolower(trim((string) config('ptah.export.pdf_driver', self::FPDF)));

        return $driver === self::DOMPDF ? self::DOMPDF : self::FPDF;
    }

    /**
     * @throws PdfDriverUnavailableException when `fpdf` is chosen and setasign/fpdf is missing
     */
    public static function renderer(): PdfRenderer
    {
        if (self::name() === self::DOMPDF) {
            return new DompdfRenderer;
        }

        if (! (self::$fpdfInstalled ?? class_exists(\FPDF::class))) {
            $message = (string) __('ptah::ui.export_pdf_fpdf_missing');
            Log::error('[Ptah] '.$message);

            throw new PdfDriverUnavailableException($message);
        }

        return new FpdfRenderer;
    }
}
