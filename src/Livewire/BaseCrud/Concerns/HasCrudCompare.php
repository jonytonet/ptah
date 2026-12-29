<?php

declare(strict_types=1);

namespace Ptah\Livewire\BaseCrud\Concerns;

use Ptah\Support\ServerOnly;

/**
 * Compares the selected records side by side (1.73.0): one line per field, one
 * column per record, each cell as the listing draws it.
 *
 * Off by default: `compare.enabled` in the config of the screen, or
 * `ptah.crud.compare` for every screen. The ids are client input, so they are
 * read through the query of the listing (company, locked filters, search,
 * trash), and only the columns this user may read are compared.
 */
trait HasCrudCompare
{
    public const COMPARE_MIN = 2;

    public const COMPARE_MAX = 10;

    public bool $showCompareModal = false;

    #[ServerOnly]
    public function compareEnabled(): bool
    {
        // With groupBy a row is not a record.
        return (bool) ($this->crudConfig['compare']['enabled'] ?? config('ptah.crud.compare', false))
            && empty($this->crudConfig['groupBy'])
            && $this->authorizeCrudAction('read') && $this->crudConfigAllows('read');
    }

    public function openCompare(): void
    {
        if (! $this->compareEnabled()) {
            return;
        }

        $this->showCompareModal = $this->comparison($this->selectedRows) !== null;

        if (! $this->showCompareModal) {
            $this->dispatch('ptah-toast', title: trans('ptah::ui.compare_choose', ['min' => self::COMPARE_MIN, 'max' => self::COMPARE_MAX]), color: 'warn');
        }
    }

    public function closeCompare(): void
    {
        $this->showCompareModal = false;
    }

    /**
     * The records in the order of the ids, or null when they are not 2 to 10
     * records of this listing.
     *
     * @param  array<int, mixed>  $ids
     * @return array{records: list<array{id: mixed}>, fields: list<array{field: string, label: string, same: bool, cells: list<string>}>}|null
     */
    #[ServerOnly]
    public function comparison(array $ids): ?array
    {
        $ids = array_values(array_unique(array_map('strval', array_filter($ids, 'is_scalar'))));
        $model = $this->resolveEloquentModel();

        if ($model === null || count($ids) < self::COMPARE_MIN || count($ids) > self::COMPARE_MAX) {
            return null;
        }

        [$query] = $this->buildBaseQuery($model);
        // PostgreSQL refuses to compare "abc" to a number.
        $keys = $model->getKeyType() === 'int' ? array_values(preg_grep('/^\d{1,18}$/D', $ids) ?: []) : $ids;
        $records = $query->whereIn($model->getQualifiedKeyName(), $keys)->get()
            ->unique(fn ($record) => $record->getKey())
            ->sortBy(fn ($record) => array_search((string) $record->getKey(), $ids, true))
            ->values();

        if ($records->count() < self::COMPARE_MIN) {
            return null;
        }

        $fields = [];
        foreach ($this->comparableColumns() as $col) {
            $cells = $records->map(fn ($record): string => $this->listingCell($col + ['_wholeText' => true], $record))->all();
            $field = (string) ($col['colsNomeFisico'] ?? '');
            $fields[] = [
                'field' => $field,
                'label' => (string) ($col['colsNomeLogico'] ?? $field),
                'same' => count(array_unique($cells)) === 1,
                'cells' => $cells,
            ];
        }

        return ['records' => $records->map(fn ($record): array => ['id' => $record->getKey()])->all(), 'fields' => $fields];
    }

    /**
     * Every column the user may read, in their order: the ones they took off
     * the listing too, since what differs may be there.
     *
     * @return list<array<string, mixed>>
     */
    private function comparableColumns(): array
    {
        $visible = $this->formDataColumns;
        $this->formDataColumns = [];

        try {
            $cols = $this->getVisibleColumns();
        } finally {
            $this->formDataColumns = $visible;
        }

        return array_values(array_filter($cols, static fn (array $col): bool => ! in_array($col['colsTipo'] ?? '', ['action', 'password'], true)
            && ($col['colsNomeFisico'] ?? '') !== ''));
    }
}
