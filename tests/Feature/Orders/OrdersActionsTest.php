<?php

namespace Tests\Feature\Orders;

use App\Models\DamagedItem;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderFile;
use App\Models\Stock;
use App\Models\Supplier;
use App\Orders\Invoice\InvoiceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Orders\Builds;
use Tests\TestCase;
use Tests\Warehouse\Http;

/** O2–O11 through their routes: each action's answer (back or to its page, with `flash`) and each refusal on its field. */
final class OrdersActionsTest extends TestCase
{
    use Builds, Http, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->setUpHttp();
        $this->actingAs($this->admin());
    }

    public function test_a_new_order_opens_its_page_and_its_form_is_checked_on_each_field(): void
    {
        $s = $this->supplier();
        $a = $this->partCoded('A-1', ['unit' => 'լ']);

        $this->post('/orders', ['lines' => [['part_id' => $a->id, 'quantity' => '2.5']]])->assertSessionHasNoErrors()
            ->assertRedirect('/orders/'.Order::query()->sole()->id)->assertSessionHas('flash.type', 'success');
        $this->post('/orders', ['supplier_id' => $s->id, 'lines' => [['part_id' => $a->id, 'quantity' => '1']], 'to_waiting' => true])->assertSessionHasNoErrors();
        $this->assertSame([Order::DRAFT, Order::WAITING], Order::query()->orderBy('id')->pluck('status')->all());

        $this->post('/orders', ['lines' => []])->assertSessionHasErrors(['lines' => 'Ավելացրեք առնվազն մեկ պահեստամաս։']);
        $this->post('/orders', [])->assertSessionHasErrors(['lines' => 'Լրացրեք՝ «Տողեր»։']);
        $this->post('/orders', ['lines' => [['part_id' => $a->id, 'quantity' => '0']]])->assertSessionHasErrors(['lines.0.quantity' => '«Քանակ»՝ պետք է լինի 0-ից մեծ։']);
        $this->post('/orders', ['lines' => [['part_id' => $a->id, 'quantity' => '1.0001']]])->assertSessionHasErrors('lines.0.quantity');
        $this->post('/orders', ['lines' => [['part_id' => $a->id, 'quantity' => '1'], ['part_id' => $a->id, 'quantity' => '2']]])->assertSessionHasErrors(['lines.0.part_id', 'lines.1.part_id']);
        $this->post('/orders', ['lines' => [['part_id' => 999999, 'quantity' => '1']]])->assertSessionHasErrors('lines.0.part_id');
        $this->post('/orders', ['lines' => [['part_id' => $a->id, 'quantity' => '1']], 'to_waiting' => true])->assertSessionHasErrors(['supplier_id']);
        $this->post('/orders', ['supplier_id' => 999999, 'lines' => [['part_id' => $a->id, 'quantity' => '1']]])->assertSessionHasErrors('supplier_id');
        $this->assertSame(2, Order::query()->count());
    }

    public function test_edit_waiting_active_and_cancel_through_their_routes(): void
    {
        $s = $this->supplier();
        $a = $this->partCoded('A-1');
        $order = $this->order(['A-1' => '1']);

        $this->put("/orders/{$order->id}", ['supplier_id' => $s->id, 'lines' => [['part_id' => $a->id, 'quantity' => '4']]])->assertSessionHasNoErrors();
        $this->assertSame(['4.000'], $order->lines()->pluck('quantity')->all());
        $this->put("/orders/{$order->id}/waiting")->assertSessionHasNoErrors();
        $this->put("/orders/{$order->id}/waiting")->assertSessionHasErrors(['status' => 'Պատվերը «Սպասման մեջ» է․ չի կարող անցնել «Սպասման մեջ»։']);

        $this->put("/orders/{$order->id}/active", ['supplier_order_no' => ''])->assertSessionHasErrors(['supplier_order_no' => 'Լրացրեք՝ «Մատակարարի պատվերի համար»։']);
        $this->put("/orders/{$order->id}/active", ['supplier_order_no' => 'N-1', 'file' => UploadedFile::fake()->create('virus.exe', 1)])->assertSessionHasErrors('file');
        $this->put("/orders/{$order->id}/active", ['supplier_order_no' => '261210MS09688ED', 'file' => UploadedFile::fake()->create('PO.xlsx', 1)])->assertSessionHasNoErrors();
        $this->assertSame([Order::ACTIVE, '261210MS09688ED'], [$order->refresh()->status, $order->supplier_order_no]);
        $this->assertSame(1, OrderFile::query()->count());

        $twin = $this->order(['A-1' => '1'], $s, Order::WAITING);
        $this->put("/orders/{$twin->id}/active", ['supplier_order_no' => '261210ms09688ed'])
            ->assertSessionHasErrors(['supplier_order_no' => "Այս համարով պատվեր այս մատակարարի մոտ արդեն կա՝ {$order->number}։"]);

        $this->put("/orders/{$order->id}", ['supplier_id' => $s->id, 'lines' => [['part_id' => $a->id, 'quantity' => '9']]])->assertSessionHasErrors('status');
        $this->put("/orders/{$order->id}/cancel", ['reason' => ''])->assertSessionHasErrors(['reason' => 'Լրացրեք՝ «Պատճառ»։']);
        $this->put("/orders/{$order->id}/cancel", ['reason' => 'Supplier closed'])->assertSessionHasNoErrors();
        $this->assertSame(Order::CANCELLED, $order->refresh()->status);
    }

    public function test_no_cancel_once_the_order_is_in_an_invoice(): void
    {
        $order = $this->order(['A-1' => '1'], $this->supplier(), Order::ACTIVE, 'ORD-1');
        $this->invoice([['A-1', '1', 'ORD-1']]);

        $this->put("/orders/{$order->id}/cancel", ['reason' => 'Too late'])
            ->assertSessionHasErrors(['status' => 'Պատվերը «Pickup» է․ այլևս չի չեղարկվում (միայն մինչև ինվոյսը)։']);
    }

    public function test_the_files_of_an_order(): void
    {
        $order = $this->order(['A-1' => '1'], $this->supplier(), Order::ACTIVE, 'ORD-1');

        $this->post("/orders/{$order->id}/files", ['kind' => 'po_contract', 'file' => UploadedFile::fake()->create('PO.pdf', 2)])->assertSessionHasNoErrors();
        $file = OrderFile::query()->sole();
        $this->post("/orders/{$order->id}/files", ['kind' => 'secret', 'file' => UploadedFile::fake()->create('PO.pdf', 2)])->assertSessionHasErrors(['kind' => '«Ֆայլի տեսակ»՝ ընտրեք ցանկից։']);
        $this->post("/orders/{$order->id}/files", ['kind' => 'other'])->assertSessionHasErrors(['file' => 'Լրացրեք՝ «Ֆայլ»։']);
        $this->post("/orders/{$order->id}/files", ['kind' => 'other', 'file' => UploadedFile::fake()->create('big.pdf', 30000)])->assertSessionHasErrors('file');

        $this->delete("/orders/{$order->id}/files/{$file->id}")->assertSessionHasNoErrors();
        $this->assertSame(0, OrderFile::query()->count());
        Storage::disk('local')->assertMissing($file->path);
    }

    public function test_the_invoice_preview_answers_the_page_back_and_the_save_opens_the_invoice(): void
    {
        $s = $this->supplier();
        $order = $this->order(['A-1' => '5'], $s, Order::ACTIVE, 'ORD-1');
        $rows = [['A-1', 'PART A', 5, 54, 270, 'ORD-1']];

        $this->from('/orders')->post('/orders/invoices/preview', ['file' => $this->dplUpload($rows)])->assertRedirect('/orders')
            ->assertSessionHasNoErrors()
            ->assertSessionHas('flash.type', 'preview')
            ->assertSessionHas('flash.preview.number', '261119MS09131ED')
            ->assertSessionHas('flash.preview.orders.0.id', $order->id);
        $this->assertSame(0, Invoice::query()->count());

        $this->post('/orders/invoices/preview', [])->assertSessionHasErrors(['file' => 'Լրացրեք՝ «Ֆայլ»։']);
        $this->post('/orders/invoices/preview', ['file' => UploadedFile::fake()->create('list.csv', 1)])->assertSessionHasErrors(['file' => '«Ֆայլ»՝ ֆայլը պետք է լինի հետևյալներից՝ xls, xlsx։']);
        $this->post('/orders/invoices/preview', ['file' => UploadedFile::fake()->create('fake.xlsx', 1)])->assertSessionHasErrors(['file' => 'Սա Excel ֆայլ չէ (.xls կամ .xlsx)։ Ընտրեք առաքման ցանկը։']);
        $po = \Database\Seeders\OrdersDemoSeeder::upload(base_path('program/analysis/orders/data/po-contract-sample.xlsx'), 'PO CONTRACT.xlsx');
        $this->post('/orders/invoices/preview', ['file' => $po])->assertSessionHasErrors('file');

        $this->post('/orders/invoices', ['file' => $this->dplUpload($rows)])->assertSessionHasErrors(['number' => 'Լրացրեք՝ «Ինվոյսի համար»։']);
        $this->post('/orders/invoices', ['file' => $this->dplUpload($rows), 'number' => '261119MS09131ED'])->assertSessionHasNoErrors()
            ->assertRedirect('/orders/invoices/'.Invoice::query()->sole()->id);
        $this->assertSame(Order::PICKUP, $order->refresh()->status);
    }

    public function test_customs_and_received_through_their_routes(): void
    {
        $this->order(['A-1' => '5'], $this->supplier(), Order::ACTIVE, 'ORD-1');
        $invoice = $this->invoice([['A-1', '5', 'ORD-1']]);
        $row = $invoice->lines()->value('id');

        $this->put("/orders/invoices/{$invoice->id}/received", [])->assertSessionHasErrors(['status' => 'Ինվոյսը «Pickup» է․ չի կարող անցնել «Ստացված»։']);
        $this->put("/orders/invoices/{$invoice->id}/customs")->assertSessionHasNoErrors();

        $this->put("/orders/invoices/{$invoice->id}/received", ['damaged' => [$row => '-1']])->assertSessionHasErrors("damaged.{$row}");
        $this->put("/orders/invoices/{$invoice->id}/received", ['damaged' => [$row => '0.0001']])->assertSessionHasErrors("damaged.{$row}");
        $this->put("/orders/invoices/{$invoice->id}/received", ['damaged' => [$row => '6']])->assertSessionHasErrors(["damaged.{$row}" => 'Վթարված քանակը՝ 0-ից մինչև 5։']);
        $this->assertSame(0, Stock::query()->count());

        $this->put("/orders/invoices/{$invoice->id}/received", ['damaged' => [$row => '3']])->assertSessionHasNoErrors()
            ->assertSessionHas('flash.message', 'Ստացված է․ պահեստ մտավ 2 (դեռ առանց տեղի), վթարված՝ 3։');
        $this->assertSame('2.000', Stock::query()->sole()->quantity);
        $this->assertSame('3.000', DamagedItem::query()->sole()->quantity);
        $this->put("/orders/invoices/{$invoice->id}/received", [])->assertSessionHasErrors('status'); // once
    }

    public function test_a_new_order_from_the_general_remaining(): void
    {
        $s = $this->supplier();
        $order = $this->order(['A-1' => '5'], $s, Order::ACTIVE, 'ORD-1');
        $this->invoice([['A-1', '3', 'ORD-1']]);
        $line = $order->lines()->value('id');

        $this->post('/orders/remaining/new', ['supplier_id' => $s->id])->assertSessionHasErrors(['lines']);
        $this->post('/orders/remaining/new', ['supplier_id' => $s->id, 'lines' => [['line_id' => $line, 'quantity' => '0']]])->assertSessionHasErrors('lines.0.quantity');
        $this->post('/orders/remaining/new', ['supplier_id' => $s->id, 'lines' => [['line_id' => $line, 'quantity' => '2']]])->assertSessionHasNoErrors();
        $new = Order::query()->orderByDesc('id')->first();
        $this->assertSame([Order::DRAFT, '2.000'], [$new->status, $new->lines()->value('quantity')]);
        $this->post('/orders/remaining/new', ['supplier_id' => $s->id, 'lines' => [['line_id' => $line, 'quantity' => '2']]])
            ->assertSessionHasErrors(['lines.0.line_id' => 'Այս տողն այլևս մնացած չէ (տարվել է այլ պատվերի մեջ)։ Բացեք ցանկը կրկին։']);
    }

    public function test_the_suppliers_window(): void
    {
        $this->post('/suppliers', ['name' => 'MOBITECH CO., LTD', 'country' => 'Չինաստան', 'email' => 'sales@mobitech.cn'])->assertSessionHasNoErrors()->assertSessionHas('flash.type', 'success');
        $s = Supplier::query()->sole();

        $this->post('/suppliers', ['name' => ''])->assertSessionHasErrors(['name' => 'Լրացրեք՝ «Անուն»։']);
        $this->post('/suppliers', ['name' => ' mobitech co.,ltd '])->assertSessionHasErrors(['name' => '«MOBITECH CO., LTD» մատակարարն արդեն կա։ Բացեք այն կամ գրեք այլ անուն։']);
        $this->post('/suppliers', ['name' => 'Other', 'email' => 'not-an-email'])->assertSessionHasErrors(['email' => '«Էլ. հասցե»՝ գրեք էլ. հասցե, օրինակ՝ name@mail.am։']);

        $this->put("/suppliers/{$s->id}", ['name' => 'MOBITECH CO., LTD', 'phone' => '023-67592968'])->assertSessionHasNoErrors();
        $this->assertSame(['023-67592968', null], [$s->refresh()->phone, $s->email]);
        $this->put("/suppliers/{$s->id}/active", ['is_active' => false])->assertSessionHasNoErrors();
        $this->assertFalse($s->refresh()->is_active);
        $this->put("/suppliers/{$s->id}/active", [])->assertSessionHasErrors('is_active');
    }

    public function test_every_orders_text_is_in_both_languages_with_the_same_placeholders(): void
    {
        $flat = fn (string $locale) => \Illuminate\Support\Arr::dot(trans('app.orders', [], $locale));
        $hy = $flat('hy');
        $en = $flat('en');

        $this->assertSame(array_keys($hy), array_keys($en));
        foreach ($hy as $key => $text) {
            preg_match_all('/:[a-z_]+/', $text, $a);
            preg_match_all('/:[a-z_]+/', $en[$key], $b);
            $this->assertEqualsCanonicalizing($a[0], $b[0], $key);
            $this->assertDoesNotMatchRegularExpression('/[\x{0531}-\x{058F}]/u', $en[$key], "an Armenian letter in en: {$key}");
        }
        $this->assertSame('The order is «Active»: it cannot go to «Waiting».',
            trans('app.orders.step_refused', ['status' => trans('app.orders.status.active', [], 'en'), 'to' => trans('app.orders.status.waiting', [], 'en')], 'en'));
    }
}
