<?php

namespace Tests\Feature\Orders;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\Stock;
use App\Warehouse\Stock\Place;
use App\Warehouse\Stock\StockService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\OrdersDemoSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Orders\Builds;
use Tests\TestCase;
use Tests\Warehouse\Http;

/** O12 (orders' db.md § 4): the warehouse holds what an invoice brought with no place; «Չդասավորված» lists it; a move places it. */
final class UnplacedStockTest extends TestCase
{
    use Builds, Http, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->setUpHttp();
        $this->actingAs($this->admin());
    }

    public function test_a_part_has_at_most_one_no_place_row_and_never_both_places(): void
    {
        $part = $this->part(['unit' => 'կգ']);
        app(StockService::class)->put($part, Place::none(), 2000);
        app(StockService::class)->put($part, Place::none(), 500);
        $this->assertSame('2.500', Stock::query()->sole()->quantity);

        $this->expectException(QueryException::class);
        DB::transaction(fn () => Stock::query()->create(['part_id' => $part->id, 'cell_id' => $this->aCell()->id, 'place_description_id' => $this->description()->id, 'quantity' => '1']));
    }

    public function test_the_parts_tab_filters_the_unplaced_with_their_count_and_its_row(): void
    {
        $placed = $this->part(['name_hy' => 'Տեղում']);
        $this->lay($placed, $this->aCell(), '1');
        $received = $this->part(['name_hy' => 'Չդասավորված']);
        $row = app(StockService::class)->put($received, Place::none(), 3000);
        $this->lay($received, $this->description(), '1');

        $this->get('/warehouse')->assertInertia(fn (Assert $page) => $page
            ->where('unplacedCount', 1)->has('parts.data', 2)
            ->where('parts.data.0.name_hy', 'Չդասավորված')
            ->where('parts.data.0.total', '4')
            ->where('parts.data.0.unplaced', ['stock_id' => $row->id, 'quantity' => '3', 'free' => '3'])
            ->where('parts.data.1.unplaced', null));
        $this->get('/warehouse?place=none')->assertInertia(fn (Assert $page) => $page
            ->where('filters.unplaced', true)->has('parts.data', 1)->where('parts.data.0.id', $received->id));
        $this->get('/warehouse?place=none&q=Տեղում')->assertInertia(fn (Assert $page) => $page->has('parts.data', 0)->where('unplacedCount', 0));

        $this->get("/warehouse/parts/{$received->id}")->assertInertia(fn (Assert $page) => $page
            ->where('places.0', ['id' => $row->id, 'quantity' => '3', 'reserved' => '0', 'free' => '3', 'unplaced' => true, 'cell' => null, 'description' => null]));
    }

    public function test_placing_is_the_move_from_no_place_the_whole_quantity_or_part_of_it(): void
    {
        $part = $this->part(['sale_price' => 1000]);
        $row = app(StockService::class)->put($part, Place::none(), 5000);
        $cell = $this->aCell();

        $this->post("/warehouse/stock/{$row->id}/move", ['cell_id' => $cell->id, 'quantity' => '6'])->assertSessionHasErrors('quantity');
        $this->post("/warehouse/stock/{$row->id}/move", ['cell_id' => $cell->id, 'quantity' => '2'])->assertSessionHasNoErrors();
        $this->assertSame('3.000', $row->refresh()->quantity);
        $this->post("/warehouse/stock/{$row->id}/move", ['description' => 'Բակ', 'quantity' => '3'])->assertSessionHasNoErrors();

        $this->assertNull(Stock::query()->find($row->id)); // all placed: the no-place row is gone
        $this->assertSame(['2.000', '3.000'], Stock::query()->orderBy('id')->pluck('quantity')->all());
    }

    public function test_a_part_named_by_an_order_is_archived_never_deleted(): void
    {
        $order = $this->order(['A-1' => '1']);
        $part = $this->partCoded('A-1');

        $this->delete("/warehouse/parts/{$part->id}")->assertSessionHasErrors(['part' => "Պահեստամասը չի ջնջվում․ այն կա պատվերում, տեխսպասարկումում, վաճառքում, ինվոյսում կամ դուրսգրումում՝ {$order->number}։ Արխիվացրեք այն։"]);
        $this->assertNotNull($part->fresh());
        $this->assertSame(1, $order->lines()->count());
    }

    public function test_the_dev_demo_makes_every_status_and_the_owners_sample_waits_for_its_invoice(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(OrdersDemoSeeder::class);
        $this->seed(OrdersDemoSeeder::class); // the second run does nothing

        $this->assertEqualsCanonicalizing(Order::STATUSES, Order::query()->distinct()->pluck('status')->all());
        $this->assertSame([Invoice::PICKUP, Invoice::RECEIVED, Invoice::AT_CUSTOMS], Invoice::query()->orderBy('id')->pluck('status')->all());
        // the owner's sample waits for its invoice (AS-009's acceptance): its order is active and the file reads three rows of it
        $keys = Order::query()->where('supplier_order_no', '261120MS09167ED')->sole();
        $this->assertSame(Order::ACTIVE, $keys->status);
        $file = new UploadedFile(base_path('program/analysis/orders/data/dpl-sample.xls'), 'DPL 261120MS09167ED-AIR.xls', null, null, true);
        $this->post('/orders/invoices/preview', ['file' => $file])->assertSessionHasNoErrors()
            ->assertSessionHas('flash.preview.orders.0.id', $keys->id)->assertSessionHas('flash.preview.totals.rows', 3);
        $this->get('/orders')->assertInertia(fn (Assert $page) => $page->has('orders.data', 8)->where('remainingCount', 2));
    }
}
