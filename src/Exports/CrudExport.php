<?php

namespace Ptah\Exports;

use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Ptah\Support\ExportCell;

class CrudExport extends DefaultValueBinder implements FromQuery, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithMapping, WithStyles
{
    /** The column types whose text is a number in the sheet (`2,50` sums); the others stay text. */
    private const NUMERIC_TYPES = ['number', 'integer', 'decimal', 'money', 'currency'];

    protected Builder $query;

    protected array $columns = [];

    public function __construct(Builder $query, array $columns = [])
    {
        $this->query = $query;
        $this->columns = $columns;
    }

    /**
     * A text column keeps its text (1.67.7): PhpSpreadsheet turned every
     * numeric-looking string into a number, so a CPF, a phone or a zip code
     * (`01234567890`) lost its leading zero and became `1234567890`.
     */
    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (is_string($value) && $value !== '' && $this->columns !== [] && $cell->getRow() > 1) {
            $column = $this->columns[Coordinate::columnIndexFromString($cell->getColumn()) - 1] ?? null;
            if (is_array($column) && empty($column['cents']) && ! in_array((string) ($column['type'] ?? ''), self::NUMERIC_TYPES, true)) {
                $cell->setValueExplicit($value, DataType::TYPE_STRING);

                return true;
            }
        }

        return parent::bindValue($cell, $value);
    }

    /**
     * Query para buscar os dados
     */
    public function query(): Builder
    {
        return $this->query;
    }

    /**
     * Cabeçalhos das colunas
     */
    public function headings(): array
    {
        // Se não foram passadas colunas específicas, pegar todas do primeiro registro
        if (empty($this->columns)) {
            $first = $this->query->first();

            if (! $first) {
                return [];
            }

            return array_map(function ($column) {
                return ucwords(str_replace('_', ' ', $column));
            }, array_keys($first->toArray()));
        }

        // Usar labels das colunas visíveis (se label vazio, usar field formatado)
        return array_map(function ($col) {
            $label = $col['label'] ?? '';

            // Se label estiver vazio, usar o field formatado
            if (empty($label)) {
                $field = $col['field'] ?? '';

                return ucwords(str_replace('_', ' ', $field));
            }

            return $label;
        }, $this->columns);
    }

    /**
     * Mapear cada linha
     */
    public function map($row): array
    {
        $mapped = [];

        // Se não foram passadas colunas específicas, usar todas
        if (empty($this->columns)) {
            $fields = array_keys($row->toArray());

            foreach ($fields as $field) {
                $mapped[] = $this->formatValue($row->{$field});
            }

            return $mapped;
        }

        // Usar apenas as colunas visíveis
        foreach ($this->columns as $column) {
            $value = ExportCell::value($row, $column);

            // A money column kept in cents (colsRendererCents, 1.57.0): the
            // sheet gets the amount in currency units, still a number.
            if (! empty($column['cents']) && is_numeric($value)) {
                $value = (float) $value / 100;
            }

            $mapped[] = $this->formatValue($value, $column['type'] ?? '', ExportCell::dateFormat($column));
        }

        return $mapped;
    }

    /**
     * Formatar valor para exportação
     */
    protected function formatValue($value, string $type = '', string $dateFormat = 'd/m/Y H:i:s')
    {
        // Formatar datas (`d/m/Y` numa coluna `date`, 1.67.7)
        if ($value instanceof \DateTimeInterface) {
            return $value->format($dateFormat);
        }

        // Formatar booleanos
        if (is_bool($value)) {
            return ExportCell::bool($value);
        }

        // Formatar valores de select/enum se necessário
        if ($type === 'select' && is_numeric($value)) {
            // Aqui poderia buscar o label do select, mas por ora retorna o valor
            return $value;
        }

        // Formula injection: este export é sempre .xlsx escrito via PhpSpreadsheet
        // (nunca CSV — ver GenerateCrudExportJob), e o DefaultValueBinder só
        // classifica como TYPE_FORMULA valores começando com "=". Prefixos como
        // "+", "-" e "@" já são gravados como TYPE_STRING — e o apóstrofo, num
        // .xlsx programático, fica LITERAL e visível na célula, corrompendo
        // telefones ("+55 11 ...") e handles ("@user"). Por isso o guard cobre
        // apenas "=". Se um dia houver export CSV, a lista precisa voltar a
        // =, +, -, @, TAB, CR (OWASP) naquele caminho.
        if (is_string($value) && str_starts_with($value, '=')) {
            return "'".$value;
        }

        // Outros valores
        return $value ?? '';
    }

    /**
     * Estilos para o cabeçalho
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'size' => 12,
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'E2E8F0'],
                ],
            ],
        ];
    }
}
