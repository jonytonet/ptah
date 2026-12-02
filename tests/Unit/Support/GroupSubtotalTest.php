<?php

declare(strict_types=1);

namespace Ptah\Tests\Unit\Support;

use PHPUnit\Framework\Attributes\Test;
use Ptah\Support\GroupSubtotal;
use Ptah\Tests\TestCase;

/**
 * 1.66.1: a group-break subtotal by its totalizer's own aggregate — before,
 * every subtotal was a SUM (a count of id summed the ids).
 */
class GroupSubtotalTest extends TestCase
{
    private function rows(): array
    {
        return [
            ['id' => 2, 'amount' => 10, 'note' => null],
            ['id' => 6, 'amount' => 30, 'note' => ''],
            ['id' => 10, 'amount' => null, 'note' => 'x'],
        ];
    }

    #[Test]
    public function each_aggregate_is_computed_like_the_grand_totals_sql(): void
    {
        foreach ([
            'sum' => 40.0,
            'count' => 2,
            'avg' => 20.0,
            'min' => 10.0,
            'max' => 30.0,
        ] as $aggregate => $expected) {
            $acc = new GroupSubtotal(['amount' => $aggregate]);
            foreach ($this->rows() as $row) {
                $acc->add($row);
            }

            $this->assertSame(['amount' => $expected], $acc->values(), $aggregate);
        }
    }

    #[Test]
    public function a_count_of_id_counts_the_rows_instead_of_summing_the_ids(): void
    {
        $acc = new GroupSubtotal(['id' => 'count']);
        foreach ($this->rows() as $row) {
            $acc->add($row);
        }

        $this->assertSame(['id' => 3], $acc->values());
    }

    #[Test]
    public function a_field_with_no_value_has_no_avg_min_or_max_and_zero_sum_or_count(): void
    {
        $acc = new GroupSubtotal(['note' => 'avg', 'id' => 'sum']);
        $acc->add(['note' => null, 'id' => null]);

        $this->assertSame(['id' => 0.0], $acc->values());
        $this->assertSame(['note' => 0], (new GroupSubtotal(['note' => 'count']))->values());
    }

    #[Test]
    public function the_aggregates_map_takes_the_first_item_of_each_field_and_a_fresh_accumulator_is_empty(): void
    {
        $aggs = GroupSubtotal::aggregates([
            ['field' => 'amount', 'aggregate' => 'AVG'],
            ['field' => 'amount', 'aggregate' => 'sum'],
            ['field' => 'id', 'aggregate' => 'count'],
            ['field' => 'qty'],
        ]);
        $this->assertSame(['amount' => 'avg', 'id' => 'count', 'qty' => 'sum'], $aggs);

        $acc = new GroupSubtotal(['amount' => 'sum']);
        $acc->add(['amount' => 5]);
        $this->assertSame(['amount' => 0.0], $acc->fresh()->values());
        $this->assertSame('count', (new GroupSubtotal(['id' => 'count']))->aggregateOf('id'));
    }
}
