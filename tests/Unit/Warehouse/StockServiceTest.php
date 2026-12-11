<?php

namespace Tests\Unit\Warehouse;

use App\Models\Stock;
use App\Warehouse\Quantity;
use App\Warehouse\Stock\Place;
use App\Warehouse\Stock\StockQueries;
use App\Warehouse\Stock\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
use Tests\Warehouse\Builds;

/** The quantities in places (scenarios D1–D5): put, set, move — never below zero, in one transaction; totals and low stock. */
final class StockServiceTest extends TestCase
{
    use Builds, RefreshDatabase;

    private function stock(): StockService
    {
        return app(StockService::class);
    }

    private function errors(callable $call): array
    {
        try {
            $call();
        } catch (ValidationException $e) {
            return $e->errors();
        }
        $this->fail('Expected a refusal.');
    }

    public function test_quantities_are_counted_in_thousandths_never_floats(): void
    {
        $this->assertSame(1500, Quantity::toMilli('1.5'));
        $this->assertSame(2, Quantity::toMilli('0.002'));
        $this->assertSame(7000, Quantity::toMilli('7'));
        $this->assertSame('0.300', Quantity::format(Quantity::toMilli('0.1') + Quantity::toMilli('0.2')));
        $this->assertSame('1.25', Quantity::human(1250));
        $this->assertSame(500, Quantity::toMilli('.5'));
        $this->assertSame(1000, Quantity::toMilli('+1'));
        $this->assertSame(7250, Quantity::toMilli('0007.250'));
        $this->expectException(\InvalidArgumentException::class);
        Quantity::toMilli('-1');
    }

    public function test_putting_in_the_same_place_again_adds_to_it(): void
    {
        $part = $this->part(['unit' => 'լ']);
        $cell = $this->aCell();
        $this->stock()->put($part, Place::cell($cell), 2000);
        $this->stock()->put($part, Place::cell($cell), 500);

        $this->assertSame(1, Stock::query()->count());
        $this->assertSame('2.500', Stock::query()->value('quantity'));
    }

    public function test_putting_at_a_description_counts_a_use(): void
    {
        $yard = $this->description('Բակ');
        $this->stock()->put($this->part(), Place::described($yard), 1000);

        $this->assertSame(1, $yard->fresh()->used_count);
    }

    public function test_a_switched_off_cell_and_a_zero_quantity_are_refused(): void
    {
        $cell = $this->aCell();
        $cell->rack->update(['is_active' => false]);

        $this->assertArrayHasKey('cell_id', $this->errors(fn () => $this->stock()->put($this->part(), Place::cell($cell->fresh()), 1000)));
        $this->assertArrayHasKey('quantity', $this->errors(fn () => $this->stock()->put($this->part(), Place::described($this->description()), 0)));
    }

    public function test_setting_a_quantity_changes_it_and_zero_removes_the_place(): void
    {
        $row = $this->lay($this->part(['unit' => 'լ']), $this->aCell(), '3');

        $this->stock()->set($row, 1250);
        $this->assertSame('1.250', $row->fresh()->quantity);

        $this->assertNull($this->stock()->set($row, 0));
        $this->assertSame(0, Stock::query()->count());
    }

    public function test_a_move_takes_from_here_and_adds_there_in_one_step(): void
    {
        $part = $this->part();
        $from = $this->lay($part, $this->aCell('A', '01', '01'), '5');
        $to = $this->aCell('A', '01', '02');
        $this->lay($part, $to, '1');

        $this->stock()->move($from, Place::cell($to), 2000);

        $this->assertSame('3.000', $from->fresh()->quantity);
        $this->assertSame('3.000', Stock::query()->where('cell_id', $to->id)->value('quantity'));
    }

    public function test_moving_all_removes_the_source_and_a_description_target_is_made_on_first_use(): void
    {
        $part = $this->part();
        $from = $this->lay($part, $this->aCell(), '2');
        $yard = app(\App\Warehouse\Places\DescriptionLibrary::class)->findOrCreate($this->warehouse(), 'Բակ, պատի մոտ');

        $this->stock()->move($from, Place::described($yard), 2000);

        $this->assertNull($from->fresh());
        $this->assertSame('2.000', Stock::query()->where('place_description_id', $yard->id)->value('quantity'));
    }

    public function test_a_move_never_goes_below_zero_nor_to_the_same_place_and_changes_nothing_when_refused(): void
    {
        $part = $this->part(['unit' => 'լ']);
        $cell = $this->aCell();
        $from = $this->lay($part, $cell, '1.5');

        $errors = $this->errors(fn () => $this->stock()->move($from, Place::cell($this->aCell('A', '01', '02')), 2000));
        $this->assertStringContainsString('1.5 լ', $errors['quantity'][0]);
        $this->assertArrayHasKey('cell_id', $this->errors(fn () => $this->stock()->move($from, Place::cell($cell), 1000)));

        $this->assertSame('1.500', $from->fresh()->quantity);
        $this->assertSame(1, Stock::query()->count());
    }

    public function test_the_database_itself_refuses_a_negative_quantity_and_two_places_in_one_row(): void
    {
        $this->expectException(\Illuminate\Database\QueryException::class);
        Stock::query()->create(['part_id' => $this->part()->id, 'cell_id' => $this->aCell()->id, 'place_description_id' => $this->description()->id, 'quantity' => '1']);
    }

    public function test_a_parts_places_and_total(): void
    {
        $part = $this->part();
        $this->lay($part, $this->aCell('A', '01', '02'), '2');
        $this->lay($part, $this->description('Բակ'), '0.5');
        $this->lay($part, $this->aCell('A', '01', '01'), '1');

        $where = app(StockQueries::class)->placesOf($part);

        $this->assertSame('3.5', $where['total']);
        $this->assertSame(['A-01-01', 'A-01-02', null], array_map(fn ($p) => $p['cell']['full_code'] ?? null, $where['places']));
        $this->assertSame('Բակ', $where['places'][2]['description']['text']);
    }

    public function test_the_low_stock_list_holds_the_parts_below_their_minimum_furthest_first(): void
    {
        $none = $this->part(['name_hy' => 'Ոչինչ չկա', 'min_stock' => '2']);
        $some = $this->part(['name_hy' => 'Քիչ կա', 'min_stock' => '4']);
        $this->lay($some, $this->aCell(), '3');
        $enough = $this->part(['name_hy' => 'Բավական', 'min_stock' => '1']);
        $this->lay($enough, $this->aCell('A', '01', '02'), '1');
        $this->part(['name_hy' => 'Առանց նվազագույնի']);
        $this->part(['name_hy' => 'Արխիվ', 'min_stock' => '5', 'is_archived' => true]);

        $low = app(StockQueries::class)->lowStock();

        $this->assertSame([$none->id, $some->id], array_column($low, 'id'));
        $this->assertSame(['0', '3'], array_column($low, 'total'));
        $this->assertSame(['2', '1'], array_column($low, 'short'));
        $this->assertSame(2, app(StockQueries::class)->lowStockCount());
        $this->assertSame([$none->id => 0, $some->id => 3000], app(StockQueries::class)->totals([$none->id, $some->id]));
    }
}
