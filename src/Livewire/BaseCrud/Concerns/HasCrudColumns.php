<?php

declare(strict_types=1);

namespace Ptah\Livewire\BaseCrud\Concerns;

use Ptah\Support\ManyToMany;
use Ptah\Support\Repeater;
use Ptah\Support\ServerOnly;

/**
 * Handles column visibility, ordering, and width preferences.
 *
 * formDataColumns structure: [fieldName => bool]   (true = visible, false = hidden)
 */
trait HasCrudColumns
{
    // ── Reorder / resize ───────────────────────────────────────────────────────

    /**
     * Saves the new column order after a user drag-and-drop.
     * Called via $wire.call('reorderColumns', ['field1', 'field2', ...]) from JS.
     */
    public function reorderColumns(array $newOrder): void
    {
        $this->columnOrder = $newOrder;
        $this->savePreferences();
    }

    /**
     * The header drag (_scripts.blade.php) knows only the columns on screen:
     * their new order goes into the slots they hold in the full order, so a
     * hidden column and `id` keep their place instead of falling to the end
     * of the saved order (1.69.0). Same slot rule as moveColumn().
     *
     * @param  array<int, mixed>  $visibleOrder
     */
    public function reorderVisibleColumns(array $visibleOrder): void
    {
        $full = $this->columnMenuOrder();
        $given = array_values(array_unique(array_filter(
            $visibleOrder,
            fn ($field) => is_string($field) && in_array($field, $full, true)
        )));

        if ($given === []) {
            return;
        }

        $slots = array_flip($given);
        $next = 0;
        $order = [];
        foreach ($full as $item) {
            $order[] = isset($slots[$item]) ? $given[$next++] : $item;
        }

        $this->reorderColumns($order);
    }

    /**
     * Saves the width of a column resized by the user.
     * Called via $wire.call('saveColumnWidth', 'field', 150) from JS. A null
     * width is the double-click on the resize edge (_scripts.blade.php): the
     * column goes back to its natural width, so the saved one is forgotten —
     * typed `int`, that call was a TypeError and the reset never persisted.
     */
    public function saveColumnWidth(string $column, ?int $width): void
    {
        if ($width === null) {
            unset($this->columnWidths[$column]);
        } else {
            $this->columnWidths[$column] = max(60, $width);
        }
        $this->savePreferences();
    }

    // ── Column visibility initialisation ──────────────────────────────────────

    /**
     * Initialises the visibility map from the CrudConfig columns.
     * Merges with any already-loaded preferences (preserves user choices).
     */
    protected function initFormDataColumns(): void
    {
        $defaults = [];

        foreach ($this->crudConfig['cols'] ?? [] as $col) {
            $field = $col['colsNomeFisico'] ?? null;
            if ($field) {
                $defaults[$field] = $this->ptahBool($col['colsVisibleList'] ?? true);
            }
        }

        // Merge with saved preferences (user choices take priority)
        $this->formDataColumns = array_merge($defaults, $this->formDataColumns);
        $this->updateHiddenColumnsCount();
    }

    // ── Visibility toggles ────────────────────────────────────────────────────

    /**
     * Persists the current visibility state after the user changes a toggle.
     * The actual values are already updated by Livewire via wire:model on formDataColumns.
     */
    public function updateColumns(): void
    {
        $this->updateHiddenColumnsCount();
        $this->savePreferences();
    }

    public function showAllColumns(): void
    {
        foreach ($this->formDataColumns as $field => $_) {
            $this->formDataColumns[$field] = true;
        }
        $this->hiddenColumnsCount = 0;
        $this->savePreferences();
    }

    public function hideAllColumns(): void
    {
        foreach ($this->formDataColumns as $field => $_) {
            $this->formDataColumns[$field] = false;
        }
        $this->updateHiddenColumnsCount();
        $this->savePreferences();
    }

    public function resetColumnsToDefault(): void
    {
        foreach ($this->formDataColumns as $field => $_) {
            $this->formDataColumns[$field] = true;
        }
        $this->hiddenColumnsCount = 0;
        $this->savePreferences();
    }

    // ── Columns menu (1.69.0) ─────────────────────────────────────────────────

    /**
     * "Reset layout" of the columns menu: every column visible, no saved
     * order, no saved widths — what `POST /crud/{screen}/columns/reset` does
     * for the React and Vue screens, in the same preferences record.
     */
    public function resetColumnLayout(): void
    {
        $this->columnOrder = [];
        $this->columnWidths = [];
        $this->resetColumnsToDefault();
    }

    /**
     * Moves one column of the menu to another menu position (the ↑/↓ buttons
     * and the drag inside the menu). The columns the menu does not list (`id`)
     * keep their place, and the hidden ones keep theirs too — the header drag
     * only knows the visible columns. Same rule as ptah-ui's `moveColumn()`.
     */
    public function moveColumn(string $field, int $to): void
    {
        $shown = array_column($this->columnMenu(), 'field');
        $from = array_search($field, $shown, true);

        if ($from === false || $to < 0 || $to >= count($shown) || $from === $to) {
            return;
        }

        $moved = $shown;
        array_splice($moved, $from, 1);
        array_splice($moved, $to, 0, [$field]);

        $slots = array_flip($shown);
        $next = 0;
        $order = [];
        foreach ($this->columnMenuOrder() as $item) {
            $order[] = isset($slots[$item]) ? $moved[$next++] : $item;
        }

        $this->reorderColumns($order);
    }

    /**
     * Every column the user may show or hide, in the order the user sees
     * them, with its label: the columns menu of every stack (the Livewire
     * toolbar and `GET /crud/{screen}/columns`). Action columns, `id`, a
     * column the model `$hidden`s and a denied column are not offered.
     *
     * @return list<array{field: string, label: string, visible: bool}>
     */
    #[ServerOnly]
    public function columnMenu(): array
    {
        $labels = [];
        foreach ($this->crudConfig['cols'] ?? [] as $col) {
            $field = (string) ($col['colsNomeFisico'] ?? '');
            if ($field !== '' && $field !== 'id' && ($col['colsTipo'] ?? '') !== 'action' && array_key_exists($field, $this->formDataColumns)) {
                $labels[$field] = (string) ($col['colsNomeLogico'] ?? $field);
            }
        }

        $out = [];
        foreach ($this->columnMenuOrder() as $field) {
            if (isset($labels[$field])) {
                $out[] = ['field' => $field, 'label' => $labels[$field], 'visible' => (bool) $this->formDataColumns[$field]];
            }
        }

        return $out;
    }

    /**
     * Every field of the visibility map the user may arrange, in display
     * order: the saved order first, then the rest as the config lists them —
     * ptah-ui's `fullOrder()` over the API's `preferences.columns`.
     *
     * @return list<string>
     */
    protected function columnMenuOrder(): array
    {
        // The screen's data columns (a key of the map may be another screen's
        // of the same model), minus what the model `$hidden`s.
        $columns = [];
        foreach ($this->crudConfig['cols'] ?? [] as $col) {
            $field = (string) ($col['colsNomeFisico'] ?? '');
            if ($field !== '' && ($col['colsTipo'] ?? '') !== 'action') {
                $columns[$field] = true;
            }
        }
        foreach ($this->hiddenModelAttributes() as $hidden) {
            unset($columns[$hidden]);
        }
        $known = array_values(array_filter(
            array_map('strval', array_keys($this->formDataColumns)),
            fn (string $field) => isset($columns[$field])
        ));

        $saved = array_values(array_unique(array_filter(
            $this->columnOrder,
            fn ($field) => is_string($field) && in_array($field, $known, true)
        )));

        return array_merge($saved, array_values(array_diff($known, $saved)));
    }

    // ── Counts ────────────────────────────────────────────────────────────────

    protected function updateHiddenColumnsCount(): void
    {
        // A denied column (see ColumnPermissionService) never ends up in
        // crudConfig['cols'], but a stale saved preference from before the
        // column was gated can still carry the key — strip it so it neither
        // inflates/deflates the count nor lingers in the column-visibility
        // dropdown. Purely cosmetic: getVisibleColumns() already filters by
        // crudConfig['cols'], so the column itself never renders regardless.
        foreach ($this->deniedColumns as $denied) {
            unset($this->formDataColumns[$denied]);
        }

        // Over the columns the user can arrange (1.69.0): an action column or
        // a `$hidden` attribute is no column of the menu, and the React/Vue
        // badge (the API's `preferences.columns`) never counted them.
        $this->hiddenColumnsCount = count(array_filter(
            $this->columnMenuOrder(),
            fn (string $field) => ! $this->formDataColumns[$field]
        ));
    }

    // ── Visible column list ───────────────────────────────────────────────────

    /**
     * Returns the visible column definitions applying formDataColumns visibility
     * and columnOrder saved by the user.
     *
     * @return array<int, array<string, mixed>>
     */
    /**
     * The visible columns a user can actually sort by, as
     * `[['field' => ..., 'sortBy' => ..., 'label' => ...], ...]`.
     *
     * Single source of truth for BOTH the clickable table headers and the card
     * view's sort select. They used to disagree by construction: the header
     * computed sortability inline in the Blade and the card view offered no
     * sorting at all, so switching to cards silently froze the listing on
     * whatever the table had last chosen — the exact complaint that produced
     * this method.
     *
     * The criteria mirror what the table header has always applied:
     *   - action columns are not data and cannot be ordered;
     *   - a dotted field ('customer.name') is a relation display column whose
     *     ORDER BY is resolved through a JOIN only when colsOrderBy names a
     *     real column, so it is not offered raw;
     *   - colsMetodoCustom is computed in PHP after the query, so the database
     *     has nothing to order by;
     *   - a column denied by column permissions must not even be namable, or
     *     the select becomes an oracle for data the user cannot read.
     *
     * @return array<int, array{field: string, sortBy: string, label: string}>
     */
    #[ServerOnly]
    public function sortableColumns(): array
    {
        $out = [];

        foreach ($this->getVisibleColumns() as $col) {
            $field = (string) ($col['colsNomeFisico'] ?? '');

            if ($field === '' || ($col['colsTipo'] ?? '') === 'action') {
                continue;
            }

            if (str_contains($field, '.') || ! empty($col['colsMetodoCustom']) || Repeater::is($col) || ManyToMany::is($col)) {
                continue;
            }

            if (in_array($field, $this->deniedColumns, true)) {
                continue;
            }

            // A column that only shows a nested relation (colsRelacaoNested,
            // `agent_zone` → agent.zone.name) has nothing to order by: it was
            // offered as sortable and ORDER BY a column the table does not
            // have broke the listing (1.67.6). colsOrderBy still makes it one.
            if (! empty($col['colsRelacaoNested']) && empty($col['colsOrderBy']) && ! $this->isRealColumn($field)) {
                continue;
            }

            $out[] = [
                'field' => $field,
                'sortBy' => (string) ($col['colsOrderBy'] ?? $field),
                'label' => (string) ($col['colsNomeLogico'] ?? $field),
            ];
        }

        return $out;
    }

    #[ServerOnly]
    public function getVisibleColumns(): array
    {
        $cols = $this->crudConfig['cols'] ?? [];

        // 0. Never an attribute the model hides: `colsVisibleList=false` is a
        // default the user can undo ("show all columns"), and a form-only
        // `password` column then listed the hash — the cell reads through
        // getAttribute(), which ignores $hidden (audit of 28/09/2026, 1.41.10).
        $hidden = $this->hiddenModelAttributes();
        if ($hidden !== []) {
            $cols = array_values(array_filter($cols, fn ($col) => ($col['colsTipo'] ?? '') === 'action'
                || ! in_array((string) ($col['colsNomeFisico'] ?? ''), $hidden, true)));
        }

        // 1. Filter by visibility map
        if (! empty($this->formDataColumns)) {
            $cols = array_values(array_filter($cols, function ($col) {
                $field = $col['colsNomeFisico'] ?? '';

                return $this->formDataColumns[$field] ?? true;
            }));
        }

        // 2. Apply saved column order (action columns always go last)
        if (! empty($this->columnOrder)) {
            $actionCols = array_values(array_filter($cols, fn ($c) => ($c['colsTipo'] ?? '') === 'action'));
            $dataCols = array_values(array_filter($cols, fn ($c) => ($c['colsTipo'] ?? '') !== 'action'));

            $colMap = [];
            foreach ($dataCols as $col) {
                $colMap[$col['colsNomeFisico'] ?? ''] = $col;
            }

            $ordered = [];
            foreach ($this->columnOrder as $field) {
                if (isset($colMap[$field])) {
                    $ordered[] = $colMap[$field];
                    unset($colMap[$field]);
                }
            }
            // Append any columns added after the saved order
            $ordered = array_merge($ordered, array_values($colMap));
            $cols = array_merge($ordered, $actionCols);
        }

        return $cols;
    }
}
