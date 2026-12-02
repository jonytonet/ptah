<?php

declare(strict_types=1);

namespace Ptah\Support\Pdf;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Ptah\Contracts\PdfRenderer;
use Symfony\Component\HttpFoundation\Response;

/**
 * The original PDF: the `ptah::exports.pdf` view through barryvdh/laravel-dompdf.
 * It loads every row into memory — fine for a few thousand, not for a
 * 1,000-page stock list (see FpdfRenderer).
 */
final class DompdfRenderer implements PdfRenderer
{
    public function download(Builder $query, string $fileName, PdfDocumentSpec $spec): Response
    {
        return $this->document($query, $spec)->download($fileName);
    }

    public function store(Builder $query, string $path, string $disk, PdfDocumentSpec $spec): void
    {
        $this->document($query, $spec)->save($path, $disk);
    }

    /** @return \Barryvdh\DomPDF\PDF  (no native type: the tests bind a stand-in wrapper) */
    private function document(Builder $query, PdfDocumentSpec $spec)
    {
        return Pdf::loadView('ptah::exports.pdf', [
            'data' => $query->get(),
            'columns' => $spec->columns,
            'modelName' => $spec->modelName,
            'date' => now()->format('d/m/Y H:i:s'),
            'totalizers' => $spec->totalizers,
            'fontSize' => $spec->fontSize(),
        ])->setPaper('a4', $spec->orientation);
    }
}
