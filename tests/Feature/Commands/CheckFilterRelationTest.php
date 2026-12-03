<?php

declare(strict_types=1);

namespace Ptah\Tests\Feature\Commands;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use PHPUnit\Framework\Attributes\Test;
use Ptah\Support\CrudScreenInspector;
use Ptah\Support\ScreenSummary;
use Ptah\Tests\TestCase;

class CheckFilterOrder extends Model
{
    protected $table = 'items';

    protected $fillable = ['name'];

    public function items(): HasMany
    {
        return $this->hasMany(self::class, 'id');
    }
}

/**
 * In a custom filter the relation is `whereHas`; `colRelation` / `field_relation`
 * is the COLUMN of the related model (FilterService::processCustomFilters).
 */
class CheckFilterRelationTest extends TestCase
{
    private function messages(array $filter): array
    {
        return array_column(CrudScreenInspector::inspect(new CheckFilterOrder, ['cols' => [], 'customFilters' => [$filter]]), 'message');
    }

    #[Test]
    public function the_related_column_is_not_checked_as_a_relation(): void
    {
        $this->assertSame([], $this->messages(['field' => 'items_qty', 'whereHas' => 'items', 'field_relation' => 'qty', 'aggregate' => 'sum']));
        $this->assertSame([], $this->messages(['field' => 'items_qty', 'whereHas' => 'items', 'colRelation' => 'qty']));
    }

    #[Test]
    public function a_where_has_that_is_not_a_relation_is_an_error(): void
    {
        $messages = $this->messages(['field' => 'items_qty', 'whereHas' => 'nothing', 'field_relation' => 'qty']);

        $this->assertCount(1, $messages);
        $this->assertStringContainsString('relation "nothing" is not a relationship on CheckFilterOrder', $messages[0]);
    }

    #[Test]
    public function a_filter_without_where_has_is_checked_as_a_column_of_the_model(): void
    {
        $messages = $this->messages(['field' => 'ghost', 'field_relation' => 'qty']);

        $this->assertCount(1, $messages);
        $this->assertStringContainsString('filter "ghost" is not a column of items', $messages[0]);
    }

    #[Test]
    public function the_summary_shows_relation_dot_column_reading_col_relation_first(): void
    {
        $filters = ScreenSummary::build('Order', '', ['customFilters' => [
            ['field' => 'a', 'whereHas' => 'items', 'field_relation' => 'qty'],
            ['field' => 'b', 'whereHas' => 'items', 'colRelation' => 'total', 'field_relation' => 'qty'],
            ['field' => 'c', 'whereHas' => 'items'],
            ['field' => 'd'],
        ]])['filters'];

        $this->assertSame(['a text via items.qty', 'b text via items.total', 'c text via items', 'd text'], $filters);
    }
}
