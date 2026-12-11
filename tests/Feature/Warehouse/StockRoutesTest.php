<?php

namespace Tests\Feature\Warehouse;

use App\Models\Part;
use App\Models\PlaceDescription;
use App\Models\Stock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Warehouse\Http;

/** Scenarios D1–D3 through their routes: put in a cell or a description, set, move — and their refusals. */
final class StockRoutesTest extends TestCase
{
    use Http, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpHttp();
        $this->actingAs($this->admin());
    }

    /** A part with its price set: a part at 0 asks the entry for its price (E1, D-AS-3 — EntryRoutesTest). */
    private function priced(string $unit = 'հատ'): Part
    {
        return $this->part(['sale_price' => 1000, 'unit' => $unit]);
    }

    public function test_a_part_is_put_in_a_cell_and_again_adds_to_it(): void
    {
        $part = $this->priced('լ');
        $cell = $this->aCell();

        $this->post('/warehouse/stock', ['part_id' => $part->id, 'cell_id' => $cell->id, 'quantity' => '2'])->assertSessionHasNoErrors();
        $this->post('/warehouse/stock', ['part_id' => $part->id, 'cell_id' => $cell->id, 'quantity' => 1.5])->assertSessionHasNoErrors();

        $this->assertSame('3.500', Stock::query()->sole()->quantity);
    }

    public function test_a_typed_description_joins_the_library_and_the_same_text_is_the_same_place(): void
    {
        $part = $this->priced();
        $this->post('/warehouse/stock', ['part_id' => $part->id, 'description' => 'Բակ, պատի մոտ', 'quantity' => '1'])->assertSessionHasNoErrors();
        $this->post('/warehouse/stock', ['part_id' => $part->id, 'description' => ' բակ,  ՊԱՏԻ մոտ ', 'quantity' => '1'])->assertSessionHasNoErrors();

        $d = PlaceDescription::query()->sole();
        $this->assertSame(2, $d->used_count);
        $this->assertSame('2.000', Stock::query()->sole()->quantity);
    }

    public function test_the_place_and_the_quantity_are_checked(): void
    {
        $part = $this->priced();
        $cell = $this->aCell();

        $this->post('/warehouse/stock', ['part_id' => $part->id, 'quantity' => '1'])
            ->assertSessionHasErrors(['cell_id' => 'Ընտրեք բջիջ կամ գրեք տեղի նկարագիրը։']);
        $this->post('/warehouse/stock', ['part_id' => $part->id, 'cell_id' => $cell->id, 'description' => 'Բակ', 'quantity' => '1'])->assertSessionHasErrors('cell_id');
        $this->post('/warehouse/stock', ['part_id' => $part->id, 'cell_id' => $cell->id, 'quantity' => '0'])->assertSessionHasErrors('quantity');
        $this->post('/warehouse/stock', ['part_id' => $part->id, 'cell_id' => $cell->id, 'quantity' => '1.0001'])->assertSessionHasErrors('quantity');
        $this->post('/warehouse/stock', ['part_id' => 999999, 'cell_id' => 999999, 'quantity' => 'a lot'])->assertSessionHasErrors(['part_id', 'cell_id', 'quantity']);

        $cell->update(['is_active' => false]);
        $this->post('/warehouse/stock', ['part_id' => $part->id, 'cell_id' => $cell->id, 'quantity' => '1'])
            ->assertSessionHasErrors(['cell_id' => '«A-01-01» բջիջն անջատված է։ Ընտրեք այլ բջիջ։']);
        $this->assertSame(0, Stock::query()->count());
    }

    public function test_a_quantity_is_taken_in_every_form_the_rule_lets_through(): void
    {
        $part = $this->priced('կգ');
        $cell = $this->aCell();
        foreach (['.5', '+1', '0007.250'] as $quantity) {
            $this->post('/warehouse/stock', ['part_id' => $part->id, 'cell_id' => $cell->id, 'quantity' => $quantity])->assertSessionHasNoErrors();
        }
        $this->assertSame('8.750', Stock::query()->sole()->quantity);
    }

    public function test_a_refused_move_adds_no_description_to_the_library(): void
    {
        $part = $this->priced();
        $row = $this->lay($part, $this->aCell(), '1');

        $this->post("/warehouse/stock/{$row->id}/move", ['description' => 'Նոր տեղ', 'quantity' => '5'])->assertSessionHasErrors('quantity');
        $this->assertSame(0, PlaceDescription::query()->count());
    }

    public function test_a_quantity_is_set_and_zero_removes_the_place(): void
    {
        $row = $this->lay($this->priced('մ'), $this->aCell(), '3');

        $this->put("/warehouse/stock/{$row->id}", ['quantity' => '7.25'])->assertSessionHasNoErrors();
        $this->assertSame('7.250', $row->fresh()->quantity);
        $this->put("/warehouse/stock/{$row->id}", ['quantity' => '-1'])->assertSessionHasErrors('quantity');
        $this->put("/warehouse/stock/{$row->id}", ['quantity' => '0'])->assertSessionHasNoErrors();
        $this->assertNull($row->fresh());
    }

    public function test_a_quantity_moves_and_never_below_zero(): void
    {
        $part = $this->priced();
        $row = $this->lay($part, $this->aCell('A', '01', '01'), '3');
        $to = $this->aCell('A', '01', '02');

        $this->post("/warehouse/stock/{$row->id}/move", ['cell_id' => $to->id, 'quantity' => '5'])
            ->assertSessionHasErrors(['quantity' => 'Այստեղ կա միայն 3 հատ։']);
        $this->post("/warehouse/stock/{$row->id}/move", ['cell_id' => $row->cell_id, 'quantity' => '1'])->assertSessionHasErrors('cell_id');

        $this->post("/warehouse/stock/{$row->id}/move", ['cell_id' => $to->id, 'quantity' => '1'])->assertSessionHasNoErrors();
        $this->post("/warehouse/stock/{$row->id}/move", ['description' => 'Բակ', 'quantity' => '2'])->assertSessionHasNoErrors();

        $this->assertNull($row->fresh());
        $this->assertSame('1.000', Stock::query()->where('cell_id', $to->id)->value('quantity'));
        $this->assertSame('2.000', Stock::query()->whereNotNull('place_description_id')->value('quantity'));
    }
}
