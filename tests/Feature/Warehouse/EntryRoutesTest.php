<?php

namespace Tests\Feature\Warehouse;

use App\Models\Part;
use App\Models\PartPriceChange;
use App\Models\PlaceDescription;
use App\Models\Stock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Warehouse\Http;

/**
 * Scenario E1 (D-AS-3, Q1–Q2 (a)) through `POST warehouse/stock`: a part from the library or a new one by its name and kind,
 * the quantity added to the place, the sale price written to its history — in one transaction, every refusal on its field.
 */
final class EntryRoutesTest extends TestCase
{
    use Http, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpHttp();
    }

    public function test_a_library_part_is_entered_with_a_new_price_and_again_adds_to_the_place(): void
    {
        $admin = $this->admin();
        $part = $this->part(['sale_price' => 10000]);
        $cell = $this->aCell();
        $this->actingAs($admin);

        $this->post('/warehouse/stock', ['part_id' => $part->id, 'quantity' => '3', 'cell_id' => $cell->id, 'sale_price' => '12000'])
            ->assertSessionHasNoErrors()->assertSessionHas('flash.id', Stock::query()->value('id'));
        $this->post('/warehouse/stock', ['part_id' => $part->id, 'quantity' => '3', 'cell_id' => $cell->id, 'sale_price' => '12000'])
            ->assertSessionHasNoErrors();

        $this->assertSame('6.000', Stock::query()->sole()->quantity);
        $this->assertSame($part->id, session('flash.part_id'));
        $this->assertSame(12000, $part->fresh()->sale_price);
        // the same price the second time writes nothing
        $row = PartPriceChange::query()->sole();
        $this->assertSame([10000, 12000, $admin->id], [$row->old_price, $row->new_price, $row->user_id]);
    }

    public function test_without_a_price_the_price_stays(): void
    {
        $part = $this->part(['sale_price' => 10000]);
        $this->actingAs($this->admin())->post('/warehouse/stock', ['part_id' => $part->id, 'quantity' => '1', 'description' => 'Բակ'])
            ->assertSessionHasNoErrors();

        $this->assertSame(10000, $part->fresh()->sale_price);
        $this->assertSame(0, PartPriceChange::query()->count());
    }

    public function test_a_new_part_is_made_by_its_name_and_kind_and_entered(): void
    {
        $kind = $this->kind();
        $cell = $this->aCell();
        $this->actingAs($this->admin())->post('/warehouse/stock', [
            'new_part' => ['name_hy' => '  Յուղի  ֆիլտր ', 'kind_id' => $kind->id, 'oem_code' => ' 1012-0001 '], 'quantity' => '2', 'cell_id' => $cell->id, 'sale_price' => '4500',
        ])->assertSessionHasNoErrors();

        $part = Part::query()->sole();
        $this->assertSame(['Յուղի ֆիլտր', $kind->id, 'հատ', 4500, '1012-0001'], [$part->name_hy, $part->kind_id, $part->unit, $part->sale_price, $part->oem_code]);
        $this->assertSame([['10120001', 'oem']], $part->codes()->get()->map(fn ($c) => [$c->code_norm, $c->type])->all());
        $this->assertSame('2.000', Stock::query()->sole()->quantity);
        $this->assertNull(PartPriceChange::query()->sole()->old_price);
    }

    public function test_a_new_part_needs_its_code_and_a_code_of_the_same_brand_is_refused_on_its_field(): void
    {
        $cell = $this->aCell();
        $this->actingAs($this->admin());
        $holder = $this->part(['name_hy' => 'Կրողը', 'brand' => null, 'oem_code' => 'H-7'], ['H-7']);

        $this->post('/warehouse/stock', ['new_part' => ['name_hy' => 'Ֆիլտր', 'kind_id' => $this->kind()->id], 'quantity' => '1', 'cell_id' => $cell->id, 'sale_price' => '100'])
            ->assertSessionHasErrors(['new_part.oem_code' => __('app.warehouse.code_required')]);
        $this->post('/warehouse/stock', ['new_part' => ['name_hy' => 'Ֆիլտր', 'kind_id' => $this->kind()->id, 'oem_code' => '--'], 'quantity' => '1', 'cell_id' => $cell->id, 'sale_price' => '100'])
            ->assertSessionHasErrors(['new_part.oem_code' => __('app.warehouse.code_letters')]);
        // the entry's new part has no brand: it meets the other parts without one (C4)
        $this->post('/warehouse/stock', ['new_part' => ['name_hy' => 'Ֆիլտր', 'kind_id' => $this->kind()->id, 'oem_code' => 'h 7'], 'quantity' => '1', 'cell_id' => $cell->id, 'sale_price' => '100'])
            ->assertSessionHasErrors('new_part.oem_code');
        $this->assertStringContainsString('«Կրողը»', session('errors')->first('new_part.oem_code'));

        $this->assertSame([1, 0], [Part::query()->count(), Stock::query()->count()]);
        $this->assertSame($holder->id, Part::query()->sole()->id);
    }

    public function test_a_part_without_its_code_cannot_be_entered(): void
    {
        $part = $this->part(['oem_code' => null, 'sale_price' => 500]);
        $cell = $this->aCell();

        $this->actingAs($this->admin())->post('/warehouse/stock', ['part_id' => $part->id, 'quantity' => '1', 'cell_id' => $cell->id])
            ->assertSessionHasErrors(['part_id' => __('app.warehouse.part_no_code')]);
        $this->assertSame(0, Stock::query()->count());
    }

    public function test_a_refused_put_leaves_no_new_part_no_price_row_and_no_description(): void
    {
        $part = $this->part(['sale_price' => 10000]);
        $cell = $this->aCell();
        $cell->update(['is_active' => false]);
        $this->actingAs($this->admin());

        $this->post('/warehouse/stock', ['new_part' => ['name_hy' => 'Ֆիլտր', 'kind_id' => $this->kind()->id, 'oem_code' => 'F-1'], 'quantity' => '1', 'cell_id' => $cell->id, 'sale_price' => '100'])
            ->assertSessionHasErrors('cell_id');
        $this->post('/warehouse/stock', ['part_id' => $part->id, 'quantity' => '1', 'cell_id' => $cell->id, 'sale_price' => '100'])
            ->assertSessionHasErrors('cell_id');

        $this->assertSame([1, 0, 0, 10000], [Part::query()->count(), PartPriceChange::query()->count(), Stock::query()->count(), $part->fresh()->sale_price]);
        $this->assertSame(0, PlaceDescription::query()->count());
    }

    public function test_each_refusal_stays_on_its_field(): void
    {
        $part = $this->part(['sale_price' => 10000]);
        $free = $this->part(['name_hy' => 'Անգին']);
        $cell = $this->aCell();
        $this->actingAs($this->admin());

        $this->post('/warehouse/stock', ['quantity' => '1', 'cell_id' => $cell->id, 'sale_price' => '1'])
            ->assertSessionHasErrors(['part_id' => 'Ընտրեք պահեստամաս գրադարանից կամ ավելացրեք նորը՝ անունով։']);
        $this->post('/warehouse/stock', ['part_id' => $part->id, 'new_part' => ['name_hy' => 'Ա', 'kind_id' => $this->kind()->id], 'quantity' => '1', 'cell_id' => $cell->id])
            ->assertSessionHasErrors('part_id');
        $this->post('/warehouse/stock', ['new_part' => ['name_hy' => ' ', 'kind_id' => null], 'quantity' => '1', 'cell_id' => $cell->id, 'sale_price' => '1'])
            ->assertSessionHasErrors(['new_part.name_hy', 'new_part.kind_id']);
        $this->post('/warehouse/stock', ['new_part' => ['name_hy' => 'Ա', 'kind_id' => 999999], 'quantity' => '1', 'cell_id' => $cell->id, 'sale_price' => '1'])
            ->assertSessionHasErrors('new_part.kind_id');
        foreach (['-5', '10.5', 'շատ'] as $price) {
            $this->post('/warehouse/stock', ['part_id' => $part->id, 'quantity' => '1', 'cell_id' => $cell->id, 'sale_price' => $price])
                ->assertSessionHasErrors(['sale_price' => 'Վաճառքի գինը՝ ամբողջ դրամ, 0 կամ ավելի։']);
        }
        // a part with no price yet — a new one or one at 0 — needs its price
        $this->post('/warehouse/stock', ['part_id' => $free->id, 'quantity' => '1', 'cell_id' => $cell->id])
            ->assertSessionHasErrors(['sale_price' => 'Գրեք վաճառքի գինը․ այս պահեստամասը դեռ գին չունի։']);
        $this->post('/warehouse/stock', ['new_part' => ['name_hy' => 'Ա', 'kind_id' => $this->kind()->id], 'quantity' => '1', 'cell_id' => $cell->id])
            ->assertSessionHasErrors('sale_price');
        // 0 typed is a price
        $this->post('/warehouse/stock', ['part_id' => $free->id, 'quantity' => '1', 'cell_id' => $cell->id, 'sale_price' => '0'])->assertSessionHasNoErrors();
        $this->post('/warehouse/stock', ['part_id' => $part->id, 'quantity' => '0', 'cell_id' => $cell->id])->assertSessionHasErrors('quantity');
        $this->post('/warehouse/stock', ['part_id' => $part->id, 'quantity' => '1'])->assertSessionHasErrors('cell_id');

        $this->assertSame([2, 0], [Part::query()->count(), PartPriceChange::query()->count()]);
    }

    public function test_a_new_part_needs_the_librarys_permission(): void
    {
        $cell = $this->aCell();
        $this->actingAs($this->personWith(['warehouse.view', 'warehouse.stock.receive', 'warehouse.prices.manage']))
            ->post('/warehouse/stock', ['new_part' => ['name_hy' => 'Ֆիլտր', 'kind_id' => $this->kind()->id], 'quantity' => '1', 'cell_id' => $cell->id, 'sale_price' => '1'])
            ->assertForbidden();

        $this->assertSame([0, 0], [Part::query()->count(), Stock::query()->count()]);
    }

    public function test_a_price_change_needs_the_prices_permission_and_the_same_price_does_not(): void
    {
        $part = $this->part(['sale_price' => 10000]);
        $free = $this->part(['name_hy' => 'Անգին']);
        $cell = $this->aCell();
        $this->actingAs($this->personWith(['warehouse.view', 'warehouse.stock.receive']));

        $this->post('/warehouse/stock', ['part_id' => $part->id, 'quantity' => '1', 'cell_id' => $cell->id, 'sale_price' => '9000'])->assertForbidden();
        $this->assertSame(0, Stock::query()->count());

        // the price shown read-only, sent back unchanged — or left out — is no change; a part at 0 needs no price from them
        $this->post('/warehouse/stock', ['part_id' => $part->id, 'quantity' => '1', 'cell_id' => $cell->id, 'sale_price' => '10000'])->assertSessionHasNoErrors();
        $this->post('/warehouse/stock', ['part_id' => $free->id, 'quantity' => '1', 'cell_id' => $cell->id])->assertSessionHasNoErrors();
        $this->assertSame([10000, 0], [$part->fresh()->sale_price, PartPriceChange::query()->count()]);
    }

    public function test_a_hand_made_request_without_the_prices_key_never_writes_a_price(): void
    {
        $part = $this->part(['sale_price' => 10000]);
        $cell = $this->aCell();
        $this->actingAs($this->personWith(['warehouse.view', 'warehouse.stock.receive']));

        // an unknown part is refused on its field, not with 403; an explicit empty new part is no new part
        $this->post('/warehouse/stock', ['part_id' => 999999, 'quantity' => '1', 'cell_id' => $cell->id, 'sale_price' => '5'])->assertSessionHasErrors('part_id');
        $this->post('/warehouse/stock', ['part_id' => $part->id, 'new_part' => null, 'quantity' => '1', 'cell_id' => $cell->id])->assertSessionHasNoErrors();
        $this->assertSame(0, PartPriceChange::query()->count());
    }
}
