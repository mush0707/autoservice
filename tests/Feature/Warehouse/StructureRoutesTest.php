<?php

namespace Tests\Feature\Warehouse;

use App\Models\WarehouseCell;
use App\Models\WarehouseRack;
use App\Models\WarehouseRow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Warehouse\Http;

/** Scenarios A2–A6 through their routes: each action and its refusals on the field the person acts on. */
final class StructureRoutesTest extends TestCase
{
    use Http, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpHttp();
        $this->actingAs($this->admin());
    }

    public function test_the_warehouse_name_and_address(): void
    {
        $this->from('/warehouse/places')->put('/warehouse/warehouse', ['name' => ' Կենտրոնական ', 'address' => 'Երևան, Արշակունյաց 1'])
            ->assertRedirect('/warehouse/places')->assertSessionHasNoErrors();
        $this->assertSame('Կենտրոնական', $this->warehouse()->fresh()->name);

        $this->put('/warehouse/warehouse', ['name' => ''])->assertSessionHasErrors(['name' => 'Լրացրեք՝ «Անուն»։']);
    }

    public function test_a_row_is_added_renamed_and_its_code_checked(): void
    {
        $this->post('/warehouse/rows', ['code' => 'a', 'name' => 'Մուտք'])->assertSessionHasNoErrors()->assertSessionHas('flash.type', 'success');
        $row = WarehouseRow::query()->sole();
        $this->assertSame('A', $row->code);

        $this->post('/warehouse/rows', ['code' => 'A'])->assertSessionHasErrors('code');
        $this->post('/warehouse/rows', ['code' => 'A-1'])->assertSessionHasErrors(['code' => '«Կոդ»՝ միայն տառեր և թվեր, առանց գծիկի ու բացատի։']);
        $this->post('/warehouse/rows', ['code' => ''])->assertSessionHasErrors('code');

        $this->put("/warehouse/rows/{$row->id}", ['code' => 'B', 'name' => null])->assertSessionHasNoErrors();
        $this->assertSame('B', $row->fresh()->code);
    }

    public function test_a_row_with_stock_is_not_switched_off_and_says_why(): void
    {
        $cell = $this->aCell();
        $this->lay($this->part(), $cell, '1');
        $row = $cell->rack->row;

        $this->put("/warehouse/rows/{$row->id}/active", ['is_active' => false])
            ->assertSessionHasErrors(['is_active' => 'Շարքը չի անջատվում․ նրա 1 բջջում դեռ պահեստամաս կա (1 դիրք)։ Նախ տեղափոխեք դրանք։']);
        $this->put("/warehouse/rows/{$row->id}/active", ['is_active' => 'maybe'])->assertSessionHasErrors('is_active');
        $this->assertTrue($row->fresh()->is_active);
    }

    public function test_a_rack_is_added_renamed_and_switched_off(): void
    {
        $row = $this->row('A');
        $this->post("/warehouse/rows/{$row->id}/racks", ['code' => '03'])->assertSessionHasNoErrors();
        $rack = WarehouseRack::query()->sole();
        $this->post("/warehouse/rows/{$row->id}/racks", ['code' => '03'])->assertSessionHasErrors('code');

        $this->put("/warehouse/racks/{$rack->id}", ['code' => '04', 'name' => 'Պատի մոտ'])->assertSessionHasNoErrors();
        $this->put("/warehouse/racks/{$rack->id}/active", ['is_active' => false])->assertSessionHasNoErrors();
        $this->assertFalse($rack->fresh()->is_active);
        $this->assertSame('04', $rack->fresh()->code);
    }

    public function test_cells_one_or_many_and_the_skipped_ones_are_named(): void
    {
        $rack = $this->rack($this->row('A'), '03');
        $this->post("/warehouse/racks/{$rack->id}/cells", ['code' => '01'])->assertSessionHas('flash.created', ['A-03-01']);

        $this->post("/warehouse/racks/{$rack->id}/cells", ['from' => 1, 'to' => 12])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('flash.skipped', ['A-03-01'])
            ->assertSessionHas('flash.message', 'Ավելացավ 11 բջիջ։ Բաց թողնվեց 1՝ արդեն կային՝ A-03-01։');
        $this->assertSame(12, WarehouseCell::query()->count());

        $this->post("/warehouse/racks/{$rack->id}/cells", ['from' => 5, 'to' => 2])->assertSessionHasErrors('to');
        $this->post("/warehouse/racks/{$rack->id}/cells", [])->assertSessionHasErrors(['code', 'from']);
        $this->post("/warehouse/racks/{$rack->id}/cells", ['from' => 1])->assertSessionHasErrors('to');
    }

    public function test_a_cell_is_recoded_and_switched_off_only_while_empty(): void
    {
        $cell = $this->aCell('A', '03', '12');
        $this->put("/warehouse/cells/{$cell->id}", ['code' => '13'])->assertSessionHasNoErrors();
        $this->assertSame('A-03-13', $cell->fresh()->full_code);

        $this->lay($this->part(), $cell, '1');
        $this->put("/warehouse/cells/{$cell->id}", ['code' => '14'])->assertSessionHasErrors('code');
        $this->put("/warehouse/cells/{$cell->id}/active", ['is_active' => false])->assertSessionHasErrors('is_active');
        $this->assertTrue($cell->fresh()->is_active);
    }

    public function test_the_refusals_speak_english_when_the_locale_is_english(): void
    {
        $this->withUnencryptedCookie('locale', 'en')->post('/warehouse/rows', ['code' => ''])
            ->assertSessionHasErrors(['code' => 'Fill in «Code».']);
    }
}
