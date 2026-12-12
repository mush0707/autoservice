<?php

namespace Tests\Feature\Warehouse;

use App\Models\Part;
use App\Models\Stock;
use Database\Seeders\PartsLibrarySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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
        // AS-017: the person's three files (the fixture), checked, then applied by the dry run's token
        Storage::fake('local');
        $this->seed(PartsLibrarySeeder::class);
        $files = collect(['parts', 'materials', 'accessories'])->mapWithKeys(fn ($kind) => [$kind => new UploadedFile(
            base_path("tests/Fixtures/import/{$kind}.csv"), "{$kind}.csv", 'text/csv', null, true,
        )])->all();

        $this->post('/warehouse/import', ['apply' => false, ...$files])->assertSessionHasNoErrors()
            ->assertSessionHas('flash.type', 'warning')
            ->assertSessionHas('flash.message', 'Փորձնական անցում․ նոր՝ 9, թարմացված՝ 1, անփոփոխ՝ 0, սխալ՝ 3։ Ոչինչ չի գրվել։')
            ->assertSessionHas('flash.report.unmatched_models', ['Tesla Model 3' => 1]);
        $this->assertSame(0, Part::query()->count());
        $token = session('flash.report.token');

        $this->post('/warehouse/import', ['apply' => true, 'token' => $token])->assertSessionHas('flash.report.new', 9);
        $this->assertSame(9, Part::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles('imports'));
        $this->post('/warehouse/import', [])->assertSessionHasErrors('apply');
    }

    public function test_the_import_asks_for_a_file(): void
    {
        $this->post('/warehouse/import', ['apply' => false])
            ->assertSessionHasErrors(['parts' => 'Ընտրեք գոնե մեկ .csv ֆայլ՝ պահեստամասերի, նյութերի կամ աքսեսուարների։']);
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
            ->assertJsonPath('data.0.free', '2')
            ->assertJsonPath('data.0.places', [['stock_id' => Stock::query()->where('part_id', $part->id)->value('id'), 'cell_id' => $cell->id, 'description_id' => null, 'quantity' => '2', 'free' => '2']])
            // the order's part search draws the models it fits (AS-009)
            ->assertJsonPath('data.0.models', []);
    }

    public function test_an_empty_part_search_offers_the_10_latest_parts_by_their_last_touch(): void
    {
        // D-AS-27, B-AUTO-2: the later of the creation and the last stock change, newest first; archived parts hidden
        $cell = $this->aCell('A', '03', '12');
        $this->travelTo(now()->subDays(30));
        $old = [];
        for ($i = 1; $i <= 10; $i++) {
            $old[] = $this->part(['name_hy' => "Հին {$i}"]);
            $this->travel(1)->minutes();
        }
        $this->travelTo(now()->addDays(29)); // yesterday
        $yesterday = $this->part(['name_hy' => 'Երեկվա']);
        $this->part(['name_hy' => 'Արխիվ', 'is_archived' => true]);
        $this->travelBack();
        $entered = $old[0]; // made a month ago, entered today
        $this->lay($entered, $cell, '3');

        $data = $this->getJson('/warehouse/lookup/parts?q=')->assertOk()->assertJsonCount(10, 'data')->json('data');
        $this->assertSame([$entered->id, $yesterday->id, ...array_map(fn ($p) => $p->id, array_reverse(array_slice($old, 2)))], array_column($data, 'id'));
        // the same row shape as a search: the total, the places, the models
        $this->assertSame('3', $data[0]['total']);
        $this->assertSame([['stock_id' => Stock::query()->where('part_id', $entered->id)->value('id'), 'cell_id' => $cell->id, 'description_id' => null, 'quantity' => '3', 'free' => '3']], $data[0]['places']);
        $this->assertSame(['id', 'name_hy', 'name_en', 'oem_code', 'brand', 'unit', 'total', 'free', 'sale_price', 'old_code', 'models', 'places'], array_keys($data[0]));
        // no `q` at all is the same; spaces only too
        $this->assertSame(array_column($data, 'id'), array_column($this->getJson('/warehouse/lookup/parts')->json('data'), 'id'));
        $this->assertSame(array_column($data, 'id'), array_column($this->getJson('/warehouse/lookup/parts?q=%20%20')->json('data'), 'id'));
        // a typed query still searches (B-AUTO-3)
        $this->getJson('/warehouse/lookup/parts?q=Երեկ')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $yesterday->id);
    }

    public function test_an_empty_part_search_answers_in_a_fixed_number_of_queries(): void
    {
        $cell = $this->aCell();
        for ($i = 1; $i <= 12; $i++) {
            $this->lay($this->part(['name_hy' => "Մաս {$i}"]), $cell, '1');
        }
        \DB::enableQueryLog();
        $this->getJson('/warehouse/lookup/parts')->assertJsonCount(10, 'data');
        $selects = collect(\DB::getQueryLog())->pluck('query')->filter(fn ($q) => str_contains($q, 'from "parts"') || str_contains($q, 'from "stock"'));
        $this->assertLessThanOrEqual(4, $selects->count(), $selects->implode("\n"));
    }

    public function test_the_empty_part_search_is_refused_as_the_search(): void
    {
        auth()->logout();
        $this->getJson('/warehouse/lookup/parts')->assertUnauthorized();
        $this->actingAs($this->personWith([]))->getJson('/warehouse/lookup/parts')->assertForbidden();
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
