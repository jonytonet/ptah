<?php

declare(strict_types=1);

namespace Ptah\Contracts;

use Illuminate\Database\Eloquent\Builder;
use Ptah\Support\Pdf\PdfDocumentSpec;
use Symfony\Component\HttpFoundation\Response;

/**
 * Turns the rows of an export query into a PDF (`ptah.export.pdf_driver`).
 *
 * The caller has already authorized the columns and checked that the query
 * has rows; a renderer only draws what it is given.
 */
interface PdfRenderer
{
    /** The PDF as a download response. */
    public function download(Builder $query, string $fileName, PdfDocumentSpec $spec): Response;

    /** The PDF written to `$path` on the filesystem disk `$disk`. */
    public function store(Builder $query, string $path, string $disk, PdfDocumentSpec $spec): void;
}
