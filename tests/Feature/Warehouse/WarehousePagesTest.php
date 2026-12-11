<?php

namespace Tests\Feature\Warehouse;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;
use Tests\Warehouse\Http;

/** The warehouse page's Inertia answers (A1, A2, A7, B1, C1, C2, C6, D4, D5): the components TR-703 draws and their props. */
final class WarehousePagesTest extends TestCase
{
    use Http, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpHttp();
    }

    public function test_the_parts_tab_lists_with_totals_filters_and_the_library(): void
    {
        $this->seed(DatabaseSeeder::class);
        $part = $this->part(['name_hy' => 'Կոճղակ', 'min_stock' => '3'], ['SA2E-1']);
        $part->models()->attach($this->model('Deepal', 'S07'));
        $this->lay($part, $this->aCell('C', '09', '01'), '2');
        $this->part(['name_hy' => 'Արխիվ', 'is_archived' => true]);

        $this->actingAs($this->admin())->get('/warehouse')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Warehouse/Parts')
            ->where('filters', ['q' => '', 'section' => null, 'kind' => null, 'model' => null, 'archived' => false, 'nocode' => false, 'unplaced' => false])
            ->has('parts.data', 1)
            ->where('parts.data.0.name_hy', 'Կոճղակ')
            ->where('parts.data.0.total', '2')
            ->where('parts.data.0.low', true)
            ->where('parts.data.0.all_codes', ['SA2E-1'])
            ->where('parts.data.0.models.0.name', 'Deepal S07')
            ->where('parts.total', 1)
            ->has('sections', 12)
            ->where('sections.1.name_hy', 'Շարժիչ և ռեդուկտոր')
            ->has('makes', 3)
            ->where('units', ['հատ', 'լ', 'կգ', 'մ', 'հավաքածու'])
            ->where('lowStockCount', 1));
    }

    public function test_the_parts_tab_searches_any_code_and_shows_archived_when_asked(): void
    {
        $this->part(['name_hy' => 'Կոճղակ'], ['SA2E-3501080']);
        $this->part(['name_hy' => 'Արխիվ', 'is_archived' => true]);
        $admin = $this->admin();

        $this->actingAs($admin)->get('/warehouse?q=sa2e3501')->assertInertia(fn (Assert $page) => $page
            ->where('filters.q', 'sa2e3501')->has('parts.data', 1)->where('parts.data.0.name_hy', 'Կոճղակ'));
        $this->actingAs($admin)->get('/warehouse?archived=1')->assertInertia(fn (Assert $page) => $page->has('parts.data', 2));
    }

    public function test_the_places_tab_draws_the_tree_the_descriptions_and_an_opened_cell(): void
    {
        $cell = $this->aCell('A', '03', '12');
        $yard = $this->description('Բակ', 2);
        $part = $this->part(['name_hy' => 'Զտիչ'], ['F-1']);
        $this->lay($part, $cell, '4');
        $this->lay($part, $yard, '1');
        $admin = $this->admin();

        $this->actingAs($admin)->get('/warehouse/places')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Warehouse/Places')
            ->where('warehouse.name', 'Գլխավոր պահեստ')
            ->where('tree.0.code', 'A')
            ->where('tree.0.racks.0.cells.0.full_code', 'A-03-12')
            ->where('tree.0.racks.0.cells.0.parts', 1)
            ->where('tree.0.racks.0.cells.0.quantity', '4')
            ->where('descriptions.0.text', 'Բակ')
            ->where('descriptions.0.parts', 1)
            ->where('openCell', null)
            ->where('openDescription', null));

        $this->actingAs($admin)->get("/warehouse/places?cell={$cell->id}&description={$yard->id}")->assertInertia(fn (Assert $page) => $page
            ->where('openCell.full_code', 'A-03-12')
            ->where('openCell.stock.0.part.name_hy', 'Զտիչ')
            ->where('openCell.stock.0.part.codes', ['F-1'])
            ->where('openCell.stock.0.quantity', '4')
            ->where('openDescription.text', 'Բակ')
            ->where('openDescription.stock.0.quantity', '1'));
    }

    public function test_the_low_stock_tab(): void
    {
        $this->part(['name_hy' => 'Յուղ', 'unit' => 'լ', 'min_stock' => '10']);

        $this->actingAs($this->admin())->get('/warehouse/low-stock')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Warehouse/LowStock')
            ->where('parts.0.name_hy', 'Յուղ')->where('parts.0.total', '0')->where('parts.0.short', '10')
            ->where('lowStockCount', 1));
    }

    public function test_a_parts_card_holds_its_fields_its_places_and_its_total(): void
    {
        $part = $this->part(['name_hy' => 'Կոճղակ', 'oem_code' => 'SA2E-1'], ['SA2E-1']);
        $part->codes()->create(['code' => 'TRW 1', 'code_norm' => 'TRW1', 'type' => 'aftermarket']);
        $this->lay($part, $this->aCell(), '2');
        $this->lay($part, $this->description('Բակ'), '0.5');

        $this->actingAs($this->admin())->get("/warehouse/parts/{$part->id}")->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Warehouse/Part')
            ->where('part.name_hy', 'Կոճղակ')
            ->where('part.oem_code', 'SA2E-1')
            ->where('part.codes', [['code' => 'TRW 1', 'type' => 'aftermarket']])
            ->where('part.total', '2.5')
            ->has('places', 2)
            ->where('places.0.cell.full_code', 'A-01-01')
            ->where('places.1.description.text', 'Բակ')
            ->has('sections')->has('makes'));
    }

    public function test_an_unknown_part_is_not_found(): void
    {
        $this->actingAs($this->admin())->get('/warehouse/parts/999999')->assertNotFound();
    }

    public function test_the_flash_note_of_an_action_reaches_the_next_page(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->from('/warehouse/places')->post('/warehouse/rows', ['code' => 'C'])->assertRedirect('/warehouse/places');

        $this->actingAs($admin)->get('/warehouse/places')->assertInertia(fn (Assert $page) => $page
            ->where('flash.type', 'success')->where('flash.message', 'Պահպանված է։'));
    }
}
