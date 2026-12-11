<?php

namespace Tests\Feature\Orders;

use App\Models\Invoice;
use App\Models\Order;
use App\Orders\Invoice\InvoiceService;
use App\Orders\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Orders\Builds;
use Tests\TestCase;
use Tests\Warehouse\Http;

/** O1, O2 / O3, O5, O8, O10 through their pages: each answers the props its screen draws (AS-009). */
final class OrdersPagesTest extends TestCase
{
    use Builds, Http, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->setUpHttp();
        $this->actingAs($this->admin());
    }

    public function test_the_list_newest_first_with_its_filters_search_counts_and_suppliers(): void
    {
        $s = $this->supplier();
        $other = $this->supplier('Old Co', active: false);
        $draft = $this->order(['A-1' => '1']);
        $invoiced = $this->order(['A-1' => '5', 'B-1' => '1'], $s, Order::ACTIVE, '261120MS09167ED');
        $this->invoice([['A-1', '3', '261120MS09167ED']], '261119MS09131ED');

        $this->get('/orders')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Orders/Index')
            ->where('filters', ['q' => '', 'status' => null, 'supplier' => null, 'scenario' => null])
            ->has('orders.data', 2)
            ->where('orders.data.0.id', $invoiced->id)
            ->where('orders.data.0.status', 'pickup')
            ->where('orders.data.0.supplier', ['id' => $s->id, 'name' => $s->name])
            ->where('orders.data.0.supplier_order_no', '261120MS09167ED')
            ->where('orders.data.0.invoice.number', '261119MS09131ED')
            ->where('orders.data.0.lines_count', 2)
            ->where('orders.data.0.remaining_count', 2)
            ->where('orders.data.0.scenario.name_hy', 'Պատվեր դեպի Չինաստան')
            ->where('orders.data.1.number', $draft->number)
            ->where('orders.data.1.remaining_count', 0)
            ->where('remainingCount', 2)
            ->has('suppliers', 2)
            ->missing('activeSuppliers') // the form is its page now: `/orders/new` sends the active ones (AS-009)
            ->where('statuses', Order::STATUSES)
            ->missing('remaining'));

        // a viewer who does not keep the suppliers gets their names only (no contacts)
        $this->actingAs($this->personWith(['orders.view']))->get('/orders')->assertInertia(fn (Assert $page) => $page
            ->where('suppliers.0', ['id' => $s->id, 'name' => $s->name, 'is_active' => true]));
        $this->actingAs($this->admin());

        foreach (['q=261119ms' => $invoiced->id, 'q=261120MS' => $invoiced->id, 'q='.strtolower($draft->number) => $draft->id, 'status=draft' => $draft->id, "supplier={$s->id}" => $invoiced->id] as $query => $id) {
            $this->get("/orders?{$query}")->assertInertia(fn (Assert $page) => $page->has('orders.data', 1)->where('orders.data.0.id', $id));
        }
        $this->get("/orders?supplier={$other->id}")->assertInertia(fn (Assert $page) => $page->has('orders.data', 0));
        $this->get('/orders?status=nonsense')->assertInertia(fn (Assert $page) => $page->where('filters.status', null)->has('orders.data', 2));
    }

    public function test_the_lists_filter_counts(): void
    {
        $s = $this->supplier();
        $this->order(['A-1' => '1'], $s);
        $this->order(['A-1' => '1'], $s, Order::ACTIVE, 'ORD-2');
        $this->order(['A-1' => '1']);

        $this->get('/orders')->assertInertia(fn (Assert $page) => $page
            ->where('counts.status', ['draft' => 2, 'active' => 1])
            ->where('counts.supplier', [$s->id => 2])
            ->where('counts.scenario', fn ($c) => collect($c)->sum() === 3));
        // each filter's counts follow the search and the other filters, never their own
        $this->get("/orders?supplier={$s->id}&status=active")->assertInertia(fn (Assert $page) => $page
            ->where('counts.status', ['draft' => 1, 'active' => 1])
            ->where('counts.supplier', [$s->id => 1]));
    }

    public function test_the_general_remaining_filtered_by_supplier(): void
    {
        $s = $this->supplier();
        $this->order(['A-1' => '5'], $s, Order::ACTIVE, 'ORD-1');
        $this->invoice([['A-1', '3', 'ORD-1']]);

        $this->get("/orders/remaining?supplier={$s->id}")->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Orders/Index')
            ->where('remaining.supplier', $s->id)
            ->has('remaining.lines', 1)
            ->where('remaining.lines.0.remaining', '2')
            ->where('remaining.lines.0.confirmed', '3'));
        $this->get('/orders/remaining?supplier=999999')->assertInertia(fn (Assert $page) => $page->has('remaining.lines', 0));
    }

    public function test_an_orders_page_with_its_history_lines_price_files_and_remaining(): void
    {
        $s = $this->supplier();
        $order = $this->order(['A-1' => '5'], $s, Order::ACTIVE, 'ORD-1');
        app(OrderService::class)->addFile($order, UploadedFile::fake()->create('PO.xlsx', 3), 'po_contract', $this->someone());
        $invoice = $this->invoice([['A-1', '3', 'ORD-1']]);

        $this->get("/orders/{$order->id}")->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Orders/Show')
            ->where('order.number', $order->number)
            ->where('order.invoice', ['id' => $invoice->id, 'number' => 'INV-1', 'status' => 'pickup'])
            ->where('order.history.0.to', 'draft')
            ->where('order.history.3.to', 'pickup')
            ->has('order.history', 4)
            ->where('order.lines.0.quantity', '5')
            ->where('order.lines.0.confirmed', '3')
            ->where('order.lines.0.remaining', '2')
            ->where('order.lines.0.price', ['unit_price' => 1000, 'amount' => 3000, 'currency' => 'USD'])
            ->where('order.files.0.original_name', 'PO.xlsx')
            ->where('order.files.0.kind', 'po_contract')
            ->has('remaining', 1)
            ->missing('suppliers'));

        $draft = $this->order(['A-1' => '1']);
        $this->get("/orders/{$draft->id}")->assertInertia(fn (Assert $page) => $page->where('order.supplier', null)->where('remaining', []));
        $this->get('/orders/999999')->assertNotFound();
    }

    public function test_an_invoices_page_its_rows_the_ignored_and_the_damaged(): void
    {
        $s = $this->supplier();
        $order = $this->order(['A-1' => '5'], $s, Order::ACTIVE, 'ORD-1');
        $invoice = app(InvoiceService::class)->save($this->dplUpload([
            ['A-1', 'PART A', 5, 54, 270, 'ORD-1'], ['ZZ-1', 'PART Z', 1, 1, 1, 'ORD-1'], ['A-1', 'PART A', 1, 1, 1, 'NOT-OURS'],
        ]), 'INV-9', $this->someone());
        app(InvoiceService::class)->customs($invoice, $this->someone());
        $row = $invoice->lines()->where('is_ignored', false)->value('id');
        app(InvoiceService::class)->receive($invoice, [$row => 2000], $this->someone());

        $this->get("/orders/invoices/{$invoice->id}")->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Orders/Invoice')
            ->where('invoice.number', 'INV-9')
            ->where('invoice.status', 'received')
            ->where('invoice.currency', 'USD')
            ->where('invoice.orders', [['id' => $order->id, 'number' => $order->number, 'supplier_order_no' => 'ORD-1', 'status' => 'received']])
            ->has('invoice.lines', 3)
            ->where('invoice.lines.0.unit_price', 5400)
            ->where('invoice.lines.0.damaged', '2')
            ->where('invoice.lines.1.is_ignored', true)
            ->where('invoice.lines.1.reason', "Այս կոդը {$order->number}-ի մեկ տողի չի համապատասխանում · անտեսվում է")
            ->where('invoice.lines.2.reason', 'Դրա պատվերը մեր ակտիվ պատվերներից չէ · անտեսվում է')
            ->where('invoice.totals', ['rows' => 1, 'ignored' => 2, 'quantity' => '5', 'amount' => 27000])
            // the steps line's who / when (AS-009): one entry per step, the first order's
            ->has('invoice.history', 3)
            ->where('invoice.history.0.to', 'pickup')
            ->where('invoice.history.2.to', 'received')
            ->where('invoice.size', fn ($size) => is_int($size) && $size > 0));

        // the order's page shows what was set aside as damaged under its line
        $this->get("/orders/{$order->id}")->assertInertia(fn (Assert $page) => $page->where('order.lines.0.damaged', '2'));
    }

    public function test_the_order_form_is_a_page_new_and_edit_only_while_editable(): void
    {
        $s = $this->supplier();
        $this->get('/orders/new')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Orders/Form')
            ->where('order', null)
            ->has('suppliers', 1)
            ->has('scenarios'));

        $this->partCoded('A-1', ['unit' => 'լ']);
        $draft = $this->order(['A-1' => '2.5'], $s);
        $this->get("/orders/{$draft->id}/edit")->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Orders/Form')
            ->where('order.id', $draft->id)
            ->where('order.status', 'draft')
            ->where('order.supplier.id', $s->id)
            ->where('order.lines.0.quantity', '2.5')
            ->where('order.lines.0.part.oem_code', 'A-1')
            ->has('order.lines.0.part.models')
            ->has('scenarios', 1));

        // from «active» the order is read-only (D-AS-4): its form sends back to its page
        $active = $this->order(['A-1' => '1'], $s, Order::ACTIVE, 'ORD-7');
        $this->get("/orders/{$active->id}/edit")->assertRedirect("/orders/{$active->id}");
        $this->get('/orders/999999/edit')->assertNotFound();
    }

    public function test_the_files_download_by_their_name(): void
    {
        $order = $this->order(['A-1' => '1'], $this->supplier(), Order::ACTIVE, 'ORD-1');
        $file = app(OrderService::class)->addFile($order, UploadedFile::fake()->create('PO CONTRACT.pdf', 2), 'po_contract', $this->someone());
        $invoice = $this->invoice([['A-1', '1', 'ORD-1']]);
        $elsewhere = $this->order(['A-1' => '1']);

        $this->get("/orders/{$order->id}/files/{$file->id}")->assertOk()->assertDownload('PO CONTRACT.pdf');
        $this->get("/orders/{$elsewhere->id}/files/{$file->id}")->assertNotFound(); // a file is its order's
        $this->get("/orders/invoices/{$invoice->id}/file")->assertOk()->assertDownload('DPL 261119MS09131ED-AIR.xlsx');
        $this->assertSame(1, Invoice::query()->count());
    }
}
