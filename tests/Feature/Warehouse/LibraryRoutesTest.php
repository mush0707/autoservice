<?php

namespace Tests\Feature\Warehouse;

use App\Models\Part;
use App\Models\PartKind;
use App\Models\PartPriceChange;
use App\Models\VehicleMake;
use App\Models\VehicleModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Warehouse\Http;

/** Scenarios B2, C1, C3–C6 through their routes: descriptions, sections and kinds, makes and models, parts. */
final class LibraryRoutesTest extends TestCase
{
    use Http, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpHttp();
        $this->actingAs($this->admin());
    }

    public function test_a_description_is_renamed_and_deleted_only_while_it_holds_nothing(): void
    {
        $d = $this->description('Պահեսի բակ');
        $this->description('Սենյակ');

        $this->put("/warehouse/descriptions/{$d->id}", ['text' => ' Պահեստի  բակ '])->assertSessionHasNoErrors();
        $this->assertSame('Պահեստի բակ', $d->fresh()->text);
        $this->put("/warehouse/descriptions/{$d->id}", ['text' => 'սենյակ'])->assertSessionHasErrors('text');
        $this->put("/warehouse/descriptions/{$d->id}", ['text' => ''])->assertSessionHasErrors('text');

        $this->lay($this->part(), $d, '1');
        $this->delete("/warehouse/descriptions/{$d->id}")->assertSessionHasErrors('text');
        $this->assertNotNull($d->fresh());
    }

    public function test_a_section_is_renamed_and_its_kinds_added_renamed_and_ordered(): void
    {
        $first = $this->kind('Brakes', 'Brake pads');
        $section = $first->section;

        $this->put("/warehouse/sections/{$section->id}", ['name_hy' => 'Արգելակային համակարգ', 'name_en' => 'Brakes'])->assertSessionHasNoErrors();
        $this->assertSame('Արգելակային համակարգ', $section->fresh()->name_hy);
        $this->put("/warehouse/sections/{$section->id}", ['name_hy' => '', 'name_en' => ''])->assertSessionHasErrors(['name_hy', 'name_en']);

        $this->post("/warehouse/sections/{$section->id}/kinds", ['name_hy' => 'Սկավառակներ', 'name_en' => 'Brake discs'])->assertSessionHasNoErrors();
        $second = PartKind::query()->where('name_en', 'Brake discs')->sole();
        $this->post("/warehouse/sections/{$section->id}/kinds", ['name_hy' => 'x', 'name_en' => 'brake discs'])->assertSessionHasErrors('name_en');

        $this->put("/warehouse/kinds/{$second->id}", ['name_hy' => 'Արգելակային սկավառակներ', 'name_en' => 'Discs'])->assertSessionHasNoErrors();
        $this->put("/warehouse/sections/{$section->id}/kinds/order", ['ids' => [$second->id, $first->id]])->assertSessionHasNoErrors();
        $this->assertSame([$second->id, $first->id], $section->kinds()->pluck('id')->all());
        $this->put("/warehouse/sections/{$section->id}/kinds/order", ['ids' => [$second->id]])->assertSessionHasErrors('ids');
    }

    public function test_makes_and_models_are_added_and_edited(): void
    {
        $this->post('/warehouse/makes', ['name' => 'Zeekr'])->assertSessionHasNoErrors();
        $make = VehicleMake::query()->sole();
        $this->post('/warehouse/makes', ['name' => 'ZEEKR'])->assertSessionHasErrors('name');
        $this->put("/warehouse/makes/{$make->id}", ['name' => 'Zeekr Auto'])->assertSessionHasNoErrors();

        $this->post("/warehouse/makes/{$make->id}/models", ['name' => '001', 'year_from' => 2023])->assertSessionHasNoErrors();
        $model = VehicleModel::query()->sole();
        $this->put("/warehouse/models/{$model->id}", ['name' => '001 FR', 'year_from' => 2024, 'year_to' => 2023])->assertSessionHasErrors('year_to');
        $this->put("/warehouse/models/{$model->id}", ['name' => '001 FR', 'year_from' => 1800])->assertSessionHasErrors('year_from');
        $this->put("/warehouse/models/{$model->id}", ['name' => '001 FR', 'year_from' => 2024, 'year_to' => null])->assertSessionHasNoErrors();
        $this->assertSame('001 FR', $model->fresh()->name);
    }

    private function partForm(array $over = []): array
    {
        return $over + [
            'kind_id' => $this->kind()->id, 'name_hy' => 'Առջևի կոճղակներ', 'name_en' => 'Front pads', 'oem_code' => 'SA2E-3501080',
            'brand' => 'Deepal', 'unit' => 'հավաքածու', 'image_url' => 'https://example.com/p.jpg', 'sale_price' => 25000, 'min_stock' => '2',
            'codes' => [['code' => 'TRW GDB 1', 'type' => 'aftermarket']], 'model_ids' => [$this->model()->id],
        ];
    }

    public function test_a_part_is_added_and_edited(): void
    {
        $this->post('/warehouse/parts', $this->partForm())->assertSessionHasNoErrors()->assertSessionHas('flash.id');
        $part = Part::query()->sole();
        $this->assertSame(['SA2E3501080', 'TRWGDB1'], $part->codes()->pluck('code_norm')->all());

        $this->put("/warehouse/parts/{$part->id}", $this->partForm(['name_hy' => 'Կոճղակներ', 'codes' => [], 'model_ids' => []]))->assertSessionHasNoErrors();
        $this->assertSame('Կոճղակներ', $part->fresh()->name_hy);
        $this->assertSame(1, $part->codes()->count());
    }

    public function test_the_part_form_never_sets_the_price(): void
    {
        // C3 / C4 changed (D-AS-3): a new part starts at 0, an edit keeps the price; a sent price is ignored, no history row
        $this->post('/warehouse/parts', $this->partForm(['sale_price' => 25000]))->assertSessionHasNoErrors();
        $part = Part::query()->sole();
        $this->assertSame(0, $part->sale_price);

        $part->update(['sale_price' => 9000]);
        $this->put("/warehouse/parts/{$part->id}", $this->partForm(['sale_price' => 1]))->assertSessionHasNoErrors();
        $this->assertSame(9000, $part->fresh()->sale_price);
        $this->assertSame(0, PartPriceChange::query()->count());
    }

    public function test_saving_the_cards_own_codes_back_keeps_every_oem_code_of_an_import(): void
    {
        $part = $this->part(['oem_code' => '13933308-00'], ['13933308-00', 'WX-3501500B']);
        $part->codes()->create(['code' => 'JML-1', 'code_norm' => 'JML1', 'type' => 'supplier']);
        $card = null;
        $this->get("/warehouse/parts/{$part->id}")->assertInertia(function ($page) use (&$card) {
            $card = $page->toArray()['props']['part'];
        });
        $this->assertSame([['code' => 'WX-3501500B', 'type' => 'oem'], ['code' => 'JML-1', 'type' => 'supplier']], $card['codes']);

        $this->put("/warehouse/parts/{$part->id}", [
            'kind_id' => $card['kind_id'], 'name_hy' => $card['name_hy'], 'oem_code' => $card['oem_code'], 'brand' => $card['brand'],
            'unit' => $card['unit'], 'codes' => $card['codes'], 'model_ids' => [],
        ])->assertSessionHasNoErrors();
        $this->assertSame(['1393330800', 'WX3501500B', 'JML1'], $part->codes()->pluck('code_norm')->all());
    }

    public function test_a_part_form_says_what_to_fix_on_each_field(): void
    {
        $this->post('/warehouse/parts', [
            'kind_id' => 999999, 'name_hy' => '', 'unit' => 'տուփ', 'image_url' => 'not a url', 'sale_price' => -1, 'min_stock' => '1.2345',
            'codes' => [['code' => '', 'type' => 'other']], 'model_ids' => [999999],
        ])->assertSessionHasErrors([
            'kind_id' => '«Տեսակ»՝ այդպիսին չկա․ ընտրեք ցանկից։',
            'name_hy' => 'Լրացրեք՝ «Անուն (հայերեն)»։',
            'unit' => '«Չափման միավոր»՝ ընտրեք ցանկից։',
            'image_url', 'min_stock', 'codes.0.code', 'codes.0.type', 'model_ids.0',
        ]);
        $this->assertSame(0, Part::query()->count());
    }

    public function test_a_code_of_another_part_of_the_brand_is_refused_with_its_name(): void
    {
        $this->post('/warehouse/parts', $this->partForm());
        $this->post('/warehouse/parts', $this->partForm(['name_hy' => 'Այլ', 'oem_code' => 'sa2e 3501080', 'codes' => []]))
            ->assertSessionHasErrors(['oem_code' => '«sa2e 3501080» կոդն արդեն պատկանում է «Առջևի կոճղակներ» պահեստամասին (Deepal)։ Ստուգեք կոդը կամ բացեք այդ պահեստամասը։']);
        $this->assertSame(1, Part::query()->count());
    }

    public function test_a_part_is_archived_and_back_and_deleted_only_when_it_lies_nowhere(): void
    {
        $part = $this->part();
        $this->put("/warehouse/parts/{$part->id}/archived", ['is_archived' => true])->assertSessionHasNoErrors();
        $this->assertTrue($part->fresh()->is_archived);
        $this->put("/warehouse/parts/{$part->id}/archived", ['is_archived' => false])->assertSessionHasNoErrors();

        $row = $this->lay($part, $this->aCell(), '1');
        $this->from("/warehouse/parts/{$part->id}")->delete("/warehouse/parts/{$part->id}")->assertSessionHasErrors('part');
        $row->delete();
        $this->delete("/warehouse/parts/{$part->id}")->assertRedirect('/warehouse')->assertSessionHas('flash.message', 'Ջնջված է։');
        $this->assertNull($part->fresh());
    }
}
