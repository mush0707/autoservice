<?php

namespace Tests\Feature\Exit;

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Order;
use App\Models\Sale;
use App\Models\WorkOrder;
use App\Orders\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Clients\Builds;
use Tests\TestCase;
use Tests\Warehouse\Http;

/**
 * AS-023, the «Ելք» screens' props (shaping only — B-EXIT-15…17, B-028): the sales tab's one list, the damaged items' count, the
 * frame's low count only to one who sees it, a sale named by a link opens on arrival, S6's orders to attach to, the general
 * «Մնացած»'s, a part's movements.
 */
final class ExitScreensTest extends TestCase
{
    use Builds, ExitBuilds, Http, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpHttp();
        $this->actingAs($this->admin());
    }

    public function test_the_sales_tab_lists_sales_and_returns_newest_first_and_a_linked_sale_opens(): void
    {
        $client = $this->client('Աննա', '093 00 00 00');
        $pad = $this->part(['name_hy' => 'Կոճղակ', 'sale_price' => 18000]);
        $a = $this->lay($pad, $this->aCell(), '5');
        $this->post('/warehouse/exit/sales', ['client_id' => $client->id, 'lines' => [['stock_id' => $a->id, 'quantity' => 2]]])->assertSessionHasNoErrors();
        $sale = Sale::query()->sole();
        $this->travel(1)->minutes();
        $this->post('/warehouse/exit/returns', ['sale_id' => $sale->id, 'lines' => [['sale_line_id' => $sale->lines()->sole()->id, 'quantity' => 1, 'broken' => true]]])->assertSessionHasNoErrors();

        $this->get('/warehouse/exit?tab=sales')->assertInertia(fn (Assert $p) => $p->component('Warehouse/Exit')
            ->has('feed.data', 2)
            ->where('feed.data.0.kind', 'return')->where('feed.data.0.sale.number', $sale->number)->where('feed.data.0.total', 18000)
            ->where('feed.data.1.kind', 'sale')->where('feed.data.1.has_return', true)->where('feed.data.1.plate', null)
            ->where('requests', null)->where('writeOffs', null)->missing('sale'));
        // B-EXIT-16: a link naming the sale gives it on arrival, with its lines and returns
        $this->get("/warehouse/exit?tab=sales&sale={$sale->id}")->assertInertia(fn (Assert $p) => $p
            ->where('sale.number', $sale->number)->where('sale.lines.0.returnable', '1')->has('sale.returns', 1));
    }

    public function test_the_write_offs_tab_counts_the_damaged_items_and_the_frame_s_low_count_is_only_for_who_sees_it(): void
    {
        $pad = $this->part();
        $this->damaged($pad, '2');
        $this->damaged($pad, '1');
        $this->get('/warehouse/exit?tab=write-offs')->assertInertia(fn (Assert $p) => $p->has('damaged', 2)->where('damagedCount', 2)->where('lowStockCount', 0));

        $this->actingAs($this->personWith(['warehouse.exit']));
        $this->get('/warehouse/exit')->assertInertia(fn (Assert $p) => $p->where('lowStockCount', null)->where('feed', null));
    }

    public function test_s6_reads_the_orders_to_attach_to_and_the_general_remaining_gets_them_too(): void
    {
        $order = $this->workOrder();
        $orders = app(OrderService::class);
        $draft = $orders->create(['supplier_id' => null, 'lines' => [['part_id' => $this->part()->id, 'quantity' => 1000]]], $this->by());
        $this->get("/service/{$order->id}")->assertInertia(fn (Assert $p) => $p->component('Service/Show')->missing('openOrders'));
        $this->get("/service/{$order->id}", self::partial('Service/Show', 'openOrders'))
            ->assertJsonPath('props.openOrders.0.number', $draft->number)->assertJsonPath('props.openOrders.0.status', Order::DRAFT)
            ->assertJsonPath('props.openOrders.0.lines', 1)->assertJsonPath('props.openOrders.0.supplier', null);
        $draft->update(['status' => Order::CANCELLED, 'cancel_reason' => 'x']);
        $this->get("/service/{$order->id}", self::partial('Service/Show', 'openOrders'))->assertJsonCount(0, 'props.openOrders');

        $this->get('/orders/remaining')->assertInertia(fn (Assert $p) => $p->has('remaining.orders', 0));

        // only the orders' key reads them (B-EXIT-17)
        $this->actingAs($this->personWith(['service.view']));
        $this->get("/service/{$order->id}", self::partial('Service/Show', 'openOrders'))->assertJsonPath('props.openOrders', null);
    }

    public function test_a_part_s_page_lists_its_sales_returns_and_write_offs_newest_first(): void
    {
        $client = $this->client('Աննա', '093 00 00 00');
        $pad = $this->part(['name_hy' => 'Կոճղակ', 'sale_price' => 18000]);
        $a = $this->lay($pad, $this->aCell(), '5');
        $this->post('/warehouse/exit/sales', ['client_id' => $client->id, 'lines' => [['stock_id' => $a->id, 'quantity' => 2]]])->assertSessionHasNoErrors();
        $sale = Sale::query()->sole();
        $this->travel(1)->minutes();
        $this->post('/warehouse/exit/returns', ['sale_id' => $sale->id, 'lines' => [['sale_line_id' => $sale->lines()->sole()->id, 'quantity' => 1]]])->assertSessionHasNoErrors();
        $this->travel(1)->minutes();
        $this->post('/warehouse/exit/write-offs', ['stock_id' => $a->id, 'quantity' => 1, 'reason' => 'lost'])->assertSessionHasNoErrors();

        $this->get("/warehouse/parts/{$pad->id}")->assertInertia(fn (Assert $p) => $p->component('Warehouse/Part')
            ->has('movements', 3)
            ->where('movements.0.kind', 'write_off')->where('movements.0.reason', 'lost')->where('movements.0.quantity', '1')
            ->where('movements.1.kind', 'return')->where('movements.1.broken', false)->where('movements.1.sale_id', $sale->id)
            ->where('movements.2.kind', 'sale')->where('movements.2.number', $sale->number)->where('movements.2.quantity', '2')->where('movements.2.client', 'Աննա')
            ->where('movements.1.from_stock', true)->where('movements.0.from_stock', true));

        // a client's name only to one whose keys show clients or sales
        $this->actingAs($this->personWith(['warehouse.view']));
        $this->get("/warehouse/parts/{$pad->id}")->assertInertia(fn (Assert $p) => $p->where('movements.2.client', null)->where('movements.2.number', $sale->number));
    }

    /** @return array<string, string> */
    private static function partial(string $component, string $prop): array
    {
        return ['X-Inertia' => 'true', 'X-Inertia-Partial-Component' => $component, 'X-Inertia-Partial-Data' => $prop, 'X-Inertia-Version' => (string) app(HandleInertiaRequests::class)->version(request())];
    }
}
