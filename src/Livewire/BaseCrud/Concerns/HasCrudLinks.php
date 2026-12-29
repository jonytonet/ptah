<?php

declare(strict_types=1);

namespace Ptah\Livewire\BaseCrud\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Ptah\Models\RecordHistory;
use Ptah\Services\Crud\FilterService;
use Ptah\Support\ManyToMany;
use Ptah\Traits\RecordsHistory;

/**
 * Many-to-many columns (`colsTipo: manytomany`, 1.73.0): what the form links,
 * and the filter over the links. See Ptah\Support\ManyToMany.
 */
trait HasCrudLinks
{
    /**
     * Why the links of the form cannot be saved: field => message. A link the
     * record already has stays valid; a new one must be an option the field
     * would offer (same company, same filters).
     *
     * @param  list<array<string, mixed>>  $formCols
     * @return array<string, string>
     */
    protected function linkErrors(array $formCols, ?Model $current): array
    {
        $errors = [];

        foreach (array_filter($formCols, ManyToMany::is(...)) as $col) {
            $field = (string) ($col['colsNomeFisico'] ?? '');
            $sent = ManyToMany::values($this->formData[$field] ?? null);

            if ($sent === [] && $this->ptahBool($col['colsRequired'] ?? false)) {
                $errors[$field] = trans('ptah::ui.validation_required', ['label' => $col['colsNomeLogico'] ?? $field]);

                continue;
            }

            foreach (array_diff($sent, $current ? array_column(ManyToMany::linked($current, $col), 'value') : []) as $value) {
                if (! $this->sdValueInScope($col, $value)) {
                    $errors[$field] = trans('ptah::ui.sd_value_not_allowed');

                    break;
                }
            }
        }

        return $errors;
    }

    /**
     * Writes the links: adds what is new and removes what the person took out.
     * A link to a record that is in the trash was not on the form, and stays.
     *
     * @param  list<array<string, mixed>>  $formCols
     * @param  int|null  $historyBefore  the last history entry before this save
     */
    protected function saveLinks(Model $record, array $formCols, ?int $historyBefore): void
    {
        $changes = [];

        foreach (array_filter($formCols, ManyToMany::is(...)) as $col) {
            $field = (string) ($col['colsNomeFisico'] ?? '');
            $relation = ManyToMany::relation($record, $col);
            // On a new record null is a field nobody filled in.
            if ($relation === null || ! array_key_exists($field, $this->formData) || ($this->formData[$field] === null && $record->wasRecentlyCreated)) {
                continue;
            }

            $record->unsetRelation($relation);
            $before = ManyToMany::linked($record, $col);
            $sent = ManyToMany::values($this->formData[$field]);
            $had = array_column($before, 'value');
            $add = array_values(array_diff($sent, $had));
            $remove = array_values(array_diff($had, $sent));

            if ($add === [] && $remove === []) {
                continue;
            }
            if ($remove !== []) {
                $record->{$relation}()->detach($remove);
            }
            if ($add !== []) {
                $links = $record->{$relation}();
                $stamps = [];
                if (! $links->withTimestamps) {
                    foreach (['created_at', 'updated_at'] as $column) {
                        if (Schema::connection($record->getConnectionName())->hasColumn($links->getTable(), $column)) {
                            $stamps[$column] = now();
                        }
                    }
                }
                $links->attach($add, $stamps);
            }

            $record->unsetRelation($relation);
            $changes[$field] = [ManyToMany::text($before), ManyToMany::text(ManyToMany::linked($record, $col))];
        }

        if ($changes === []) {
            return;
        }
        if ($record->usesTimestamps() && ! $record->wasRecentlyCreated && ! $record->wasChanged()) {
            $record->touch();
        }
        if (method_exists($record, 'recordLinkHistory') && $this->recordsLinkHistory($record)) {
            $record->recordLinkHistory($changes, $historyBefore);
        }
    }

    protected function recordsLinkHistory(Model $record): bool
    {
        return in_array(RecordsHistory::class, class_uses_recursive($record), true) && RecordHistory::tableExists();
    }

    /** The filters of the panel and of the address over the links. */
    protected function filterByLinks(Builder $query): void
    {
        foreach ($this->crudConfig['cols'] ?? [] as $col) {
            $field = (string) ($col['colsNomeFisico'] ?? '');
            if (! ManyToMany::is($col) || in_array($field, $this->deniedColumns, true) || ! $this->fieldIsFilterable($field)) {
                continue;
            }

            $url = $this->urlFilters[$field] ?? null;
            $operator = strtoupper(trim((string) ($url['op'] ?? (is_string($this->filterOperators[$field] ?? null) ? $this->filterOperators[$field] : ''))));
            $value = $url !== null ? ($url['val'] ?? null) : ($this->filters[$field] ?? null);
            $operator = match ($value) {
                self::FILTER_EMPTY => 'IS NULL',
                self::FILTER_FILLED => 'IS NOT NULL',
                default => $operator,
            };
            $values = $this->filterValueList(is_array($value) ? $value : [$value]);
            $none = FilterService::isNullOperator($operator);
            $relation = $values === [] && ! $none ? null : ManyToMany::relation($query->getModel(), $col);

            if ($relation === null) {
                continue;
            }

            $without = $none ? ! str_contains($operator, 'NOT') : in_array($operator, ['!=', '<>', 'NOT IN'], true);
            $links = $query->getModel()->{$relation}();
            $key = $links->getQualifiedRelatedKeyName();
            if ($links->getRelatedKeyName() === $links->getRelated()->getKeyName() && $links->getRelated()->getKeyType() === 'int') {
                // PostgreSQL refuses to compare "abc" to a number.
                $values = array_values(array_filter($values, static fn (mixed $v): bool => preg_match('/^\d{1,18}$/', (string) $v) === 1));
            }
            $any = $none ? null : static fn (Builder $q) => $q->whereIn($key, $values);

            $without ? $query->whereDoesntHave($relation, $any) : $query->whereHas($relation, $any);
        }
    }
}
