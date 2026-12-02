<?php

declare(strict_types=1);

namespace Ptah\Support;

/**
 * The subtotal of one group break, by each totalizer's own aggregate
 * (1.66.1).
 *
 * Before, every group subtotal was a SUM of the column, whatever the
 * totalizer asked: a `count` of `id` printed the sum of the ids of the group
 * (2 + 6 + 10… = 72 for a group of six rows), an `avg` printed the sum. The
 * Livewire table and the headless API now both accumulate here, with the
 * same rules as the grand total's SQL: a NULL or empty value is ignored by
 * COUNT, SUM, AVG, MIN and MAX.
 */
final class GroupSubtotal
{
    /** @var array<string, float> */
    private array $sum = [];

    /** @var array<string, int> */
    private array $count = [];

    /** @var array<string, float> */
    private array $min = [];

    /** @var array<string, float> */
    private array $max = [];

    /** @param  array<string, string>  $aggregates  field => sum|count|avg|min|max */
    public function __construct(private readonly array $aggregates) {}

    /**
     * field => aggregate of the totalizer items; the first item of a field
     * wins, as HasCrudQuery::totalsByField() picks the value.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<string, string>
     */
    public static function aggregates(array $items): array
    {
        $out = [];
        foreach ($items as $item) {
            $field = (string) ($item['field'] ?? '');
            if ($field !== '' && ! array_key_exists($field, $out)) {
                $out[$field] = strtolower((string) ($item['aggregate'] ?? 'sum'));
            }
        }

        return $out;
    }

    /** A new, empty accumulator for the next group. */
    public function fresh(): self
    {
        return new self($this->aggregates);
    }

    public function add(mixed $row): void
    {
        foreach (array_keys($this->aggregates) as $field) {
            $value = data_get($row, $field);
            if ($value === null || $value === '') {
                continue;
            }
            $number = is_numeric($value) ? (float) $value : 0.0;
            $this->count[$field] = ($this->count[$field] ?? 0) + 1;
            $this->sum[$field] = ($this->sum[$field] ?? 0.0) + $number;
            $this->min[$field] = isset($this->min[$field]) ? min($this->min[$field], $number) : $number;
            $this->max[$field] = isset($this->max[$field]) ? max($this->max[$field], $number) : $number;
        }
    }

    /**
     * field => subtotal of the rows added; a field with no value in the
     * group gets 0 for sum/count and is left out for avg/min/max (as SQL
     * gives NULL there).
     *
     * @return array<string, float|int>
     */
    public function values(): array
    {
        $out = [];
        foreach ($this->aggregates as $field => $aggregate) {
            $count = $this->count[$field] ?? 0;
            $value = match ($aggregate) {
                'count' => $count,
                'avg' => $count > 0 ? ($this->sum[$field] ?? 0.0) / $count : null,
                'min' => $this->min[$field] ?? null,
                'max' => $this->max[$field] ?? null,
                default => $this->sum[$field] ?? 0.0,
            };
            if ($value !== null) {
                $out[$field] = $value;
            }
        }

        return $out;
    }

    public function aggregateOf(string $field): string
    {
        return $this->aggregates[$field] ?? 'sum';
    }
}
