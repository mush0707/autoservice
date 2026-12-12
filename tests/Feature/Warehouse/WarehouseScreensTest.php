<?php

namespace Tests\Feature\Warehouse;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;
use Tests\Warehouse\Http;

/**
 * AS-003 (TR-703): the screens' own server side — every warehouse page resolves to its Vue file (`ensure_pages_exist` is on
 * now that the pages exist), the part page's place picker gets the tree only when it asks («Ծառից», a partial reload), the
 * windows' actions answer back to the page they were sent from with their flash, and the screens' links (`?cell=`,
 * `?description=`, `?put=1`) open what they name.
 */
final class WarehouseScreensTest extends TestCase
{
    use Http, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpHttp();
    }

    public function test_every_warehouse_page_has_its_vue_file(): void
    {
        $this->assertTrue(config('inertia.testing.ensure_pages_exist'));
        foreach (['Parts', 'Places', 'LowStock', 'Part'] as $page) {
            $this->assertFileExists(resource_path("js/Pages/Warehouse/{$page}.vue"));
        }
        $part = $this->part();
        $admin = $this->admin();
        $this->actingAs($admin)->get('/warehouse')->assertInertia(fn (Assert $p) => $p->component('Warehouse/Parts'));
        $this->actingAs($admin)->get('/warehouse/places')->assertInertia(fn (Assert $p) => $p->component('Warehouse/Places'));
        $this->actingAs($admin)->get('/warehouse/low-stock')->assertInertia(fn (Assert $p) => $p->component('Warehouse/LowStock'));
        $this->actingAs($admin)->get("/warehouse/parts/{$part->id}?put=1")->assertInertia(fn (Assert $p) => $p->component('Warehouse/Part'));
    }

    public function test_the_part_page_sends_the_tree_only_when_the_picker_asks(): void
    {
        $part = $this->part();
        $cell = $this->aCell('A', '03', '12');
        $this->lay($part, $cell, '2');

        $this->actingAs($this->admin())->get("/warehouse/parts/{$part->id}")->assertInertia(fn (Assert $page) => $page
            ->component('Warehouse/Part')
            ->missing('tree')
            ->reloadOnly('tree', fn (Assert $reload) => $reload
                ->has('tree', 1)
                ->where('tree.0.code', 'A')
                ->where('tree.0.racks.0.code', '03')
                ->where('tree.0.racks.0.cells.0.full_code', 'A-03-12')
                ->where('tree.0.racks.0.cells.0.parts', 1)
                ->missing('places')));
    }

    public function test_a_put_from_the_part_page_comes_back_to_it_with_the_new_row(): void
    {
        $part = $this->part(['sale_price' => 1000]);
        $cell = $this->aCell('A', '03', '12');
        $admin = $this->admin();

        $this->actingAs($admin)->from("/warehouse/parts/{$part->id}")
            ->post('/warehouse/stock', ['part_id' => $part->id, 'cell_id' => $cell->id, 'quantity' => '2'])
            ->assertRedirect("/warehouse/parts/{$part->id}");

        $this->actingAs($admin)->get("/warehouse/parts/{$part->id}")->assertInertia(fn (Assert $page) => $page
            ->where('flash.type', 'success')
            ->where('flash.id', fn ($id) => $id !== null)
            ->where('places.0.cell.full_code', 'A-03-12')
            ->where('part.total', '2'));
    }

    public function test_a_new_description_typed_while_placing_joins_the_library(): void
    {
        $part = $this->part(['sale_price' => 1000]);
        $admin = $this->admin();

        $this->actingAs($admin)->from("/warehouse/parts/{$part->id}")
            ->post('/warehouse/stock', ['part_id' => $part->id, 'description' => 'Պահեստի բակ, դարպասի մոտ', 'quantity' => '1'])
            ->assertRedirect("/warehouse/parts/{$part->id}");

        $this->actingAs($admin)->get('/warehouse/places')->assertInertia(fn (Assert $page) => $page
            ->where('descriptions.0.text', 'Պահեստի բակ, դարպասի մոտ')
            ->where('descriptions.0.parts', 1));
    }

    public function test_a_cell_and_a_description_open_by_their_links(): void
    {
        $part = $this->part();
        $cell = $this->aCell('B', '02', '04');
        $place = $this->description('Բակ');
        $this->lay($part, $cell, '3');
        $this->lay($part, $place, '1');
        $admin = $this->admin();

        $this->actingAs($admin)->get("/warehouse/places?cell={$cell->id}")->assertInertia(fn (Assert $page) => $page
            ->where('openCell.full_code', 'B-02-04')
            ->where('openCell.stock.0.quantity', '3')
            ->where('openDescription', null));
        $this->actingAs($admin)->get("/warehouse/places?description={$place->id}")->assertInertia(fn (Assert $page) => $page
            ->where('openDescription.text', 'Բակ')
            ->where('openDescription.stock.0.part.id', $part->id)
            ->where('openCell', null));
    }

    public function test_the_cells_window_reports_the_made_and_the_skipped_codes(): void
    {
        $cell = $this->aCell('A', '06', '01');
        $rack = $cell->rack;
        $admin = $this->admin();

        $this->actingAs($admin)->from('/warehouse/places')->post("/warehouse/racks/{$rack->id}/cells", ['from' => 1, 'to' => 3])
            ->assertRedirect('/warehouse/places')
            ->assertSessionHas('flash', fn ($f) => $f['created'] === ['A-06-02', 'A-06-03'] && $f['skipped'] === ['A-06-01']);
    }

    public function test_the_import_window_s_dry_run_reports_and_writes_nothing(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $before = \App\Models\Part::query()->count();
        $parts = new \Illuminate\Http\UploadedFile(base_path('tests/Fixtures/import/parts.csv'), 'parts.csv', 'text/csv', null, true);

        $this->actingAs($this->admin())->from('/warehouse')->post('/warehouse/import', ['apply' => false, 'parts' => $parts])
            ->assertRedirect('/warehouse')
            ->assertSessionHas('flash', fn ($f) => $f['report']['apply'] === false && isset($f['report']['new'], $f['report']['errors']));
        $this->assertSame($before, \App\Models\Part::query()->count());
    }

    public function test_the_login_says_signed_out_after_the_logout(): void
    {
        $this->actingAs($this->admin())->post('/logout')->assertRedirect('/login');
        $this->get('/login')->assertInertia(fn (Assert $page) => $page
            ->component('Auth/Login')
            ->where('flash.type', 'info')
            ->where('flash.message', __('app.auth.signed_out')));
    }

    public function test_the_entry_window_gets_the_kinds_on_a_cell_and_the_tree_on_the_list_only_when_asked(): void
    {
        $this->kind();
        $this->actingAs($this->admin())->get('/warehouse/places')->assertInertia(fn (Assert $page) => $page->has('sections', 1));
        $this->actingAs($this->personWith(['warehouse.view', 'warehouse.stock.receive']))->get('/warehouse/places')
            ->assertInertia(fn (Assert $page) => $page->where('sections', []));
        $this->get('/warehouse')->assertInertia(fn (Assert $page) => $page->missing('tree')
            ->reloadOnly('tree', fn (Assert $reload) => $reload->has('tree')));
    }
}
