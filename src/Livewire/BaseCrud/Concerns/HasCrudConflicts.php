<?php

declare(strict_types=1);

namespace Ptah\Livewire\BaseCrud\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Ptah\Models\RecordHistory;
use Ptah\Support\ManyToMany;
use Ptah\Support\Scalar;
use Ptah\Support\ServerOnly;

/**
 * Two people editing the same record (1.72.0).
 *
 * Opening the form keeps a fingerprint of each field. On save, each field has
 * three values: at the opening, now, and what the person sends.
 *
 *   - only the other person changed it: theirs stays, and the toast says so;
 *   - both changed it: nothing is saved, and the form asks which one stays;
 *   - only this person changed it: saved, as always.
 *
 * A fingerprint is keyed with the application key, so it tells nothing about
 * the value. A password never has one. No column is needed in the table:
 * `updated_at` has one second of precision, and many tables do not have it.
 *
 * On by default (`ptah.crud.conflict_check`); a screen's own
 * `conflictCheck.enabled` always wins.
 */
trait HasCrudConflicts
{
    /** @var array<string, string> field => fingerprint of the value the form opened with */
    #[Locked]
    public array $formBase = [];

    /** @var array<string, array{label: string, theirs: string, mine: string, value: mixed, base: string}> */
    #[Locked]
    public array $formConflicts = [];

    /** @var array<string, string> field => label, changed by the other person and kept */
    #[Locked]
    public array $formMerged = [];

    /** @var array{name: string|null, at: string|null, self: bool}|array{} */
    #[Locked]
    public array $formChangedBy = [];

    #[ServerOnly]
    public function conflictCheckEnabled(): bool
    {
        return (bool) ($this->crudConfig['conflictCheck']['enabled'] ?? config('ptah.crud.conflict_check', true));
    }

    /** "Keep mine" or "Use theirs", for one field of the conflict. */
    public function resolveConflict(string $field, string $keep): void
    {
        $conflict = $this->formConflicts[$field] ?? null;

        if ($conflict === null || ! in_array($keep, ['mine', 'theirs'], true)) {
            return;
        }

        if ($keep === 'theirs') {
            $this->takeValue($field, $conflict['value']);
            unset($this->imageUploads[$field]);
        }

        // What is there now was seen: from here on it is the starting point.
        $this->formBase[$field] = $conflict['base'];
        unset($this->formConflicts[$field]);

        if ($this->formConflicts === []) {
            unset($this->formErrors['_general']);
        }
    }

    protected function resetConflicts(): void
    {
        $this->formBase = [];
        $this->formConflicts = [];
        $this->formMerged = [];
        $this->formChangedBy = [];
    }

    /** Starts from this record: what the form opens with. */
    protected function trackConflicts(Model $record): void
    {
        $this->resetConflicts();

        if (! $this->conflictCheckEnabled()) {
            return;
        }

        foreach ($this->conflictCols() as $field => $col) {
            $this->formBase[$field] = $this->conflictPrint($record, $col, $this->formData[$field] ?? null);
        }
    }

    /**
     * Compares the record as it is now with the one the form opened. False
     * stops the save: the record is gone, or both people changed a field.
     */
    protected function reconcileForm(?Model $current): bool
    {
        if ($current === null) {
            $this->formErrors['_general'] = trans('ptah::ui.crud_record_gone');

            return false;
        }

        if ($this->formBase === []) {
            return true;
        }

        $now = $this->formValuesFrom($current);
        $conflicts = [];
        $changed = [];

        foreach ($this->conflictCols() as $field => $col) {
            $base = $this->formBase[$field] ?? null;
            $theirs = $now[$field] ?? null;
            $print = $this->conflictPrint($current, $col, $theirs);

            if ($base === null || hash_equals($base, $print)) {
                continue;
            }

            $changed[] = $field;
            $mine = $this->formData[$field] ?? null;
            $uploading = isset($this->imageUploads[$field]);

            if ($uploading || ! in_array($base, $this->sentPrints($current, $col, $mine), true)) {
                if ($uploading || ! in_array($print, $this->sentPrints($current, $col, $mine), true)) {
                    $conflicts[$field] = [
                        'label' => (string) ($col['colsNomeLogico'] ?? $field),
                        'theirs' => $this->conflictText($theirs, $col),
                        'mine' => $uploading ? trans('ptah::ui.crud_conflict_new_file') : $this->conflictText($mine, $col),
                        'value' => $theirs,
                        'base' => $print,
                    ];

                    continue;
                }
            }

            // Only the other person changed it (or both wrote the same value).
            $this->takeValue($field, $theirs);
            $this->formBase[$field] = $print;
            $this->formMerged[$field] = (string) ($col['colsNomeLogico'] ?? $field);
        }

        $this->formConflicts = $conflicts;

        if ($changed !== []) {
            $this->formChangedBy = $this->lastEditor($current, $changed);
        }

        if ($conflicts === []) {
            return true;
        }

        $name = $this->formChangedBy['name'] ?? null;
        $this->formErrors['_general'] = match (true) {
            $this->formChangedBy['self'] ?? false => trans('ptah::ui.crud_conflict_self'),
            $name !== null => trans('ptah::ui.crud_conflict_by', ['name' => $name]),
            default => trans('ptah::ui.crud_conflict_someone'),
        }.' '.trans('ptah::ui.crud_conflict_choose');

        return false;
    }

    /** After a save that kept what the other person changed: says which fields. */
    protected function announceMerged(): void
    {
        if ($this->formMerged === []) {
            return;
        }

        $fields = implode(', ', $this->formMerged);
        $name = ($this->formChangedBy['self'] ?? false) ? null : ($this->formChangedBy['name'] ?? null);

        $this->dispatch('ptah-toast', title: $name !== null
            ? trans('ptah::ui.crud_conflict_merged_by', ['name' => $name, 'fields' => $fields])
            : trans('ptah::ui.crud_conflict_merged', ['fields' => $fields]), color: 'info');
    }

    /**
     * The fields under watch: what this form writes. A password opens empty,
     * so there is nothing to compare it with.
     *
     * @return array<string, array<string, mixed>>
     */
    private function conflictCols(): array
    {
        $skip = [...$this->guardedFormFields(), ...$this->passwordFields(), ...$this->deniedColumns];
        $cols = [];

        foreach ($this->getFormCols() as $col) {
            $field = (string) ($col['colsNomeFisico'] ?? '');
            if ($field !== '' && ! str_contains($field, '.') && ! in_array($field, $skip, true)) {
                $cols[$field] = $col;
            }
        }

        return $cols;
    }

    /** @param  array<string, mixed>  $col */
    private function conflictPrint(Model $record, array $col, mixed $value): string
    {
        $value = Scalar::of($value);
        if (ManyToMany::is($col)) {
            $value = ManyToMany::values($value);
            sort($value, SORT_STRING);
            $value = implode(',', $value);
        }
        $text = match (true) {
            $value === null => '',
            is_bool($value) => $value ? '1' : '0',
            is_scalar($value) => (string) $value,
            default => (string) json_encode($value),
        };

        // 1234.50 from the database and 1234.5 from the mask are one number.
        $number = ($col['colsTipo'] ?? '') === 'number' || ! empty($col['colsMask']) || ! empty($col['colsMaskTransform']);
        if ($number && preg_match('/^-?\d+\.\d+$/', $text) === 1) {
            $text = rtrim(rtrim($text, '0'), '.');
        }

        $where = implode('|', [$record->getTable(), (string) $record->getKey(), (string) ($col['colsNomeFisico'] ?? '')]);

        return substr(hash_hmac('sha256', $where."\0".$text, (string) config('app.key')), 0, 20);
    }

    /**
     * What the person sends, as typed and as it would be stored: a field with
     * a mask may come back formatted without a change.
     *
     * @param  array<string, mixed>  $col
     * @return list<string>
     */
    private function sentPrints(Model $record, array $col, mixed $value): array
    {
        $field = (string) $col['colsNomeFisico'];
        $stored = $this->applyMaskTransforms([$field => $value], [$col])[$field] ?? null;

        // "1.234,5" typed in a number without a mask, as typedFormValues() reads it.
        if (($col['colsTipo'] ?? '') === 'number' && is_string($stored) && str_contains($stored, ',')) {
            $stored = str_replace(',', '.', str_replace('.', '', trim($stored)));
        }

        return [$this->conflictPrint($record, $col, $value), $this->conflictPrint($record, $col, $stored)];
    }

    private function takeValue(string $field, mixed $value): void
    {
        $this->formData[$field] = $value;
        unset($this->sdSearches[$field], $this->sdResults[$field]);

        $label = $this->conflictLabel($field, $value);
        if ($label !== null) {
            $this->sdLabels[$field] = $label;
        } else {
            unset($this->sdLabels[$field]);
        }

        // The inputs that keep a state of their own (masks) start again.
        $this->formInstanceKey = ($this->formInstanceKey + 1) % 999;
    }

    /** The text of a searchdropdown value; null for any other field. */
    private function conflictLabel(string $field, mixed $value): ?string
    {
        $model = $this->resolveEloquentModel();
        if ($model === null || $value === null || $value === '' || ($this->findColByField($field)['colsTipo'] ?? '') !== 'searchdropdown') {
            return null;
        }

        $labels = $this->sdLabels;
        $this->preloadSdLabels($model->newInstance()->forceFill([$field => $value]));
        $label = $this->sdLabels[$field] ?? null;
        $this->sdLabels = $labels;

        return $label === null || $label === '' ? null : (string) $label;
    }

    /** @param  array<string, mixed>  $col */
    private function conflictText(mixed $value, array $col): string
    {
        $value = Scalar::of($value);
        $type = $col['colsTipo'] ?? '';

        if (is_string($value) && $value !== '' && in_array($type, ['date', 'datetime', 'datetime-local'], true)) {
            try {
                return Carbon::parse($value)->format($type === 'date' ? 'd/m/Y' : 'd/m/Y H:i');
            } catch (\Throwable) {
                return $value;
            }
        }

        if (($col['colsMask'] ?? '') === 'money_brl' && is_numeric($value)) {
            return 'R$ '.number_format((float) $value, 2, ',', '.');
        }

        return $this->conflictLabel((string) $col['colsNomeFisico'], $value)
            ?? $this->historyValue(is_bool($value) ? (int) $value : $value, $col);
    }

    /**
     * Who changed the record. The history knows the field and the guard; the
     * table's own `updated_by` is the second choice.
     *
     * @param  list<string>  $changed
     * @return array{name: string|null, at: string|null, self: bool}
     */
    private function lastEditor(Model $record, array $changed): array
    {
        $none = ['name' => null, 'at' => null, 'self' => false];

        if ($this->historyEnabled()) {
            $entry = RecordHistory::forSubject($record, 10)
                ->first(fn (RecordHistory $h): bool => array_intersect($changed, array_keys((array) $h->changes)) !== []);

            if ($entry !== null && $entry->user_id !== null) {
                return [
                    'name' => array_values($this->historyUserNames(collect([$entry])))[0] ?? null,
                    'at' => $entry->created_at?->format('d/m/Y H:i'),
                    'self' => (string) $entry->user_id === (string) Auth::id()
                        && in_array((string) $entry->user_guard, ['', (string) Auth::getDefaultDriver()], true),
                ];
            }
        }

        $user = $record->getAttributes()['updated_by'] ?? null;
        if ($user === null || in_array('updated_by', $this->deniedColumns, true)) {
            return $none;
        }

        $at = $record->getAttribute('updated_at');
        $entry = (new RecordHistory)->forceFill(['user_id' => $user, 'user_guard' => (string) Auth::getDefaultDriver()]);

        return [
            'name' => array_values($this->historyUserNames(collect([$entry])))[0] ?? null,
            'at' => $at instanceof \DateTimeInterface ? $at->format('d/m/Y H:i') : null,
            'self' => (string) $user === (string) Auth::id(),
        ];
    }
}
