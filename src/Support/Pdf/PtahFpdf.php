<?php

declare(strict_types=1);

namespace Ptah\Support\Pdf;

/**
 * The FPDF page of a Ptah export: a title, a table whose header repeats on
 * every page, a footer with the page number and a totalizers box.
 *
 * FPDF's core fonts are Windows-1252: every text goes through encode(), so
 * Portuguese accents render; a character outside cp1252 (Cyrillic, CJK,
 * emoji…) becomes `?`. Rows are drawn one at a time, so the caller can stream
 * them from the database.
 */
final class PtahFpdf extends \FPDF
{
    /** A cell longer than this many lines is cut with "...". */
    private const MAX_LINES = 4;

    private const MARGIN = 10.0;

    private const PAD_X = 1.2;

    private const PAD_Y = 1.0;

    /** @var list<float> */
    private array $widths = [];

    /** @var list<string> */
    private array $headers = [];

    private float $lineHeight;

    private int $rowIndex = 0;

    /** `{p}` is replaced by the page number; FPDF itself replaces `{nb}`. */
    public function __construct(string $orientation, private readonly float $fontPt, private readonly string $pageTemplate)
    {
        parent::__construct($orientation === 'landscape' ? 'L' : 'P', 'mm', 'A4');

        $this->lineHeight = $fontPt * 0.3528 * 1.4;
        $this->SetMargins(self::MARGIN, self::MARGIN, self::MARGIN);
        $this->SetAutoPageBreak(false);
        $this->AliasNbPages();
        $this->SetCreator('Ptah');
    }

    /** UTF-8 → Windows-1252, the encoding of FPDF's core fonts. */
    public static function encode(string $text): string
    {
        if ($text === '') {
            return '';
        }

        $converted = function_exists('iconv') ? @iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $text) : false;

        if (is_string($converted)) {
            return $converted;
        }

        return mb_convert_encoding($text, 'Windows-1252', 'UTF-8');
    }

    /** Width available to the table, in mm. */
    public function usableWidth(): float
    {
        return $this->w - 2 * self::MARGIN;
    }

    public function title(string $title, string $meta): void
    {
        $this->AddPage();
        $this->SetTextColor(15, 23, 42);
        $this->SetFont('Helvetica', 'B', 14);
        $this->Cell(0, 7, self::encode($title), 0, 1);
        $this->SetFont('Helvetica', '', 7);
        $this->SetTextColor(100, 116, 139);
        $this->Cell(0, 5, self::encode($meta), 0, 1);
        $this->SetDrawColor(100, 116, 139);
        $this->SetLineWidth(0.5);
        $this->Line(self::MARGIN, $this->GetY() + 1, $this->w - self::MARGIN, $this->GetY() + 1);
        $this->SetLineWidth(0.2);
        $this->SetY($this->GetY() + 4);
    }

    /**
     * @param  list<string>  $headers  already upper-cased UTF-8
     * @param  list<float>  $widths  mm, summing to usableWidth()
     */
    public function startTable(array $headers, array $widths): void
    {
        $this->headers = $headers;
        $this->widths = $widths;
        $this->tableHeader();
    }

    /** @param  list<string>  $cells  UTF-8 */
    public function tableRow(array $cells): void
    {
        $this->SetFont('Helvetica', '', $this->fontPt);

        $lines = [];
        $max = 1;
        foreach ($this->widths as $i => $width) {
            $lines[$i] = $this->wrap(self::encode($cells[$i] ?? ''), $width);
            $max = max($max, count($lines[$i]));
        }

        $height = $max * $this->lineHeight + 2 * self::PAD_Y;

        if ($this->GetY() + $height > $this->bottom()) {
            $this->AddPage();
            $this->tableHeader();
            $this->SetFont('Helvetica', '', $this->fontPt);
        }

        $y = $this->GetY();
        $total = array_sum($this->widths);

        if ($this->rowIndex++ % 2 === 1) {
            $this->SetFillColor(248, 250, 252);
            $this->Rect(self::MARGIN, $y, $total, $height, 'F');
        }

        $this->SetTextColor(30, 41, 59);
        $this->drawCells($lines, $y);

        $this->SetDrawColor(226, 232, 240);
        $this->Line(self::MARGIN, $y + $height, self::MARGIN + $total, $y + $height);
        $this->SetY($y + $height);
    }

    /** @param  list<array{0: string, 1: string}>  $items  label, value (UTF-8) */
    public function totalizers(string $heading, array $items): void
    {
        $rowHeight = 6.0;
        $boxHeight = 10 + count($items) * $rowHeight;

        $this->SetY($this->GetY() + 8);
        if ($this->GetY() + $boxHeight > $this->bottom()) {
            $this->AddPage();
        }

        $top = $this->GetY();
        $inner = $this->usableWidth() - 6;
        $this->SetFillColor(248, 250, 252);
        $this->SetDrawColor(203, 213, 225);
        $this->Rect(self::MARGIN, $top, $this->usableWidth(), $boxHeight, 'DF');

        $this->SetXY(self::MARGIN + 3, $top + 2);
        $this->SetFont('Helvetica', 'B', 10);
        $this->SetTextColor(15, 23, 42);
        $this->Cell($inner, 6, self::encode($heading), 0, 1);

        foreach ($items as [$label, $value]) {
            $this->SetX(self::MARGIN + 3);
            $this->SetFont('Helvetica', '', 8);
            $this->SetTextColor(71, 85, 105);
            $this->Cell($inner * 0.7, $rowHeight, self::encode($label), 0, 0);
            $this->SetFont('Helvetica', 'B', 9);
            $this->SetTextColor(15, 23, 42);
            $this->Cell($inner * 0.3, $rowHeight, self::encode($value), 0, 1, 'R');
        }
    }

    public function Footer(): void
    {
        $this->SetY(-10);
        $this->SetFont('Helvetica', '', 8);
        $this->SetTextColor(148, 163, 184);
        $this->Cell(0, 5, self::encode(str_replace('{p}', (string) $this->PageNo(), $this->pageTemplate)), 0, 0, 'C');
    }

    private function bottom(): float
    {
        return $this->h - 15;
    }

    private function tableHeader(): void
    {
        $y = $this->GetY();
        $this->SetFont('Helvetica', 'B', $this->fontPt);

        $lines = [];
        $max = 1;
        foreach ($this->widths as $i => $width) {
            $lines[$i] = $this->wrap(self::encode($this->headers[$i] ?? ''), $width);
            $max = max($max, count($lines[$i]));
        }

        $height = $max * $this->lineHeight + 2 * self::PAD_Y + 1;
        $total = array_sum($this->widths);

        $this->SetFillColor(241, 245, 249);
        $this->Rect(self::MARGIN, $y, $total, $height, 'F');
        $this->SetTextColor(15, 23, 42);
        $this->drawCells($lines, $y);

        $this->SetDrawColor(203, 213, 225);
        $this->SetLineWidth(0.4);
        $this->Line(self::MARGIN, $y + $height, self::MARGIN + $total, $y + $height);
        $this->SetLineWidth(0.2);
        $this->SetY($y + $height);
        $this->rowIndex = 0;
    }

    /** @param  array<int, list<string>>  $lines  the wrapped text of each column */
    private function drawCells(array $lines, float $y): void
    {
        $x = self::MARGIN;

        foreach ($lines as $i => $cell) {
            foreach ($cell as $n => $line) {
                $this->Text($x + self::PAD_X, $y + self::PAD_Y + $n * $this->lineHeight + $this->lineHeight * 0.72, $line);
            }

            $x += $this->widths[$i];
        }
    }

    /**
     * Breaks `$text` (cp1252, so one byte per character) into lines that fit
     * `$width`; beyond MAX_LINES the last line ends in "...".
     *
     * @return list<string>
     */
    private function wrap(string $text, float $width): array
    {
        $max = $width - 2 * self::PAD_X;

        if ($text === '' || (! str_contains($text, "\n") && ! str_contains($text, "\r") && $this->GetStringWidth($text) <= $max)) {
            return [$text];
        }

        $lines = [];

        foreach (preg_split('/\r\n|\r|\n/', $text) ?: [] as $paragraph) {
            $line = '';

            foreach (explode(' ', $paragraph) as $word) {
                $candidate = $line === '' ? $word : $line.' '.$word;

                if ($this->GetStringWidth($candidate) <= $max) {
                    $line = $candidate;

                    continue;
                }

                if ($line !== '') {
                    $lines[] = $line;
                    $line = '';
                }

                while (strlen($word) > 1 && $this->GetStringWidth($word) > $max) {
                    $fit = $this->longestPrefix($word, $max);
                    $lines[] = substr($word, 0, $fit);
                    $word = substr($word, $fit);
                }

                $line = $word;
            }

            $lines[] = $line;

            if (count($lines) > self::MAX_LINES) {
                break;
            }
        }

        if (count($lines) <= self::MAX_LINES) {
            return $lines;
        }

        $lines = array_slice($lines, 0, self::MAX_LINES);
        $last = rtrim($lines[self::MAX_LINES - 1]);

        while ($last !== '' && $this->GetStringWidth($last.'...') > $max) {
            $last = substr($last, 0, -1);
        }

        $lines[self::MAX_LINES - 1] = $last.'...';

        return $lines;
    }

    /** How many leading bytes of `$word` fit in `$max` (at least 1). */
    private function longestPrefix(string $word, float $max): int
    {
        $low = 1;
        $high = strlen($word) - 1;

        while ($low < $high) {
            $mid = intdiv($low + $high + 1, 2);

            if ($this->GetStringWidth(substr($word, 0, $mid)) <= $max) {
                $low = $mid;
            } else {
                $high = $mid - 1;
            }
        }

        return $low;
    }
}
