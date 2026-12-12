<?php

namespace Tests\Feature\Exit;

use App\Clients\ClientService;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\Sale;
use App\Models\SaleLine;
use App\Models\SaleReturn;
use App\Models\Stock;
use App\Models\StockReservation;
use App\Models\Supplier;
use App\Models\WorkOrder;
use App\Models\WorkOrderPart;
use App\Models\WorkOrderStatusChange;
use App\Models\WriteOff;
use App\Orders\OrderService;
use App\Service\WorkOrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Clients\Builds;
use Tests\TestCase;
use Tests\Warehouse\Http;

/**
 * The warehouse's «Ելք» (W1–W5), «Հանձնել» (S5), the missing ordered (S6) and O10's «attach» through their routes: each
 * answer, each refusal on its field, the free quantity everywhere stock is offered (B-EXIT, B-SALE, B-RETURN, B-WRITEOFF,
 * B-STOCK-27, B-ORDER-9, B-REMAIN-9).
 */
final class ExitRoutesTest extends TestCase
{
    use Builds, ExitBuilds, Http, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpHttp();
        $this->actingAs($this->admin());
    }

    public function test_the_tables_are_db_md_s_four(): void
    {
        $columns = fn (string $t) => DB::table('information_schema.columns')->where('table_schema', 'public')->where('table_name', $t)
            ->orderBy('ordinal_position')->pluck('column_name')->all();

        $this->assertSame(['id', 'work_order_part_id', 'stock_id', 'quantity', 'user_id', 'created_at'], $columns('stock_reservations'));
        $this->assertSame(['id', 'number', 'work_order_id', 'client_id', 'total', 'user_id', 'created_at'], $columns('sales'));
        $this->assertSame(['id', 'sale_id', 'part_id', 'stock_id', 'quantity', 'price', 'amount'], $columns('sale_lines'));
        $this->assertSame(['id', 'number', 'sale_id', 'client_id', 'note', 'user_id', 'created_at'], $columns('sale_returns'));
        $this->assertSame(['id', 'sale_return_id', 'sale_line_id', 'part_id', 'quantity', 'amount', 'write_off_id'], $columns('sale_return_lines'));
        $this->assertSame(['id', 'part_id', 'stock_id', 'quantity', 'reason', 'note', 'damaged_item_id', 'user_id', 'created_at'], $columns('write_offs'));
    }

    public function test_a_request_is_answered_from_two_places_in_part_and_the_rest_is_missing(): void
    {
        $order = $this->workOrder();
        $pad = $this->part(['name_hy' => 'Կոճղակ', 'sale_price' => 18000]);
        $a = $this->lay($pad, $this->aCell('A', '01', '01'), '3');
        $b = $this->lay($pad, $this->aCell('A', '01', '02'), '1');
        $line = $this->request($order, $pad, '6');

        // the page: the open request with its places, the fullest first, and the nav count
        $this->get('/warehouse/exit')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Warehouse/Exit')
            ->where('tab', 'requests')->where('counts.requests', 1)->where('exitRequests', 1)
            ->where('requests.data.0.id', $line->id)->where('requests.data.0.quantity', '6')->where('requests.data.0.free', '4')
            ->where('requests.data.0.work_order.number', $order->number)
            ->where('requests.data.0.places.0.stock_id', $a->id)->where('requests.data.0.places.0.free', '3')
            ->where('requests.data.0.places.1.stock_id', $b->id));

        $this->put("/warehouse/exit/requests/{$line->id}", ['picks' => [['stock_id' => $a->id, 'quantity' => 3], ['stock_id' => $b->id, 'quantity' => 1]]])
            ->assertSessionHasNoErrors()->assertSessionHas('flash.type', 'success');

        $line->refresh();
        $this->assertSame([WorkOrderPart::ANSWERED, '4.000'], [$line->status, $line->issued_quantity]);
        // reserved, not taken: the shelves keep their quantity until «Հանձնել»
        $this->assertSame(['3', '1'], [$this->qty($a), $this->qty($b)]);
        $this->assertSame(2, StockReservation::query()->count());
        $this->get("/service/{$order->id}")->assertInertia(fn (Assert $p) => $p->where('workOrder.parts.0.missing', '2')
            ->where('workOrder.parts.0.issued', '4')->where('workOrder.totals.parts', 72000));
        // the nav count falls as the requests are answered (D-AS-37 Q4)
        $this->get('/warehouse/exit')->assertInertia(fn (Assert $p) => $p->where('counts.requests', 0)->where('exitRequests', 0));
        // the part's page and the stock window count the free quantity (B-STOCK-27)
        $this->get("/warehouse/parts/{$pad->id}")->assertInertia(fn (Assert $p) => $p->where('free', '0')->where('places.0.reserved', '3')->where('places.1.free', '0'));
    }

    public function test_the_answer_s_refusals_stand_on_their_field(): void
    {
        $order = $this->workOrder();
        $pad = $this->part(['name_hy' => 'Կոճղակ']);
        $oil = $this->part(['name_hy' => 'Յուղ', 'unit' => 'լ']);
        $a = $this->lay($pad, $this->aCell('A', '01', '01'), '3');
        $o = $this->lay($oil, $this->aCell('A', '01', '02'), '10');
        $line = $this->request($order, $pad, '2');
        $url = "/warehouse/exit/requests/{$line->id}";

        $this->put($url, ['picks' => [['stock_id' => $a->id, 'quantity' => 3]]])->assertSessionHasErrors(['picks' => 'Հարցվել է 2 հատ․ ավելին տալ չի կարելի։']);
        $this->put($url, ['picks' => [['stock_id' => $o->id, 'quantity' => 1]]])->assertSessionHasErrors(['picks.0.stock_id' => 'Այս տեղում «Կոճղակ» չկա․ ընտրեք նրա տեղերից։']);
        $this->put($url, ['picks' => [['stock_id' => $a->id, 'quantity' => 1.5]]])->assertSessionHasErrors(['picks.0.quantity' => 'Քանակը պետք է ամբողջ թիվ լինի (հատ)']);
        $this->put($url, ['picks' => [['stock_id' => $a->id, 'quantity' => 0]]])->assertSessionHasErrors('picks.0.quantity');
        $this->put($url, ['picks' => [['stock_id' => $a->id, 'quantity' => 1], ['stock_id' => $a->id, 'quantity' => 1]]])->assertSessionHasErrors('picks.0.stock_id');
        $this->put($url, [])->assertSessionHasErrors('picks');
        $this->assertSame(0, StockReservation::query()->count());

        // another work order holds 2 of the 3: only 1 is free for this one
        $other = $this->workOrder($this->car($this->client('Աննա', '093 00 00 00'), ['plate' => '01 AA 001']));
        $this->answer($this->request($other, $pad, '2'), [$a->id => '2']);
        $this->put($url, ['picks' => [['stock_id' => $a->id, 'quantity' => 2]]])->assertSessionHasErrors(['picks.0.quantity' => 'A-01-01-ում ազատ է միայն 1 հատ։']);

        // «Չկա»: answered with nothing — all of it missing
        $this->put($url, ['picks' => []])->assertSessionHasNoErrors();
        $this->assertSame([WorkOrderPart::ANSWERED, '0.000'], [$line->refresh()->status, $line->issued_quantity]);
        $this->put($url, ['picks' => [['stock_id' => $a->id, 'quantity' => 1]]])->assertSessionHasErrors(['picks' => "Այս հարցմանն արդեն պատասխանել են ({$order->number})։ Թարմացրեք ցանկը։"]);

        // a closed work order's request is not answered
        $cancelled = $this->workOrder($this->car($this->client('Վարդան', '094 00 00 00'), ['plate' => '02 BB 002']));
        $late = $this->request($cancelled, $pad, '1');
        app(WorkOrderService::class)->cancel($cancelled, 'Չեկավ', $this->by());
        $this->put("/warehouse/exit/requests/{$late->id}", ['picks' => [['stock_id' => $a->id, 'quantity' => 1]]])
            ->assertSessionHasErrors(['picks' => "{$cancelled->number}-ը «Չեղարկված» է․ նրա հարցումներին այլևս չի պատասխանվում։"]);
        // and is not a request any more: the list leaves it out
        $this->get('/warehouse/exit')->assertInertia(fn (Assert $p) => $p->where('counts.requests', 0));
    }

    public function test_every_place_that_offers_stock_counts_only_the_free_quantity(): void
    {
        $order = $this->workOrder();
        $pad = $this->part(['name_hy' => 'Կոճղակ']);
        $a = $this->lay($pad, $this->aCell('A', '01', '01'), '5');
        $to = $this->aCell('A', '01', '02');
        $this->answer($this->request($order, $pad, '3'), [$a->id => '3']);
        $client = $this->client('Աննա', '093 00 00 00');

        // a move (D3), a set (D2), a write-off (W5), a direct sale (W3): 2 are free, 3 are held
        $this->post("/warehouse/stock/{$a->id}/move", ['cell_id' => $to->id, 'quantity' => 3])
            ->assertSessionHasErrors(['quantity' => 'Այստեղ ազատ է միայն 2 հատ․ 3 հատ պահված է տեխսպասարկման համար։']);
        $this->put("/warehouse/stock/{$a->id}", ['quantity' => 2])
            ->assertSessionHasErrors(['quantity' => 'Այստեղ 3 հատ պահված է տեխսպասարկման համար․ քանակը չի կարող դրանից պակաս լինել։']);
        $this->put("/warehouse/stock/{$a->id}", ['quantity' => 0])->assertSessionHasErrors('quantity');
        $this->post('/warehouse/exit/write-offs', ['stock_id' => $a->id, 'quantity' => 3, 'reason' => 'lost'])
            ->assertSessionHasErrors(['quantity' => 'Այստեղ ազատ է միայն 2 հատ․ 3 հատ պահված է տեխսպասարկման համար։']);
        $this->post('/warehouse/exit/sales', ['client_id' => $client->id, 'lines' => [['stock_id' => $a->id, 'quantity' => 3]]])
            ->assertSessionHasErrors(['lines.0.quantity' => 'Այստեղ ազատ է միայն 2 հատ․ 3 հատ պահված է տեխսպասարկման համար։']);
        $this->assertSame(['5', 0, 0], [$this->qty($a), Sale::query()->count(), WriteOff::query()->count()]);

        // the free 2 move; the held 3 stay
        $this->post("/warehouse/stock/{$a->id}/move", ['cell_id' => $to->id, 'quantity' => 2])->assertSessionHasNoErrors();
        $this->put("/warehouse/stock/{$a->id}", ['quantity' => 4])->assertSessionHasNoErrors();
        $this->assertSame('4', $this->qty($a));
        // the lookup a picker reads (S4, W3) says what is free
        $this->getJson('/warehouse/lookup/parts?q=Կոճղակ')->assertJsonPath('data.0.total', '6')->assertJsonPath('data.0.free', '3');
    }

    public function test_handing_over_sells_the_reserved_parts_in_one_transaction(): void
    {
        $car = $this->car($this->client());
        $order = $this->workOrder($car, 1000, WorkOrder::READY);
        $pad = $this->part(['name_hy' => 'Կոճղակ', 'sale_price' => 18000]);
        $oil = $this->part(['name_hy' => 'Յուղ', 'unit' => 'լ', 'sale_price' => 4000]);
        $bulb = $this->part(['name_hy' => 'Լամպ']);
        $a = $this->lay($pad, $this->aCell('A', '01', '01'), '2');
        $b = $this->lay($pad, $this->aCell('A', '01', '02'), '5');
        $o = $this->lay($oil, $this->aCell('A', '01', '03'), '4.5');
        $this->answer($this->request($order, $pad, '4', 15000), [$a->id => '2', $b->id => '1']);
        $this->answer($this->request($order, $oil, '1.25'), [$o->id => '1.25']);
        $this->request($order, $bulb, '2');

        $this->put("/service/{$order->id}/handover")->assertSessionHasNoErrors()
            ->assertSessionHas('flash.dropped', ['Լամպ'])
            ->assertSessionHas('flash.message', 'Հանձնված է առանց պահեստի պատասխանը չստացած մասերի՝ Լամպ։');

        $sale = Sale::query()->sole();
        $this->assertMatchesRegularExpression('/^S-\d{4,}$/', $sale->number);
        $this->assertSame([$order->id, $order->client_id, 3 * 15000 + 5000], [$sale->work_order_id, $sale->client_id, $sale->total]);
        $this->assertSame([['2.000', 15000, 30000], ['1.000', 15000, 15000], ['1.250', 4000, 5000]],
            SaleLine::query()->orderBy('id')->get()->map(fn ($l) => [$l->quantity, $l->price, $l->amount])->all());
        // the stock down; the emptied place removed (its sale line keeps no place), the reservations closed
        $this->assertSame([null, '4', '3.25'], [$this->qty($a), $this->qty($b), $this->qty($o)]);
        $this->assertNull(SaleLine::query()->orderBy('id')->first()->stock_id);
        $this->assertSame(0, StockReservation::query()->count());
        $order->refresh();
        $this->assertSame(WorkOrder::HANDED_OVER, $order->status);
        $this->assertNotNull($order->handed_over_at);
        $this->assertSame(WorkOrder::HANDED_OVER, WorkOrderStatusChange::query()->orderByDesc('id')->first()->to_status);
        // the unanswered request stays as not issued; it is not a request any more
        $this->assertSame([WorkOrderPart::REQUESTED, '0.000'], WorkOrderPart::query()->where('part_id', $bulb->id)->get(['status', 'issued_quantity'])->map(fn ($l) => [$l->status, $l->issued_quantity])->sole());
        $this->get('/warehouse/exit')->assertInertia(fn (Assert $p) => $p->where('counts.requests', 0));
        $this->get('/service?parts=waiting')->assertInertia(fn (Assert $p) => $p->has('workOrders.data', 0));
        // S8 links its sale; C3 lists it
        $this->get("/service/{$order->id}")->assertInertia(fn (Assert $p) => $p->where('workOrder.sale.number', $sale->number)->where('workOrder.is_open', false));
        $this->get("/clients/{$order->client_id}")->assertInertia(fn (Assert $p) => $p->where('purchases.sales.0.number', $sale->number)
            ->where('purchases.sales.0.work_order.number', $order->number)->where('purchases.sales.0.total', 50000));

        // read-only after it: a second handover, an answer, a work are refused
        $this->put("/service/{$order->id}/handover")->assertSessionHasErrors(['status' => "{$order->number}-ը «Հանձնված» է․ այլևս չի փոխվում։"]);
        $this->assertSame(1, Sale::query()->count());
    }

    public function test_a_handover_is_refused_before_ready_and_a_refusal_leaves_nothing(): void
    {
        $order = $this->workOrder(null, 1000, WorkOrder::IN_WORK);
        $pad = $this->part();
        $a = $this->lay($pad, $this->aCell(), '2');
        $this->answer($this->request($order, $pad, '2'), [$a->id => '2']);

        $this->put("/service/{$order->id}/handover")->assertSessionHasErrors(['status' => 'Տեխսպասարկումը «Աշխատանքում» է․ հանձնել կարելի է միայն «Պատրաստ»-ից։']);
        // the step route never hands over (B-WORK-9)
        $this->put("/service/{$order->id}/status", ['status' => WorkOrder::HANDED_OVER])->assertSessionHasErrors('status');
        $this->assertSame([0, '2', 1, WorkOrder::IN_WORK], [Sale::query()->count(), $this->qty($a), StockReservation::query()->count(), $order->refresh()->status]);

        // nothing issued: handed over with no sale
        $empty = $this->workOrder($this->car($this->client('Աննա', '093 00 00 00'), ['plate' => '01 AA 001']), 1000, WorkOrder::READY);
        $this->put("/service/{$empty->id}/handover")->assertSessionHasNoErrors()->assertSessionHas('flash.message', 'Հանձնված է։');
        $this->assertArrayHasKey('sale', session('flash'));
        $this->assertNull(session('flash')['sale']);
        $this->assertSame([WorkOrder::HANDED_OVER, 0], [$empty->refresh()->status, Sale::query()->count()]);
    }

    public function test_a_cancel_releases_the_reservations_by_themselves(): void
    {
        $order = $this->workOrder();
        $pad = $this->part();
        $a = $this->lay($pad, $this->aCell(), '3');
        $this->answer($this->request($order, $pad, '3'), [$a->id => '3']);

        $this->put("/service/{$order->id}/cancel", ['reason' => 'Չեկավ'])->assertSessionHasNoErrors();

        $this->assertSame([0, '3'], [StockReservation::query()->count(), $this->qty($a)]);
        // free again: another person takes it
        $this->post('/warehouse/exit/write-offs', ['stock_id' => $a->id, 'quantity' => 3, 'reason' => 'internal_use'])->assertSessionHasNoErrors();
        $this->assertNull($this->qty($a));
    }

    public function test_a_direct_sale_needs_a_client_and_takes_the_stock_down_at_once(): void
    {
        $client = $this->client('Աննա', '093 00 00 00');
        $pad = $this->part(['name_hy' => 'Կոճղակ', 'sale_price' => 18000]);
        $oil = $this->part(['name_hy' => 'Յուղ', 'unit' => 'լ', 'sale_price' => 4000]);
        $a = $this->lay($pad, $this->aCell('A', '01', '01'), '3');
        $o = $this->lay($oil, $this->aCell('A', '01', '02'), '2');
        $ok = ['client_id' => $client->id, 'lines' => [['stock_id' => $a->id, 'quantity' => 2], ['stock_id' => $o->id, 'quantity' => '0.5', 'price' => 3000]]];

        $this->post('/warehouse/exit/sales', ['client_id' => ''] + $ok)->assertSessionHasErrors(['client_id' => 'Լրացրեք՝ «Հաճախորդ»։']);
        $this->post('/warehouse/exit/sales', ['lines' => []] + $ok)->assertSessionHasErrors('lines');
        $this->post('/warehouse/exit/sales', ['lines' => [['stock_id' => $a->id, 'quantity' => 4]]] + $ok)->assertSessionHasErrors(['lines.0.quantity' => 'Այստեղ կա միայն 3 հատ։']);
        $this->post('/warehouse/exit/sales', ['lines' => [['stock_id' => $a->id, 'quantity' => '1.5']]] + $ok)->assertSessionHasErrors('lines.0.quantity');
        $this->post('/warehouse/exit/sales', ['lines' => [['stock_id' => 999999, 'quantity' => 1]]] + $ok)->assertSessionHasErrors(['lines.0.stock_id' => 'Այս տեղն այլևս չունի այդ պահեստամասը․ թարմացրեք էջը։']);
        $this->post('/warehouse/exit/sales', ['lines' => [['stock_id' => $a->id, 'quantity' => 1, 'price' => -1]]] + $ok)->assertSessionHasErrors('lines.0.price');
        $this->assertSame(0, Sale::query()->count());

        $this->post('/warehouse/exit/sales', $ok)->assertSessionHasNoErrors()->assertSessionHas('flash.number', Sale::query()->first()?->number);
        $sale = Sale::query()->sole();
        $this->assertSame([null, $client->id, 2 * 18000 + 1500], [$sale->work_order_id, $sale->client_id, $sale->total]);
        $this->assertSame(['1', '1.5'], [$this->qty($a), $this->qty($o)]);

        app(ClientService::class)->setArchived($client, true);
        $this->post('/warehouse/exit/sales', $ok)->assertSessionHasErrors(['client_id' => '«Աննա» հաճախորդն արխիվացված է։ Նախ վերականգնեք նրան կամ ընտրեք այլ հաճախորդ։']);
    }

    public function test_a_return_gives_back_at_most_what_was_sold_good_to_no_place_broken_written_off(): void
    {
        $client = $this->client('Աննա', '093 00 00 00');
        $pad = $this->part(['name_hy' => 'Կոճղակ', 'sale_price' => 18000]);
        $a = $this->lay($pad, $this->aCell(), '5');
        $this->post('/warehouse/exit/sales', ['client_id' => $client->id, 'lines' => [['stock_id' => $a->id, 'quantity' => 3, 'price' => 10000]]])->assertSessionHasNoErrors();
        $sale = Sale::query()->sole();
        $line = $sale->lines()->sole();
        $url = '/warehouse/exit/returns';

        $this->post($url, ['sale_id' => $sale->id, 'lines' => [['sale_line_id' => $line->id, 'quantity' => 4]]])
            ->assertSessionHasErrors(['lines.0.quantity' => 'Վերադարձնել կարելի է առավելագույնը 3 հատ (վաճառվածից հանած արդեն վերադարձվածը)։']);
        $this->post($url, ['sale_id' => $sale->id, 'lines' => [['sale_line_id' => 999999, 'quantity' => 1]]])->assertSessionHasErrors('lines.0.sale_line_id');
        $this->post($url, ['sale_id' => $sale->id, 'lines' => []])->assertSessionHasErrors('lines');

        // one good back to «no place», one broken written off at once
        $this->post($url, ['sale_id' => $sale->id, 'note' => 'Չհամապատասխանեց', 'lines' => [['sale_line_id' => $line->id, 'quantity' => 1]]])->assertSessionHasNoErrors();
        $this->post($url, ['sale_id' => $sale->id, 'lines' => [['sale_line_id' => $line->id, 'quantity' => 1, 'broken' => true]]])->assertSessionHasNoErrors();
        $this->assertSame('1', $this->qty(Stock::query()->where('part_id', $pad->id)->whereNull('cell_id')->whereNull('place_description_id')->sole()));
        $returns = SaleReturn::query()->orderBy('id')->get();
        $this->assertMatchesRegularExpression('/^R-\d{4,}$/', $returns[0]->number);
        $this->assertSame([$client->id, 'Չհամապատասխանեց', 10000], [$returns[0]->client_id, $returns[0]->note, $returns[0]->lines()->sole()->amount]);
        $broken = WriteOff::query()->sole();
        $this->assertSame([WriteOff::DAMAGED, null, $returns[1]->number], [$broken->reason, $broken->stock_id, $broken->note]);
        $this->assertSame($broken->id, $returns[1]->lines()->sole()->write_off_id);

        // what is left to come back: 1
        $this->post($url, ['sale_id' => $sale->id, 'lines' => [['sale_line_id' => $line->id, 'quantity' => 2]]])
            ->assertSessionHasErrors(['lines.0.quantity' => 'Վերադարձնել կարելի է առավելագույնը 1 հատ (վաճառվածից հանած արդեն վերադարձվածը)։']);
        // AS-023: the sales and the returns in one list, newest first
        $this->get('/warehouse/exit?tab=sales')->assertInertia(fn (Assert $p) => $p->has('feed.data', 3)
            ->where('feed.data.0.kind', 'return')->where('feed.data.2.kind', 'sale')->where('feed.data.2.number', $sale->number)->where('feed.data.2.has_return', true));
        $this->get("/warehouse/exit?tab=sales&sale={$sale->id}", self::partial('sale'))
            ->assertJsonPath('props.sale.lines.0.returned', '2')->assertJsonPath('props.sale.lines.0.returnable', '1')->assertJsonCount(2, 'props.sale.returns');
        $this->get("/clients/{$client->id}")->assertInertia(fn (Assert $p) => $p->has('purchases.returns', 2));
        // a line of another sale is not this one's
        $this->post('/warehouse/exit/sales', ['client_id' => $client->id, 'lines' => [['stock_id' => $a->id, 'quantity' => 1]]])->assertSessionHasNoErrors();
        $other = Sale::query()->orderByDesc('id')->first();
        $this->post($url, ['sale_id' => $other->id, 'lines' => [['sale_line_id' => $line->id, 'quantity' => 1]]])
            ->assertSessionHasErrors(['lines.0.sale_line_id' => "Այս տողը {$other->number} վաճառքինը չէ։"]);
    }

    public function test_a_write_off_has_its_reason_and_the_orders_damaged_items_are_written_off_by_reference(): void
    {
        $pad = $this->part(['name_hy' => 'Կոճղակ']);
        $a = $this->lay($pad, $this->aCell(), '3');
        $url = '/warehouse/exit/write-offs';

        $this->post($url, ['stock_id' => $a->id, 'quantity' => 1, 'reason' => 'other'])->assertSessionHasErrors(['note' => '«Այլ» պատճառի համար գրեք նշում։']);
        $this->post($url, ['stock_id' => $a->id, 'quantity' => 1, 'reason' => 'stolen'])->assertSessionHasErrors('reason');
        $this->post($url, ['quantity' => 1, 'reason' => 'lost'])->assertSessionHasErrors('stock_id');
        $this->post($url, ['stock_id' => $a->id, 'quantity' => 4, 'reason' => 'lost'])->assertSessionHasErrors(['quantity' => 'Այստեղ կա միայն 3 հատ։']);
        $this->post($url, ['stock_id' => $a->id, 'quantity' => '0.5', 'reason' => 'lost'])->assertSessionHasErrors('quantity');
        $this->assertSame(0, WriteOff::query()->count());

        $this->post($url, ['stock_id' => $a->id, 'quantity' => 1, 'reason' => 'other', 'note' => 'Ցուցափեղկի համար'])->assertSessionHasNoErrors();
        $this->post($url, ['stock_id' => $a->id, 'quantity' => 2, 'reason' => 'damaged'])->assertSessionHasNoErrors();
        $this->assertNull($this->qty($a));
        $this->assertSame([['other', 'Ցուցափեղկի համար'], ['damaged', null]], WriteOff::query()->orderBy('id')->get()->map(fn ($w) => [$w->reason, $w->note])->all());

        // an order's damaged item: never in stock; written off up to what is left of it
        $item = $this->damaged($pad, '3');
        $this->get('/warehouse/exit?tab=write-offs')->assertInertia(fn (Assert $p) => $p->where('damaged.0.id', $item->id)->where('damaged.0.left', '3')->has('writeOffs.data', 2));
        $this->post($url, ['damaged_item_id' => $item->id, 'quantity' => 2, 'reason' => 'damaged'])->assertSessionHasNoErrors();
        $this->post($url, ['damaged_item_id' => $item->id, 'quantity' => 2, 'reason' => 'damaged'])->assertSessionHasErrors(['quantity' => 'Այս վնասվածից դուրս գրելու է մնացել միայն 1 հատ։']);
        $this->post($url, ['damaged_item_id' => $item->id, 'quantity' => 1, 'reason' => 'damaged'])->assertSessionHasNoErrors();
        $this->get('/warehouse/exit?tab=write-offs')->assertInertia(fn (Assert $p) => $p->has('damaged', 0));
        $this->assertNull(WriteOff::query()->orderByDesc('id')->first()->stock_id);

        // a part sold or written off is never deleted (B-PARTS-12)
        $this->delete("/warehouse/parts/{$pad->id}")->assertSessionHasErrors('part');
    }

    public function test_the_missing_becomes_a_new_draft_order_or_attaches_to_a_draft_or_waiting_one(): void
    {
        $order = $this->workOrder();
        $pad = $this->part(['name_hy' => 'Կոճղակ']);
        $oil = $this->part(['name_hy' => 'Յուղ', 'unit' => 'լ']);
        $a = $this->lay($pad, $this->aCell(), '1');
        $padLine = $this->request($order, $pad, '4');
        $oilLine = $this->request($order, $oil, '2');
        $waiting = $this->request($order, $this->part(['name_hy' => 'Լամպ']), '1');
        $this->answer($padLine, [$a->id => '1']);
        $this->answer($oilLine, []);
        $url = "/service/{$order->id}/missing";

        $this->post($url, ['lines' => [['line_id' => $waiting->id, 'quantity' => 1]]])
            ->assertSessionHasErrors(['lines.0.line_id' => '«Լամպ»-ից պակաս չկա․ պահեստը տվել է այն ամբողջությամբ կամ դեռ չի պատասխանել։']);
        $this->post($url, ['lines' => [['line_id' => $padLine->id, 'quantity' => '1.5']]])->assertSessionHasErrors('lines.0.quantity');
        $this->post($url, ['lines' => []])->assertSessionHasErrors('lines');

        // a new draft, no supplier yet, the quantity changed by the person (3 missing, 2 ordered)
        $this->post($url, ['lines' => [['line_id' => $padLine->id, 'quantity' => 2]]])->assertSessionHasNoErrors();
        $draft = Order::query()->sole();
        $this->assertSame([Order::DRAFT, null], [$draft->status, $draft->supplier_id]);
        $this->assertSame([[$pad->id, '2.000']], $draft->lines()->get()->map(fn ($l) => [$l->part_id, $l->quantity])->all());
        $this->assertSame($draft->lines()->sole()->id, $padLine->refresh()->order_line_id);
        $this->get("/service/{$order->id}")->assertInertia(fn (Assert $p) => $p->where('workOrder.parts.0.order.number', $draft->number));
        $this->post($url, ['lines' => [['line_id' => $padLine->id, 'quantity' => 1]]])
            ->assertSessionHasErrors(['lines.0.line_id' => "«Կոճղակ»-ն արդեն պատվիրված է՝ {$draft->number}։"]);

        // attached to the same draft: a new line for the oil
        $this->post($url, ['order_id' => $draft->id, 'lines' => [['line_id' => $oilLine->id, 'quantity' => '2.5']]])->assertSessionHasNoErrors();
        $this->assertSame([[$pad->id, '2.000'], [$oil->id, '2.500']], $draft->lines()->orderBy('id')->get()->map(fn ($l) => [$l->part_id, $l->quantity])->all());

        // a cancelled order gives its links back: the missing may be ordered again, into an existing line (quantity added)
        $supplier = Supplier::query()->create(['name' => 'Չինաստան ՍՊԸ', 'is_active' => true]);
        $other = app(OrderService::class)->create(['supplier_id' => $supplier->id, 'lines' => [['part_id' => $pad->id, 'quantity' => 5000]]], $this->by(), true);
        app(OrderService::class)->cancel($draft, 'Սխալ', $this->by());
        $this->assertNull($padLine->refresh()->order_line_id);
        $this->post($url, ['order_id' => $other->id, 'lines' => [['line_id' => $padLine->id, 'quantity' => 3]]])->assertSessionHasNoErrors();
        $this->assertSame('8.000', $other->lines()->sole()->quantity);
        $this->assertSame($other->lines()->sole()->id, $padLine->refresh()->order_line_id);

        // only a draft or a waiting order takes more lines (D-AS-36 Q2 (a))
        app(OrderService::class)->activate($other, 'PO-1', null, $this->by());
        $this->post($url, ['order_id' => $other->id, 'lines' => [['line_id' => $oilLine->id, 'quantity' => 1]]])
            ->assertSessionHasErrors(['order_id' => "{$other->number}-ը «Ակտիվ» է․ կցել կարելի է միայն սևագիր կամ սպասման մեջ պատվերին։"]);
        $this->post($url, ['order_id' => 999999, 'lines' => [['line_id' => $oilLine->id, 'quantity' => 1]]])->assertSessionHasErrors('order_id');

        // a line of another work order is not this one's; a closed work order orders nothing
        $second = $this->workOrder($this->car($this->client('Աննա', '093 00 00 00'), ['plate' => '01 AA 001']));
        $this->post("/service/{$second->id}/missing", ['lines' => [['line_id' => $oilLine->id, 'quantity' => 1]]])
            ->assertSessionHasErrors(['lines.0.line_id' => "Այս տողը {$second->number}-ինը չէ։"]);
        app(WorkOrderService::class)->cancel($order, 'Չեկավ', $this->by());
        $this->post($url, ['lines' => [['line_id' => $oilLine->id, 'quantity' => 1]]])
            ->assertSessionHasErrors(['lines' => "{$order->number}-ը «Չեղարկված» է․ պակասն այլևս չի պատվիրվում։"]);
    }

    public function test_the_general_remaining_attaches_to_a_draft_or_waiting_order_of_its_supplier(): void
    {
        $supplier = Supplier::query()->create(['name' => 'Չինաստան ՍՊԸ', 'is_active' => true]);
        $another = Supplier::query()->create(['name' => 'Այլ', 'is_active' => true]);
        $pad = $this->part(['name_hy' => 'Կոճղակ']);
        $old = app(OrderService::class)->create(['supplier_id' => $supplier->id, 'lines' => [['part_id' => $pad->id, 'quantity' => 5000]]], $this->by(), true);
        // in an invoice, 2 of 5 confirmed: 3 remaining
        Order::query()->whereKey($old->id)->update(['status' => Order::PICKUP, 'supplier_order_no' => 'PO-7']);
        OrderLine::query()->where('order_id', $old->id)->update(['confirmed_quantity' => '2']);
        $line = OrderLine::query()->where('order_id', $old->id)->sole();
        $target = app(OrderService::class)->create(['supplier_id' => $supplier->id, 'lines' => [['part_id' => $pad->id, 'quantity' => 1000]]], $this->by());
        $foreign = app(OrderService::class)->create(['supplier_id' => $another->id, 'lines' => [['part_id' => $pad->id, 'quantity' => 1000]]], $this->by());
        $url = '/orders/remaining/attach';
        // AS-023 (B-REMAIN-9, B-EXIT-17): the window gets the remaining lines' suppliers' drafts and waiting orders only
        $this->get('/orders/remaining')->assertInertia(fn (Assert $p) => $p->has('remaining.orders', 1)->where('remaining.orders.0.number', $target->number));

        $this->post($url, ['supplier_id' => $supplier->id, 'order_id' => $foreign->id, 'lines' => [['line_id' => $line->id, 'quantity' => 3]]])
            ->assertSessionHasErrors(['order_id' => "{$foreign->number}-ը այս մատակարարինը չէ․ ընտրեք նրա պատվերներից մեկը։"]);
        $this->post($url, ['supplier_id' => $supplier->id, 'lines' => [['line_id' => $line->id, 'quantity' => 3]]])->assertSessionHasErrors('order_id');

        $this->post($url, ['supplier_id' => $supplier->id, 'order_id' => $target->id, 'lines' => [['line_id' => $line->id, 'quantity' => 3]]])
            ->assertSessionHasNoErrors()->assertRedirect("/orders/{$target->id}");
        $this->assertSame('4.000', $target->lines()->sole()->quantity);
        $this->assertSame([true, $target->lines()->sole()->id], [$line->refresh()->is_filled, $line->carried_to_line_id]);
        // gone from the list
        $this->post($url, ['supplier_id' => $supplier->id, 'order_id' => $target->id, 'lines' => [['line_id' => $line->id, 'quantity' => 3]]])->assertSessionHasErrors('lines.0.line_id');
    }

    public function test_a_line_split_over_places_and_its_returns_are_rounded_once_as_a_whole(): void
    {
        // 333 ֏ a litre: 0.5 + 0.5 from two places is 333 on the order and in the sale, never 167 + 167
        $order = $this->workOrder(null, 1000, WorkOrder::READY);
        $oil = $this->part(['name_hy' => 'Յուղ', 'unit' => 'լ', 'sale_price' => 333]);
        $a = $this->lay($oil, $this->aCell('A', '01', '01'), '0.5');
        $b = $this->lay($oil, $this->aCell('A', '01', '02'), '1');
        $this->answer($this->request($order, $oil, '1'), [$a->id => '0.5', $b->id => '0.5']);
        $this->put("/service/{$order->id}/handover")->assertSessionHasNoErrors();
        $sale = Sale::query()->sole();
        $this->assertSame([333, [167, 166]], [$sale->total, SaleLine::query()->orderBy('id')->pluck('amount')->all()]);
        $this->get("/service/{$order->id}")->assertInertia(fn (Assert $p) => $p->where('workOrder.totals.parts', 333));

        // 1.5 լ sold for 500: three returns of 0.5 give back 500, never 501
        $client = $this->client('Աննա', '093 00 00 00');
        $this->post('/warehouse/exit/sales', ['client_id' => $client->id, 'lines' => [['stock_id' => $b->id, 'quantity' => '0.5']]])->assertSessionHasNoErrors();
        $c = $this->lay($oil, $this->aCell('A', '01', '03'), '2');
        $this->post('/warehouse/exit/sales', ['client_id' => $client->id, 'lines' => [['stock_id' => $c->id, 'quantity' => '1.5']]])->assertSessionHasNoErrors();
        $direct = Sale::query()->orderByDesc('id')->first();
        $line = $direct->lines()->sole();
        $this->assertSame(500, $line->amount);
        foreach ([1, 2, 3] as $_) {
            $this->post('/warehouse/exit/returns', ['sale_id' => $direct->id, 'lines' => [['sale_line_id' => $line->id, 'quantity' => '0.5']]])->assertSessionHasNoErrors();
        }
        $this->assertSame(500, (int) DB::table('sale_return_lines')->where('sale_line_id', $line->id)->sum('amount'));
    }

    public function test_a_part_priced_0_needs_a_price_and_a_write_off_has_one_source(): void
    {
        $client = $this->client('Աննա', '093 00 00 00');
        $bare = $this->part(['name_hy' => 'Անգին', 'sale_price' => 0]);
        $a = $this->lay($bare, $this->aCell(), '2');

        $this->post('/warehouse/exit/sales', ['client_id' => $client->id, 'lines' => [['stock_id' => $a->id, 'quantity' => 1]]])
            ->assertSessionHasErrors(['lines.0.price' => '«Անգին»-ը վաճառքի գին չունի․ գրեք գինը։']);
        $this->post('/warehouse/exit/sales', ['client_id' => $client->id, 'lines' => [['stock_id' => $a->id, 'quantity' => 1, 'price' => 0]]])->assertSessionHasNoErrors();

        $item = $this->damaged($bare, '1');
        $this->post('/warehouse/exit/write-offs', ['stock_id' => $a->id, 'damaged_item_id' => $item->id, 'quantity' => 1, 'reason' => 'damaged'])
            ->assertSessionHasErrors(['stock_id' => 'Ընտրեք կամ տեղը, կամ վնասված ապրանքը, ոչ երկուսը։']);
        $this->assertSame(0, WriteOff::query()->count());

        // O10's attach to an order that does not exist: refused on its field, not a 404
        $this->post('/orders/remaining/attach', ['supplier_id' => Supplier::query()->create(['name' => 'Այլ մատակարար', 'is_active' => true])->id, 'order_id' => 999999, 'lines' => [['line_id' => 1, 'quantity' => 1]]])
            ->assertSessionHasErrors(['order_id' => 'Այդպիսի պատվեր չկա․ ընտրեք ցանկից։']);
    }

    public function test_access_each_route_names_its_key(): void
    {
        $order = $this->workOrder(null, 1000, WorkOrder::READY);
        $pad = $this->part();
        $a = $this->lay($pad, $this->aCell(), '2');
        $line = $this->request($order, $pad, '1');

        // a person without warehouse.exit: no badge, every «Ելք» route refused
        $this->actingAs($this->personWith(['warehouse.view', 'service.view', 'service.manage']));
        $this->get('/warehouse')->assertInertia(fn (Assert $p) => $p->where('exitRequests', null));
        $this->get('/warehouse/exit')->assertForbidden();
        $this->put("/warehouse/exit/requests/{$line->id}", ['picks' => []])->assertForbidden();
        $this->post('/warehouse/exit/sales', [])->assertForbidden();
        $this->post('/warehouse/exit/returns', [])->assertForbidden();
        $this->post('/warehouse/exit/write-offs', [])->assertForbidden();
        // S6 makes an order: orders.manage
        $this->post("/service/{$order->id}/missing", [])->assertForbidden();
        $this->post('/orders/remaining/attach', [])->assertForbidden();

        // warehouse.exit alone: «Ելք», not the handover
        $this->actingAs($this->personWith(['warehouse.exit']));
        $this->get('/warehouse/exit')->assertOk();
        $this->put("/service/{$order->id}/handover")->assertForbidden();
        $this->assertSame(WorkOrder::READY, $order->refresh()->status);

        auth()->logout();
        foreach ([['get', '/warehouse/exit'], ['put', "/warehouse/exit/requests/{$line->id}"], ['post', '/warehouse/exit/sales'], ['post', '/warehouse/exit/returns'],
            ['post', '/warehouse/exit/write-offs'], ['put', "/service/{$order->id}/handover"], ['post', "/service/{$order->id}/missing"], ['post', '/orders/remaining/attach']] as [$verb, $url]) {
            $this->{$verb}($url, [])->assertRedirect('/login');
        }
        $this->assertSame('2', $this->qty($a));
    }

    public function test_the_page_s_partial_reloads_the_part_s_places_and_the_client_picker(): void
    {
        $pad = $this->part(['name_hy' => 'Կոճղակ', 'sale_price' => 18000]);
        $a = $this->lay($pad, $this->aCell(), '3');
        $this->answer($this->request($this->workOrder(), $pad, '1'), [$a->id => '1']);
        $this->client('Աննա', '093 00 00 00');

        $this->get("/warehouse/exit?part={$pad->id}")->assertInertia(fn (Assert $p) => $p->missing('partPlaces'));
        $this->get("/warehouse/exit?part={$pad->id}", self::partial('partPlaces'))
            ->assertJsonPath('props.partPlaces.part.sale_price', 18000)->assertJsonPath('props.partPlaces.free', '2')
            ->assertJsonPath('props.partPlaces.places.0.reserved', '1')->assertJsonPath('props.partPlaces.places.0.free', '2');
        $this->get('/warehouse/exit?client_q=Աննա', self::partial('clientOptions'))
            ->assertJsonPath('props.clientOptions.0.name', 'Աննա');
    }

    /** @return array<string, string> the headers of an Inertia partial reload of the «Ելք» page */
    private static function partial(string $prop): array
    {
        return ['X-Inertia' => 'true', 'X-Inertia-Partial-Component' => 'Warehouse/Exit', 'X-Inertia-Partial-Data' => $prop, 'X-Inertia-Version' => (string) app(HandleInertiaRequests::class)->version(request())];
    }
}
