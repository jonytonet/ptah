<?php

declare(strict_types=1);

namespace Ptah\Support\Pdf;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Ptah\Contracts\PdfRenderer;
use Ptah\Support\Scalar;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * The PDF drawn by setasign/fpdf. Same content as the dompdf view — title,
 * only the exported columns, the cells formatted the same way, the header row
 * on every page, page numbers, the totalizers box — but the rows are streamed
 * from the database in chunks and drawn one by one, so a stock list of a
 * thousand pages stays within a few dozen MB where dompdf (which builds the
 * whole HTML document and DOM in memory) gives up.
 *
 * FPDF's core fonts are Windows-1252: see PtahFpdf for the limitation.
 */
final class FpdfRenderer implements PdfRenderer
{
    /** Rows read per query while streaming. */
    private const CHUNK = 500;

    /** Rows measured to share the page width among the columns. */
    private const SAMPLE = 100;

    public function download(Builder $query, string $fileName, PdfDocumentSpec $spec): Response
    {
        $ascii = str_replace('%', '', Str::ascii($fileName));

        return new Response($this->render($query, $spec), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $fileName, $ascii),
        ]);
    }

    public function store(Builder $query, string $path, string $disk, PdfDocumentSpec $spec): void
    {
        Storage::disk($disk)->put($path, $this->render($query, $spec));
    }

    private function render(Builder $query, PdfDocumentSpec $spec): string
    {
        $query = clone $query;
        $total = (clone $query)->reorder()->count();
        $columns = $spec->columns;

        // No column list (never reached by the controllers, which fail closed):
        // every attribute of the first row, like the dompdf view.
        if ($columns === []) {
            $first = (clone $query)->first();
            $columns = array_map(fn (string $field): array => ['field' => $field], array_keys($first?->toArray() ?? []));
        }

        // Paging by offset needs a total order: the listing's sort, then the key.
        $key = $query->getModel()->getQualifiedKeyName();
        $ordered = array_filter($query->getQuery()->orders ?? [], fn (array $order): bool => ($order['column'] ?? null) === $key);
        if ($ordered === []) {
            $query->orderBy($key);
        }

        $headers = array_map(function (array $column): string {
            $label = (string) ($column['label'] ?? '');

            return mb_strtoupper($label !== '' ? $label : ucwords(str_replace('_', ' ', (string) ($column['field'] ?? ''))));
        }, $columns);

        $pdf = new PtahFpdf(
            $spec->orientation,
            max(5.0, $spec->fontSize() * 0.75),
            (string) trans('ptah::ui.export_page_of', ['page' => '{p}', 'total' => '{nb}']),
        );

        $started = false;
        $sample = [];

        foreach ($query->lazy(self::CHUNK) as $row) {
            $cells = $this->cells($row, $columns);

            if ($started) {
                $pdf->tableRow($cells);

                continue;
            }

            $sample[] = $cells;

            if (count($sample) >= self::SAMPLE) {
                $this->start($pdf, $spec, $total, $headers, $sample);
                $started = true;
                $sample = [];
            }
        }

        if (! $started) {
            $this->start($pdf, $spec, $total, $headers, $sample);
        }

        if ($spec->totalizers !== []) {
            $pdf->totalizers((string) __('ptah::ui.export_totalizers'), array_map(fn (array $t): array => [
                ((string) ($t['label'] ?? '')).' ('.__('ptah::ui.export_'.($t['aggregate'] ?? '')).')',
                is_numeric($t['value'] ?? null) ? number_format((float) $t['value'], 2, ',', '.') : (string) ($t['value'] ?? ''),
            ], $spec->totalizers));
        }

        return $pdf->Output('S');
    }

    /**
     * Title, table header and the rows already read for measuring.
     *
     * @param  list<string>  $headers
     * @param  list<list<string>>  $sample
     */
    private function start(PtahFpdf $pdf, PdfDocumentSpec $spec, int $total, array $headers, array $sample): void
    {
        $pdf->title($spec->modelName, __('ptah::ui.export_date').': '.now()->format('d/m/Y H:i:s').' | '.__('ptah::ui.export_total_records').': '.$total);

        // Width follows the text: the longest of the header and the sampled
        // cells, kept between 4 and 30 characters so no column starves or hogs.
        $weights = [];
        foreach ($headers as $i => $header) {
            $longest = mb_strlen($header);
            foreach ($sample as $cells) {
                $longest = max($longest, mb_strlen($cells[$i]));
            }

            $weights[$i] = (float) min(30, max(4, $longest));
        }

        $sum = array_sum($weights);
        $widths = array_map(fn (float $w): float => $pdf->usableWidth() * $w / $sum, $weights);

        $pdf->startTable($headers, array_values($widths));

        foreach ($sample as $cells) {
            $pdf->tableRow($cells);
        }
    }

    /**
     * The cell texts of a row — the same rules as exports/pdf.blade.php.
     *
     * @param  array<int, array<string, mixed>>  $columns
     * @return list<string>
     */
    private function cells(mixed $row, array $columns): array
    {
        $cells = [];

        foreach ($columns as $column) {
            $value = Scalar::of(data_get($row, (string) ($column['field'] ?? '')));

            $cells[] = match (true) {
                ! empty($column['cents']) && is_numeric($value) => number_format((float) $value / 100, 2, ',', '.'),
                $value instanceof \DateTimeInterface => $value->format('d/m/Y H:i:s'),
                is_bool($value) => $value ? 'Sim' : 'Não',
                is_string($value) && mb_strlen($value) > 100 => mb_substr($value, 0, 100).'...',
                is_array($value) || is_object($value) => (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                default => (string) ($value ?? '-'),
            };
        }

        return $cells;
    }
}
