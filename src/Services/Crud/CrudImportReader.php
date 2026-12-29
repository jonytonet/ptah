<?php

declare(strict_types=1);

namespace Ptah\Services\Crud;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use Ptah\Support\RichText;
use Ptah\Support\Scalar;
use RuntimeException;

/**
 * Reads a spreadsheet into rows and lines its columns up with a screen's form.
 *
 * The half of CRUD import that knows nothing about Livewire: parsing, header
 * matching and turning a cell into the value the form would have sent. The
 * other half (HasCrudImport) validates each row with the screen's own rules
 * and persists through the screen's own scope, hooks and audit stamps.
 *
 * Real files, not ideal ones. A CSV saved by Excel in Brazil is `;`-separated
 * and Windows-1252; a header says "Preço" where the field is `price`; a
 * select column holds "Ativo" where the form sends `1`; a relation column
 * holds "Parafusos" where the form sends `category_id = 7`. Each of those is
 * handled here instead of becoming a row error the user cannot fix.
 */
final class CrudImportReader
{
    public const EXTENSIONS = ['csv', 'txt', 'xlsx', 'xls'];

    /**
     * @return array{headers: list<string>, rows: list<list<mixed>>}
     */
    public static function read(string $path, string $extension): array
    {
        $extension = strtolower($extension);

        if (! in_array($extension, self::EXTENSIONS, true)) {
            throw new RuntimeException("Unsupported file type .{$extension} — use ".implode(', ', self::EXTENSIONS).'.');
        }

        $table = in_array($extension, ['csv', 'txt'], true) ? self::readCsv($path) : self::readSpreadsheet($path);

        // Linhas totalmente vazias (o fim de uma planilha do Excel) nao sao dados.
        $table = array_values(array_filter($table, fn (array $row) => array_filter($row, fn ($c) => $c !== null && trim((string) $c) !== '') !== []));

        if ($table === []) {
            return ['headers' => [], 'rows' => []];
        }

        $headers = array_map(fn ($h) => trim((string) $h), array_shift($table));

        return ['headers' => $headers, 'rows' => $table];
    }

    /**
     * header index => form field, by name or label, accents and case ignored.
     *
     * @param  list<string>  $headers
     * @param  list<array<string, mixed>>  $formCols
     * @return array<int, string>
     */
    public static function autoMap(array $headers, array $formCols): array
    {
        $byKey = [];
        foreach ($formCols as $col) {
            $field = (string) ($col['colsNomeFisico'] ?? '');
            if ($field === '') {
                continue;
            }
            $byKey[self::key($field)] ??= $field;
            if (! empty($col['colsNomeLogico'])) {
                $byKey[self::key((string) $col['colsNomeLogico'])] ??= $field;
            }
        }

        $map = [];
        $taken = [];
        foreach ($headers as $i => $header) {
            $field = $byKey[self::key($header)] ?? null;
            if ($field !== null && ! isset($taken[$field])) {
                $map[$i] = $field;
                $taken[$field] = true;
            }
        }

        return $map;
    }

    /**
     * A cell as the form would have sent it, or an error message.
     *
     * @param  array<string, mixed>  $col
     * @param  (\Closure(Builder): void)|null  $scopeRelated  narrows a
     *                                                        relation lookup (the active company) — a name must never resolve to
     *                                                        another tenant's record
     * @return array{0: mixed, 1: string|null} [value, error]
     */
    public static function coerce(mixed $cell, array $col, ?\Closure $scopeRelated = null): array
    {
        if ($cell === null || (is_string($cell) && trim($cell) === '')) {
            return [null, null];
        }

        $value = is_string($cell) ? trim($cell) : $cell;
        $type = (string) ($col['colsTipo'] ?? 'text');
        $label = (string) ($col['colsNomeLogico'] ?? $col['colsNomeFisico'] ?? '');

        // select: a planilha traz o rotulo ("Ativo"); o form envia a chave.
        if (! empty($col['colsSelect']) && is_array($col['colsSelect'])) {
            $options = $col['colsSelect'];

            foreach ($options as $optLabel => $optValue) {
                // A spreadsheet FALSE cell is bool false: '' as a string (1.58.6).
                if (Scalar::text($optValue) === Scalar::text($value)) {
                    return [$optValue, null];
                }
            }
            foreach ($options as $optLabel => $optValue) {
                if (self::key((string) $optLabel) === self::key((string) $value)) {
                    return [$optValue, null];
                }
            }

            return [null, trans('ptah::ui.import_not_option', ['value' => Scalar::text($value), 'label' => $label])];
        }

        if ($type === 'richtext') {
            $text = RichText::clean(Scalar::text($value));

            return [$text === '' ? null : $text, null];
        }

        if ($type === 'boolean') {
            $k = self::key((string) $value);

            return match (true) {
                in_array($k, ['1', 'sim', 's', 'yes', 'y', 'true', 'verdadeiro', 'x'], true) => [1, null],
                in_array($k, ['0', 'nao', 'n', 'no', 'false', 'falso'], true) => [0, null],
                default => [null, trans('ptah::ui.import_not_yes_no', ['value' => Scalar::text($value), 'label' => $label])],
            };
        }

        // searchdropdown com model: a planilha traz o nome ("Parafusos"); o
        // form envia o id. Um id numerico passa direto.
        if ($type === 'searchdropdown' && ! empty($col['colsSDModel']) && ! is_numeric($value)) {
            $model = str_replace('/', '\\', (string) $col['colsSDModel']);
            $labelField = (string) ($col['colsSDLabel'] ?? 'name');
            $valueField = (string) ($col['colsSDValor'] ?? $col['colsSDValueField'] ?? 'id');

            if (! class_exists($model) || preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $labelField.$valueField) !== 1) {
                return [null, trans('ptah::ui.import_relation_unresolved', ['label' => $label, 'value' => Scalar::text($value)])];
            }

            $query = $model::query()->where($labelField, $value);
            if ($scopeRelated !== null) {
                $scopeRelated($query);
            }
            $ids = $query->limit(2)->pluck($valueField)->all();

            return match (count($ids)) {
                1 => [$ids[0], null],
                0 => [null, trans('ptah::ui.import_not_found', ['label' => $label, 'value' => Scalar::text($value)])],
                default => [null, trans('ptah::ui.import_ambiguous', ['label' => $label, 'value' => Scalar::text($value)])],
            };
        }

        // "1.234,56" numa coluna numerica sem mascara: o validador `numeric`
        // recusaria, e e assim que o Excel brasileiro exporta.
        if ($type === 'number' && is_string($value) && empty($col['colsMask']) && preg_match('/^-?[\d.]*,\d+$/', $value) === 1) {
            return [(float) str_replace(['.', ','], ['', '.'], $value), null];
        }

        // Excel guarda data como serial numerico.
        if (in_array($type, ['date', 'datetime', 'datetime-local'], true) && is_numeric($value) && (float) $value > 20000) {
            $date = Date::excelToDateTimeObject((float) $value);

            return [$type === 'date' ? $date->format('Y-m-d') : $date->format('Y-m-d H:i:s'), null];
        }

        return [$value, null];
    }

    /**
     * @return list<list<mixed>>
     */
    private static function readCsv(string $path): array
    {
        $raw = (string) file_get_contents($path);

        // BOM do Excel e encoding Windows-1252 dos CSV salvos no Brasil.
        $raw = (string) preg_replace('/^\xEF\xBB\xBF/', '', $raw);
        if (! mb_check_encoding($raw, 'UTF-8')) {
            $raw = (string) mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');
        }

        $firstLine = strtok($raw, "\r\n") ?: '';
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : (substr_count($firstLine, "\t") > substr_count($firstLine, ',') ? "\t" : ',');

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $raw);
        rewind($handle);

        $rows = [];
        while (($row = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
            $rows[] = $row;
        }
        fclose($handle);

        return $rows;
    }

    /**
     * @return list<list<mixed>>
     */
    private static function readSpreadsheet(string $path): array
    {
        // maatwebsite/excel 4 types toArray()'s first argument as
        // Concerns\Import, which 3.1 does not have. ToArray exists in both (in
        // 4 it extends Import), so this reads the same file on both series —
        // 4 is the one that installs on PHP 8.5+ (1.61.1).
        $sheets = Excel::toArray(new class implements ToArray
        {
            /** @param  array<array-key, mixed>  $array */
            public function array(array $array): void {}
        }, $path);

        return array_values($sheets[0] ?? []);
    }

    private static function key(string $s): string
    {
        return (string) preg_replace('/[^a-z0-9]/', '', strtolower(Str::ascii($s)));
    }
}
