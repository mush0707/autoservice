<?php

namespace Tests\Feature\Warehouse;

use App\Models\Part;
use Database\Seeders\PartsLibrarySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Warehouse\Http;

/** Scenario C7 from the page, and the three JSON lookups the page fetches while a person types (A8, B3, C2). */
final class ImportAndLookupRoutesTest extends TestCase
{
    use Http, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpHttp();
        $this->actingAs($this->admin());
    }

    public function test_the_import_gives_its_dry_run_report_then_applies(): void
    {
        $this->seed(PartsLibrarySeeder::class);
        config(['warehouse.import_dir' => base_path('tests/Fixtures/import')]);

        $this->post('/warehouse/import', ['apply' => false])->assertSessionHasNoErrors()
            ->assertSessionHas('flash.type', 'warning')
            ->assertSessionHas('flash.message', 'Փորձնական անցում․ նոր՝ 9, թարմացված՝ 1, անփոփոխ՝ 0, սխալ՝ 3։ Ոչինչ չի գրվել։')
            ->assertSessionHas('flash.report.unmatched_models', ['Tesla Model 3' => 1]);
        $this->assertSame(0, Part::query()->count());

        $this->post('/warehouse/import', ['apply' => true])->assertSessionHas('flash.report.new', 9);
        $this->assertSame(9, Part::query()->count());
        $this->post('/warehouse/import', [])->assertSessionHasErrors('apply');
    }

    public function test_the_import_says_when_its_files_are_missing(): void
    {
        config(['warehouse.import_dir' => base_path('tests/Fixtures/none')]);

        $this->post('/warehouse/import', ['apply' => false])->assertSessionHasErrors('apply');
    }

    public function test_the_description_autocomplete(): void
    {
        $this->description('Մարտկոցների սենյակ', 1);
        $this->description('Պահեստի բակ, ծածկի տակ', 5);
        $this->description('Բակ, դարպասի մոտ', 2);

        $this->getJson('/warehouse/lookup/descriptions?q=բակ')->assertOk()
            ->assertJsonPath('data.0.text', 'Բակ, դարպասի մոտ')->assertJsonPath('data.1.text', 'Պահեստի բակ, ծածկի տակ')->assertJsonCount(2, 'data');
        $this->getJson('/warehouse/lookup/descriptions')->assertJsonPath('data.0.used_count', 5)->assertJsonCount(3, 'data');
    }

    public function test_the_part_search_of_a_picker_finds_any_code_and_hides_archived(): void
    {
        $part = $this->part(['name_hy' => 'Կոճղակ', 'sale_price' => 12500], ['SA2E-3501080']);
        $cell = $this->aCell();
        $this->lay($part, $cell, '2');
        $this->part(['name_hy' => 'Հին կոճղակ', 'is_archived' => true], ['SA2E-3501081']);

        $this->getJson('/warehouse/lookup/parts?q=sa2e 3501')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name_hy', 'Կոճղակ')->assertJsonPath('data.0.total', '2')
            // the entry window's price prefill and its result line (E1, B-STOCK-12)
            ->assertJsonPath('data.0.sale_price', 12500)
            ->assertJsonPath('data.0.places', [['cell_id' => $cell->id, 'description_id' => null, 'quantity' => '2']])
            // the order's part search draws the models it fits (AS-009)
            ->assertJsonPath('data.0.models', []);
    }

    public function test_the_cell_search_by_a_partly_typed_code_offers_only_usable_cells(): void
    {
        $cell = $this->aCell('A', '03', '12');
        $this->aCell('A', '03', '13')->update(['is_active' => false]);
        $this->aCell('B', '03', '12');

        $this->getJson('/warehouse/lookup/cells?q=a-03-1')->assertOk()->assertJsonPath('data', [['id' => $cell->id, 'full_code' => 'A-03-12']]);
        $this->getJson('/warehouse/lookup/cells?q=0312')->assertJsonCount(2, 'data');
    }
}
