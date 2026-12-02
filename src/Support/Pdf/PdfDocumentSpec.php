<?php

declare(strict_types=1);

namespace Ptah\Support\Pdf;

use Ptah\Support\PdfExportLayout;

/**
 * What a PDF export shows besides its rows.
 */
final class PdfDocumentSpec
{
    /**
     * @param  array<int, array<string, mixed>>  $columns  the authorized export columns (field, label, cents…)
     * @param  array<int, array<string, mixed>>  $totalizers  field, label, aggregate, value
     *                                                        ($orientation: `portrait` or `landscape`, already resolved by PdfExportLayout)
     */
    public function __construct(
        public readonly array $columns,
        public readonly string $modelName,
        public readonly string $orientation,
        public readonly array $totalizers = [],
    ) {}

    /** Body font size in px, as the dompdf view receives it. */
    public function fontSize(): int
    {
        return PdfExportLayout::fontSize(count($this->columns));
    }
}
