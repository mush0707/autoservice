<?php

namespace Tests\Feature\Service;

use App\Clients\ClientService;
use App\Models\Car;
use App\Models\Service;
use App\Models\ServiceGroup;
use App\Models\WorkOrder;
use App\Models\WorkOrderPart;
use App\Models\WorkOrderStatusChange;
use App\Models\WorkOrderWork;
use App\Service\WorkOrderCancelled;
use App\Service\WorkOrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Inertia\Inertia;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Clients\Builds;
use Tests\TestCase;
use Tests\Warehouse\Http;

/** S1–S4, S7–S9 through their routes: the pages' props, each action's answer (`flash`) and each refusal on its field (B-WORK, B-SERVICE). */
final class ServiceRoutesTest extends TestCase
{
    use Builds, Http, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpHttp();
        $this->actingAs($this->admin());
    }

    public function test_a_new_work_order_is_numbered_raises_the_mileage_and_opens_its_page(): void
    {
        $car = $this->car($this->client(), ['mileage' => 12400]);

        $this->post('/service', ['client_id' => $car->client_id, 'car_id' => $car->id, 'mileage' => 12399])
            ->assertSessionHasErrors(['mileage' => 'Վազքը չի կարող պակաս լինել մեքենայի վերջին վազքից՝ 12 400 կմ։']);
        $this->post('/service', ['client_id' => $car->client_id, 'car_id' => $car->id, 'mileage' => 12600, 'complaint' => ' Ճռռում է '])
            ->assertSessionHasNoErrors()->assertRedirect('/service/'.WorkOrder::query()->sole()->id)->assertSessionHas('flash.type', 'success');
        $this->post('/service', ['client_id' => $car->client_id, 'car_id' => $car->id, 'mileage' => 12600])->assertSessionHasNoErrors();

        $orders = WorkOrder::query()->orderBy('id')->get();
        // the refused create took no number: its refusal came before the sequence
        // T-0001… from a sequence a rolled-back test does not rewind: the shape and the order are the rule
        $this->assertMatchesRegularExpression('/^T-\d{4,}$/', $orders[0]->number);
        $this->assertSame(sprintf('T-%04d', (int) substr($orders[0]->number, 2) + 1), $orders[1]->number);
        $this->assertSame([WorkOrder::ACCEPTED, 12600, 'Ճռռում է'], [$orders[0]->status, $orders[0]->mileage, $orders[0]->complaint]);
        $this->assertSame(12600, $car->refresh()->mileage);
        $this->assertSame([null, WorkOrder::ACCEPTED], [WorkOrderStatusChange::query()->first()->from_status, WorkOrderStatusChange::query()->first()->to_status]);
    }

    public function test_the_new_work_order_is_refused_on_its_field(): void
    {
        $aram = $this->client();
        $car = $this->car($aram);
        $anna = $this->client('Աննա', '093 00 00 00');
        $ok = ['client_id' => $aram->id, 'car_id' => $car->id, 'mileage' => 2000];

        $this->post('/service', ['client_id' => $anna->id] + $ok)->assertSessionHasErrors(['car_id' => 'Այս մեքենան «Աննա»-ինը չէ։ Ընտրեք նրա մեքենաներից մեկը կամ ավելացրեք նորը։']);
        $this->post('/service', ['mileage' => ''] + $ok)->assertSessionHasErrors(['mileage' => 'Լրացրեք՝ «Վազք»։']);
        $this->post('/service', ['mileage' => '1.5'] + $ok)->assertSessionHasErrors('mileage');
        $this->post('/service', ['car_id' => 999999] + $ok)->assertSessionHasErrors('car_id');
        app(ClientService::class)->setArchived($aram, true);
        $this->post('/service', $ok)->assertSessionHasErrors(['client_id' => '«Արամ Պետրոսյան» հաճախորդն արխիվացված է։ Նախ վերականգնեք նրան կամ ընտրեք այլ հաճախորդ։']);
        $this->assertSame(0, WorkOrder::query()->count());
    }

    public function test_works_from_the_library_or_typed_their_edit_and_removal(): void
    {
        $order = $this->workOrder();
        $oil = $this->service('Յուղի փոխարինում', 5000);

        $this->post("/service/{$order->id}/works", ['service_id' => $oil->id])->assertSessionHasNoErrors();
        $this->post("/service/{$order->id}/works", ['service_id' => $oil->id, 'price' => 4000])->assertSessionHasNoErrors();
        $this->post("/service/{$order->id}/works", ['name' => 'Լվացում', 'price' => 2000, 'note' => 'ներսից'])->assertSessionHasNoErrors();
        $this->assertSame([['Յուղի փոխարինում', 5000, $oil->id], ['Յուղի փոխարինում', 4000, $oil->id], ['Լվացում', 2000, null]],
            WorkOrderWork::query()->orderBy('id')->get()->map(fn ($w) => [$w->name, $w->price, $w->service_id])->all());

        // the library's price changes; the work order keeps the price it copied (B-SERVICE-3)
        $this->put("/services/{$oil->id}", ['group_id' => $oil->group_id, 'name_hy' => 'Յուղի փոխարինում', 'name_en' => 'Oil', 'price' => 7000])->assertSessionHasNoErrors();
        $this->assertSame(5000, WorkOrderWork::query()->orderBy('id')->first()->price);

        $this->post("/service/{$order->id}/works", ['price' => 100])->assertSessionHasErrors(['name' => 'Լրացրեք՝ «Անուն»։']);
        $this->post("/service/{$order->id}/works", ['name' => 'Լվացում'])->assertSessionHasErrors(['price' => 'Լրացրեք՝ «Գին»։']);
        $this->post("/service/{$order->id}/works", ['name' => 'Լվացում', 'price' => -1])->assertSessionHasErrors('price');
        $this->post("/service/{$order->id}/works", ['name' => 'Լվացում', 'price' => '1.5'])->assertSessionHasErrors('price');
        $this->put("/services/{$oil->id}/archived", ['is_archived' => true])->assertSessionHasNoErrors();
        $this->post("/service/{$order->id}/works", ['service_id' => $oil->id])->assertSessionHasErrors(['service_id' => 'Այս ծառայությունն արխիվացված է։ Ընտրեք ցանկից կամ գրեք աշխատանքը ձեռքով։']);

        $work = WorkOrderWork::query()->orderByDesc('id')->first();
        $this->put("/service/{$order->id}/works/{$work->id}", ['name' => 'Լվացում և չորացում', 'price' => 2500])->assertSessionHasNoErrors();
        $this->assertSame(['Լվացում և չորացում', 2500, 'ներսից'], [$work->refresh()->name, $work->price, $work->note]);
        // an edit sends only what changed: the name kept when only the price comes (AS-006)
        $this->put("/service/{$order->id}/works/{$work->id}", ['price' => 2600])->assertSessionHasNoErrors();
        $this->assertSame(['Լվացում և չորացում', 2600], [$work->refresh()->name, $work->price]);
        $this->put("/service/{$order->id}/works/{$work->id}", ['name' => ''])->assertSessionHasErrors('name');
        $this->delete("/service/{$order->id}/works/{$work->id}")->assertSessionHasNoErrors();
        $this->assertSame(2, WorkOrderWork::query()->count());

        // a work of another order is not this order's
        $other = $this->workOrder($this->car($this->client('Աննա', '093 00 00 00'), ['plate' => '01 AA 001']));
        $first = WorkOrderWork::query()->orderBy('id')->first();
        $this->delete("/service/{$other->id}/works/{$first->id}")->assertNotFound();
        $this->put("/service/{$other->id}/works/{$first->id}", ['price' => 1])->assertNotFound();
        $line = WorkOrderPart::query()->create(['work_order_id' => $order->id, 'part_id' => $this->part()->id, 'quantity' => '1', 'price' => 1]);
        $this->put("/service/{$other->id}/parts/{$line->id}", ['price' => 2])->assertNotFound();
        $this->delete("/service/{$other->id}/parts/{$line->id}")->assertNotFound();
    }

    public function test_parts_are_requests_to_the_warehouse_priced_from_the_sale_price(): void
    {
        $order = $this->workOrder();
        $pad = $this->part(['name_hy' => 'Կոճղակ', 'sale_price' => 18000]);
        $oil = $this->part(['name_hy' => 'Յուղ', 'unit' => 'լ', 'sale_price' => 4000]);
        $nocode = $this->part(['name_hy' => 'Անկոդ', 'oem_code' => null]);

        $this->post("/service/{$order->id}/parts", ['part_id' => $pad->id, 'quantity' => '2'])->assertSessionHasNoErrors();
        $this->post("/service/{$order->id}/parts", ['part_id' => $oil->id, 'quantity' => '4.5', 'price' => 3500])->assertSessionHasNoErrors();
        $lines = WorkOrderPart::query()->orderBy('id')->get();
        $this->assertSame([['2.000', 18000, 'requested', '0.000'], ['4.500', 3500, 'requested', '0.000']],
            $lines->map(fn ($l) => [$l->quantity, $l->price, $l->status, $l->issued_quantity])->all());

        $this->post("/service/{$order->id}/parts", ['part_id' => $pad->id, 'quantity' => '1'])->assertSessionHasErrors(['part_id' => '«Կոճղակ»-ն արդեն սպասում է պահեստին։ Փոխեք այդ տողի քանակը։']);
        $this->post("/service/{$order->id}/parts", ['part_id' => $nocode->id, 'quantity' => '1'])->assertSessionHasErrors(['part_id' => '«Անկոդ»-ը կոդ չունի։ Նախ պահեստում տվեք դրա կոդը, հետո հարցրեք։']);
        $whole = $this->part(['name_hy' => 'Մոմ']);
        $this->post("/service/{$order->id}/parts", ['part_id' => $whole->id, 'quantity' => '1.5'])->assertSessionHasErrors(['quantity' => 'Քանակը պետք է ամբողջ թիվ լինի (հատ)։']);
        $this->post("/service/{$order->id}/parts", ['part_id' => $whole->id, 'quantity' => '0'])->assertSessionHasErrors('quantity');
        $this->post("/service/{$order->id}/parts", ['part_id' => $whole->id, 'quantity' => '1.0001'])->assertSessionHasErrors('quantity');
        $gone = $this->part(['name_hy' => 'Հին', 'is_archived' => true]);
        $this->post("/service/{$order->id}/parts", ['part_id' => $gone->id, 'quantity' => '1'])->assertSessionHasErrors(['part_id' => 'Այս պահեստամասն արխիվացված է։ Ընտրեք ակտիվ պահեստամաս։']);
        $this->assertSame(2, WorkOrderPart::query()->count());

        // a waiting request changes and goes
        $this->put("/service/{$order->id}/parts/{$lines[0]->id}", ['quantity' => '3', 'price' => 17000])->assertSessionHasNoErrors();
        $this->assertSame(['3.000', 17000], [$lines[0]->refresh()->quantity, $lines[0]->price]);
        // a quantity alone keeps the price another person set meanwhile (AS-006)
        DB::table('work_order_parts')->where('id', $lines[0]->id)->update(['price' => 16500]);
        $this->put("/service/{$order->id}/parts/{$lines[0]->id}", ['quantity' => '3'])->assertSessionHasNoErrors();
        $this->assertSame(16500, $lines[0]->refresh()->price);
        $this->put("/service/{$order->id}/parts/{$lines[0]->id}", ['quantity' => '2.5', 'price' => 17000])->assertSessionHasErrors(['quantity' => 'Քանակը պետք է ամբողջ թիվ լինի (հատ)։']);
        $this->delete("/service/{$order->id}/parts/{$lines[1]->id}")->assertSessionHasNoErrors();
        $this->assertSame(1, WorkOrderPart::query()->count());

        // answered by the warehouse (AS-021): its quantity and the line stay, its price may change while open (B-WORK-8)
        DB::table('work_order_parts')->where('id', $lines[0]->id)->update(['status' => 'answered', 'issued_quantity' => '2.000']);
        $this->put("/service/{$order->id}/parts/{$lines[0]->id}", ['quantity' => '4', 'price' => 17000])
            ->assertSessionHasErrors(['quantity' => 'Պահեստն արդեն պատասխանել է այս տողին․ ավելին պետք է՝ ավելացրեք նոր հարցում։']);
        $this->put("/service/{$order->id}/parts/{$lines[0]->id}", ['quantity' => '3', 'price' => 16000])->assertSessionHasNoErrors();
        $this->assertSame(16000, $lines[0]->refresh()->price);
        $this->delete("/service/{$order->id}/parts/{$lines[0]->id}")->assertSessionHasErrors(['part' => 'Պահեստն արդեն պատասխանել է այս տողին․ ավելին պետք է՝ ավելացրեք նոր հարցում։']);
        // a new request of the same part is allowed once the first is answered
        $this->post("/service/{$order->id}/parts", ['part_id' => $pad->id, 'quantity' => '1'])->assertSessionHasNoErrors();
    }

    public function test_the_steps_one_at_a_time_with_who_and_when(): void
    {
        $order = $this->workOrder();

        $this->put("/service/{$order->id}/status", ['status' => 'ready'])->assertSessionHasErrors(['status' => 'Տեխսպասարկումը «Ընդունված» է․ չի կարող անցնել «Պատրաստ»։']);
        $this->put("/service/{$order->id}/status", ['status' => 'handed_over'])->assertSessionHasErrors(['status' => 'Տեխսպասարկումը «Ընդունված» է․ չի կարող անցնել «Հանձնված»։']);
        $this->put("/service/{$order->id}/status", ['status' => 'cancelled'])->assertSessionHasErrors('status');
        $this->put("/service/{$order->id}/status", ['status' => 'in_work'])->assertSessionHasNoErrors();
        $this->put("/service/{$order->id}/status", ['status' => 'in_work'])->assertSessionHasErrors('status');
        $this->put("/service/{$order->id}/status", ['status' => 'ready'])->assertSessionHasNoErrors();
        $this->assertSame(WorkOrder::READY, $order->refresh()->status);

        $this->get("/service/{$order->id}")->assertOk()->assertInertia(fn (Assert $p) => $p->component('Service/Show')
            ->where('workOrder.history.0.to', 'accepted')->where('workOrder.history.1.to', 'in_work')->where('workOrder.history.2.from', 'in_work')
            ->where('workOrder.history.2.to', 'ready')->whereNot('workOrder.history.2.who', '')->whereNot('workOrder.history.2.at', null)
            ->where('workOrder.is_open', true));
    }

    public function test_cancel_needs_its_reason_fires_the_release_hook_and_closes_the_order(): void
    {
        Event::fake([WorkOrderCancelled::class]);
        $order = $this->workOrder(null, 1000, WorkOrder::READY);
        $work = WorkOrderWork::query()->create(['work_order_id' => $order->id, 'name' => 'Լվացում', 'price' => 2000]);
        $part = WorkOrderPart::query()->create(['work_order_id' => $order->id, 'part_id' => $this->part()->id, 'quantity' => '1', 'price' => 100]);

        $this->put("/service/{$order->id}/cancel", ['reason' => ' '])->assertSessionHasErrors(['reason' => 'Լրացրեք՝ «Պատճառ»։']);
        $this->put("/service/{$order->id}/cancel", ['reason' => 'Հաճախորդը հրաժարվեց'])->assertSessionHasNoErrors();
        $this->assertSame([WorkOrder::CANCELLED, 'Հաճախորդը հրաժարվեց'], [$order->refresh()->status, $order->cancel_reason]);
        $this->assertSame(['ready', 'cancelled'], [WorkOrderStatusChange::query()->orderByDesc('id')->first()->from_status, WorkOrderStatusChange::query()->orderByDesc('id')->first()->to_status]);
        Event::assertDispatched(WorkOrderCancelled::class, fn (WorkOrderCancelled $e) => $e->order->id === $order->id);

        // nothing changes after `cancelled` (B-WORK-12)
        $closed = "{$order->number}-ը «Չեղարկված» է․ այլևս չի փոխվում։";
        $this->put("/service/{$order->id}/cancel", ['reason' => 'կրկին'])->assertSessionHasErrors(['reason' => 'Տեխսպասարկումը «Չեղարկված» է․ այլևս չի չեղարկվում։']);
        $this->put("/service/{$order->id}/status", ['status' => 'in_work'])->assertSessionHasErrors('status');
        $this->post("/service/{$order->id}/works", ['name' => 'Ա', 'price' => 1])->assertSessionHasErrors(['name' => $closed]);
        $this->put("/service/{$order->id}/works/{$work->id}", ['name' => 'Ա', 'price' => 1])->assertSessionHasErrors(['price' => $closed]);
        $this->delete("/service/{$order->id}/works/{$work->id}")->assertSessionHasErrors(['work' => $closed]);
        $this->post("/service/{$order->id}/parts", ['part_id' => $this->part()->id, 'quantity' => '1'])->assertSessionHasErrors(['part_id' => $closed]);
        $this->put("/service/{$order->id}/parts/{$part->id}", ['price' => 1])->assertSessionHasErrors(['price' => $closed]);
        $this->delete("/service/{$order->id}/parts/{$part->id}")->assertSessionHasErrors(['part' => $closed]);
        $this->assertSame([2000, 100], [$work->refresh()->price, $part->refresh()->price]);
    }

    public function test_a_handed_over_order_is_read_only(): void
    {
        $order = $this->workOrder(null, 1000, WorkOrder::READY);
        // «Հանձնել» is AS-021's (the sale): the state written here as its result
        DB::table('work_orders')->where('id', $order->id)->update(['status' => 'handed_over', 'handed_over_at' => now()]);

        $this->post("/service/{$order->id}/works", ['name' => 'Ա', 'price' => 1])->assertSessionHasErrors(['name' => "{$order->number}-ը «Հանձնված» է․ այլևս չի փոխվում։"]);
        $this->put("/service/{$order->id}/cancel", ['reason' => 'ուշ'])->assertSessionHasErrors('reason');
        $this->get("/service/{$order->id}")->assertInertia(fn (Assert $p) => $p->where('workOrder.is_open', false)->whereNot('workOrder.handed_over_at', null));
    }

    public function test_the_page_counts_works_and_the_issued_parts_only(): void
    {
        $order = $this->workOrder();
        WorkOrderWork::query()->create(['work_order_id' => $order->id, 'name' => 'Ա', 'price' => 5000]);
        WorkOrderWork::query()->create(['work_order_id' => $order->id, 'name' => 'Բ', 'price' => 2500]);
        $oil = $this->part(['unit' => 'լ']);
        $answered = WorkOrderPart::query()->create(['work_order_id' => $order->id, 'part_id' => $oil->id, 'quantity' => '4.000', 'price' => 3333]);
        DB::table('work_order_parts')->where('id', $answered->id)->update(['status' => 'answered', 'issued_quantity' => '1.500']);
        WorkOrderPart::query()->create(['work_order_id' => $order->id, 'part_id' => $this->part()->id, 'quantity' => '2', 'price' => 10000]);

        // 1.5 × 3333 = 4999.5 → 5000 (half up); the waiting request counts nothing
        $this->get("/service/{$order->id}")->assertInertia(fn (Assert $p) => $p
            ->where('workOrder.totals', ['works' => 7500, 'parts' => 5000, 'total' => 12500])
            ->where('workOrder.parts.0.issued', '1.5')->where('workOrder.parts.0.missing', '2.5')->where('workOrder.parts.0.amount', 5000)
            ->where('workOrder.parts.1.status', 'requested')->where('workOrder.parts.1.missing', '0')->where('workOrder.parts.1.amount', 0)
            ->where('workOrder.parts.0.order', null)->has('library'));
        $this->get('/service')->assertInertia(fn (Assert $p) => $p->where('workOrders.data.0.total', 12500)
            ->where('workOrders.data.0.waiting', true)->where('workOrders.data.0.missing', true));
    }

    public function test_the_list_open_first_its_filters_and_its_search(): void
    {
        $aram = $this->client('Արամ', '091 23 45 67');
        $a = $this->workOrder($this->car($aram, ['plate' => '35 OS 350', 'vin' => 'LGWEF4A50RE000001']));
        $anna = $this->client('Աննա', '093 00 00 00');
        $b = $this->workOrder($this->car($anna, ['plate' => '01 AA 001']), 1000, WorkOrder::CANCELLED);
        $c = $this->workOrder(Car::query()->where('plate', '01 AA 001')->sole(), 1100, WorkOrder::IN_WORK);
        WorkOrderPart::query()->create(['work_order_id' => $c->id, 'part_id' => $this->part()->id, 'quantity' => '1', 'price' => 1]);

        $numbers = fn (string $url) => array_column($this->get($url)->assertOk()->viewData('page')['props']['workOrders']['data'], 'number');
        $this->assertSame([$c->number, $a->number, $b->number], $numbers('/service'));
        $this->assertSame([$b->number], $numbers('/service?status=cancelled'));
        $this->assertSame([$c->number], $numbers('/service?parts=waiting'));
        $this->assertSame([], $numbers('/service?parts=missing'));
        $this->assertSame([$a->number], $numbers('/service?q='.strtolower($a->number)));
        $this->assertSame([$c->number, $b->number], $numbers('/service?q=աննա'));
        $this->assertSame([$a->number], $numbers('/service?q=091 234'));
        $this->assertSame([$c->number, $b->number], $numbers('/service?q=01aa'));
        $this->assertSame([$a->number], $numbers('/service?q=RE000001'));

        $this->get('/service')->assertInertia(fn (Assert $p) => $p->component('Service/Index')
            ->where('workOrders.data.0.client.name', 'Աննա')->where('workOrders.data.0.car.plate', '01 AA 001')
            ->where('statuses', WorkOrder::STATUSES)->has('library')->missing('clientOptions')
            // the filters' counts (AS-022): by status; the open ones waiting for the warehouse / with a line answered in part
            ->where('counts.status.in_work', 1)->where('counts.status.cancelled', 1)->where('counts.parts.waiting', 1)->where('counts.parts.missing', 0));
        $this->get('/service?q=01aa')->assertInertia(fn (Assert $p) => $p->where('counts.status.cancelled', 1)->missing('counts.status.accepted'));
        $this->get('/service?status=cancelled')->assertInertia(fn (Assert $p) => $p->where('counts.status.in_work', 1)->where('counts.parts.waiting', 0));
    }

    public function test_the_new_work_order_page_picks_its_client_and_car(): void
    {
        $aram = $this->client('Արամ', '091 23 45 67');
        $car = $this->car($aram, ['plate' => '35 OS 350']);
        $gone = $this->client('Գոռ', '093 11 11 11');
        $gone->update(['is_archived' => true]);

        $this->get('/service/new')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Service/New')
            ->where('client', null)->where('carId', null)->has('makes')->missing('clientOptions'));
        $this->get("/service/new?client={$aram->id}&car={$car->id}")->assertInertia(fn (Assert $p) => $p
            ->where('client.name', 'Արամ')->where('client.cars.0.plate', '35 OS 350')->where('carId', $car->id));
        // a car of another client is not picked; an archived client is never offered (B-CLIENT-8)
        $this->get("/service/new?client={$aram->id}&car=999999")->assertInertia(fn (Assert $p) => $p->where('carId', null));
        $this->get("/service/new?client={$gone->id}")->assertInertia(fn (Assert $p) => $p->where('client', null));
    }

    public function test_the_client_picker_is_read_on_a_partial_reload(): void
    {
        $aram = $this->client('Արամ', '091 23 45 67');
        $this->car($aram, ['plate' => '35 OS 350']);
        $this->client('Աննա', '093 00 00 00');

        $this->get('/service/new?client_q=35os', ['X-Inertia' => 'true', 'X-Inertia-Partial-Component' => 'Service/New', 'X-Inertia-Partial-Data' => 'clientOptions', 'X-Inertia-Version' => (string) app(\App\Http\Middleware\HandleInertiaRequests::class)->version(request())])
            ->assertOk()->assertJsonCount(1, 'props.clientOptions')->assertJsonPath('props.clientOptions.0.name', 'Արամ')
            ->assertJsonPath('props.clientOptions.0.cars.0.plate', '35 OS 350')->assertJsonPath('props.clientOptions.0.phone', '+374 91 23 45 67');
    }

    public function test_the_services_library(): void
    {
        $this->post('/services/groups', ['name_hy' => 'Շարժիչ', 'name_en' => 'Engine'])->assertSessionHasNoErrors();
        $this->post('/services/groups', ['name_hy' => ' շարժիչ ', 'name_en' => 'Engine 2'])->assertSessionHasErrors(['name_hy' => '«շարժիչ» խումբն արդեն կա։']);
        $group = ServiceGroup::query()->sole();
        $this->put("/services/groups/{$group->id}", ['name_hy' => 'Շարժիչ և յուղ', 'name_en' => 'Engine and oil', 'sort' => 3])->assertSessionHasNoErrors();
        $this->assertSame(['Շարժիչ և յուղ', 3], [$group->refresh()->name_hy, $group->sort]);

        $ok = ['group_id' => $group->id, 'name_hy' => 'Յուղի փոխարինում', 'name_en' => 'Oil change', 'price' => 5000];
        $this->post('/services', $ok)->assertSessionHasNoErrors();
        $this->post('/services', ['name_hy' => 'յուղի  փոխարինում'] + $ok)->assertSessionHasErrors(['name_hy' => '«Յուղի փոխարինում» ծառայությունն այս խմբում արդեն կա։']);
        $this->post('/services', ['price' => '5000.5'] + $ok)->assertSessionHasErrors('price');
        $this->post('/services', ['price' => -1] + $ok)->assertSessionHasErrors('price');
        $this->post('/services', ['group_id' => 999999] + $ok)->assertSessionHasErrors('group_id');
        $this->post('/services', ['name_en' => ''] + $ok)->assertSessionHasErrors('name_en');
        $service = Service::query()->sole();
        $this->put("/services/{$service->id}/archived", ['is_archived' => true])->assertSessionHasNoErrors();
        $this->post('/services', $ok)->assertSessionHasErrors(['name_hy' => '«Յուղի փոխարինում» ծառայությունն այս խմբում արխիվացված է։ Վերականգնեք այն։']);

        // the window sees the archived marked, from the list and from a work order's page (its picker offers the active only —
        // the page filters, AS-022); «Օգտագործված» counts the work orders that hold the work
        $order = $this->workOrder();
        $this->get('/service')->assertInertia(fn (Assert $p) => $p->where('library.0.services.0.is_archived', true)->where('library.0.services.0.used', 0));
        $this->get("/service/{$order->id}")->assertInertia(fn (Assert $p) => $p->where('library.0.services.0.is_archived', true));
        $this->put("/services/{$service->id}/archived", ['is_archived' => false])->assertSessionHasNoErrors();
        $this->assertFalse($service->refresh()->is_archived);
    }

    public function test_each_key_guards_its_routes_and_a_guest_goes_to_the_login(): void
    {
        $order = $this->workOrder();
        $service = $this->service();
        $work = WorkOrderWork::query()->create(['work_order_id' => $order->id, 'name' => 'Ա', 'price' => 1]);
        $line = WorkOrderPart::query()->create(['work_order_id' => $order->id, 'part_id' => $this->part()->id, 'quantity' => '1', 'price' => 1]);
        $this->actingAs($this->personWith(['service.view']));
        $this->get('/service')->assertOk();
        $this->get("/service/{$order->id}")->assertOk();
        $this->post('/service', [])->assertForbidden();
        $this->get('/service/new')->assertForbidden();
        $this->put("/service/{$order->id}/status", ['status' => 'in_work'])->assertForbidden();
        $this->put("/service/{$order->id}/cancel", ['reason' => 'x'])->assertForbidden();
        $this->post("/service/{$order->id}/works", [])->assertForbidden();
        $this->post("/service/{$order->id}/parts", [])->assertForbidden();
        $this->put("/service/{$order->id}/works/{$work->id}", [])->assertForbidden();
        $this->delete("/service/{$order->id}/works/{$work->id}")->assertForbidden();
        $this->put("/service/{$order->id}/parts/{$line->id}", [])->assertForbidden();
        $this->delete("/service/{$order->id}/parts/{$line->id}")->assertForbidden();
        $this->post('/services', [])->assertForbidden();
        $this->put("/services/{$service->id}", [])->assertForbidden();
        $this->put("/services/groups/{$service->group_id}", [])->assertForbidden();

        $this->actingAs($this->personWith(['service.manage']));
        $this->get('/service')->assertForbidden();
        $this->get('/service/new')->assertOk();
        $this->put("/service/{$order->id}/status", ['status' => 'in_work'])->assertSessionHasNoErrors();
        $this->post('/services/groups', [])->assertForbidden();
        $this->put("/services/{$service->id}/archived", ['is_archived' => true])->assertForbidden();

        $this->actingAs($this->personWith(['services.manage']));
        $this->put("/services/{$service->id}/archived", ['is_archived' => true])->assertSessionHasNoErrors();
        $this->post("/service/{$order->id}/works", [])->assertForbidden();

        auth()->logout();
        $this->get('/service')->assertRedirect('/login');
        $this->get("/service/{$order->id}")->assertRedirect('/login');
        $this->post('/service', [])->assertRedirect('/login');
        $this->get('/service/new')->assertRedirect('/login');
        $this->post('/services', [])->assertRedirect('/login');
        foreach ([['put', "/service/{$order->id}/status"], ['put', "/service/{$order->id}/cancel"], ['post', "/service/{$order->id}/works"],
            ['put', "/service/{$order->id}/works/{$work->id}"], ['delete', "/service/{$order->id}/works/{$work->id}"], ['post', "/service/{$order->id}/parts"],
            ['put', "/service/{$order->id}/parts/{$line->id}"], ['delete', "/service/{$order->id}/parts/{$line->id}"], ['post', '/services/groups'],
            ['put', "/services/groups/{$service->group_id}"], ['put', "/services/{$service->id}"], ['put', "/services/{$service->id}/archived"]] as [$verb, $url]) {
            $this->{$verb}($url, [])->assertRedirect('/login');
        }
    }

    public function test_two_parallel_creates_never_get_one_number(): void
    {
        // a second connection to the same database: its nextval runs while this one's transaction is still open
        config(['database.connections.second' => config('database.connections.pgsql')]);
        DB::beginTransaction();
        $here = WorkOrderService::nextNumber();
        $there = sprintf('T-%04d', (int) DB::connection('second')->selectOne("select nextval('work_orders_number_seq') as n")->n);
        DB::rollBack(); // rolled back — the number is still never given again
        $after = WorkOrderService::nextNumber();
        DB::connection('second')->disconnect();

        $this->assertCount(3, array_unique([$here, $there, $after]));
    }

    public function test_numbers_are_never_reused_and_an_unknown_order_is_not_found(): void
    {
        $car = $this->car($this->client());
        $first = $this->workOrder($car)->number;
        DB::table('work_orders')->delete();
        $this->assertSame(sprintf('T-%04d', (int) substr($first, 2) + 1), $this->workOrder($car)->number);
        $this->get('/service/999999')->assertNotFound();
    }
}
