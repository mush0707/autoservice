<?php

namespace Tests\Unit\Orders;

use App\Models\DamagedItem;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\OrderStatusChange;
use App\Models\Stock;
use App\Orders\Invoice\InvoiceService;
use App\Warehouse\Code\CodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\Orders\Builds;
use Tests\Warehouse\Builds as WarehouseBuilds;
use Tests\TestCase;

/** O7, O8: the preview, the save (matching, the confirmed quantities), «at customs», «received» into the warehouse with no place. */
final class InvoiceServiceTest extends TestCase
{
    use Builds, RefreshDatabase, WarehouseBuilds;

    private InvoiceService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->svc = app(InvoiceService::class);
    }

    /** @return array<string, string> */
    private function refused(callable $act): array
    {
        try {
            $act();
        } catch (ValidationException $e) {
            return array_map(fn ($m) => $m[0], $e->errors());
        }
        $this->fail('It was not refused.');
    }

    public function test_the_owners_dpl_sample_previews_three_rows_of_one_order(): void
    {
        $s = $this->supplier();
        $order = $this->order(['C385F280703-0305' => '150', 'C385F280703-0307' => '25', 'C236F280705-0200' => '25', 'EXTRA-1' => '4'], $s, Order::ACTIVE, '261120MS09167ED');

        $preview = $this->svc->preview($this->upload());

        $this->assertSame('261120MS09167ED', $preview['number']);
        $this->assertSame(['id' => $s->id, 'name' => $s->name], $preview['supplier']);
        $this->assertSame('USD', $preview['currency']);
        $this->assertCount(1, $preview['orders']);
        $this->assertSame([$order->number, true, 1060150], [$preview['orders'][0]['number'], $preview['orders'][0]['moves'], $preview['orders'][0]['amount']]);
        $this->assertCount(3, $preview['orders'][0]['rows']);
        $this->assertSame([['150', '140'], ['25', '25'], ['25', '25'], ['4', '0']], array_map(fn ($l) => [$l['ordered'], $l['in_file']], $preview['orders'][0]['lines']));
        $this->assertSame(['rows' => 3, 'ignored' => 0, 'quantity' => '190', 'amount' => 1060150, 'currency' => 'USD'], $preview['totals']);
        $this->assertSame([], $preview['ignored']);
        $this->assertSame(0, Invoice::query()->count()); // a preview writes nothing
        $this->assertSame(Order::ACTIVE, $order->refresh()->status);
    }

    public function test_the_save_moves_the_order_to_pickup_and_confirms_its_lines(): void
    {
        $s = $this->supplier();
        $order = $this->order(['C385F280703-0305' => '150', 'C385F280703-0307' => '25', 'C236F280705-0200' => '20'], $s, Order::ACTIVE, '261120MS09167ED');

        $invoice = $this->svc->save($this->upload(), ' 261120MS09167ED ', $this->someone());

        $this->assertSame(['261120MS09167ED', 'USD', Invoice::PICKUP, 'DPL 261120MS09167ED-AIR.xls'], [$invoice->number, $invoice->currency, $invoice->status, $invoice->original_name]);
        Storage::disk('local')->assertExists($invoice->file_path);
        $this->assertStringStartsWith('invoices/', $invoice->file_path);
        $this->assertSame(Order::PICKUP, $order->refresh()->status);
        $this->assertSame('pickup', OrderStatusChange::query()->where('order_id', $order->id)->orderByDesc('id')->value('to_status'));
        // ordered 150 / 25 / 20, in the file 140 / 25 / 25: the first is short, the others are filled
        $this->assertSame([['140.000', false], ['25.000', true], ['25.000', true]],
            OrderLine::query()->where('order_id', $order->id)->orderBy('id')->get()->map(fn ($l) => [$l->confirmed_quantity, $l->is_filled])->all());
        $this->assertSame([5400, 756000], [InvoiceLine::query()->orderBy('row_no')->first()->unit_price, InvoiceLine::query()->orderBy('row_no')->first()->amount]);
        $this->assertSame($invoice->id, $order->invoice()?->id);
    }

    public function test_a_row_is_matched_by_an_old_code_and_the_rows_that_do_not_fit_are_kept_ignored(): void
    {
        $s = $this->supplier();
        $order = $this->order(['NEW-1' => '2', 'B-2' => '1'], $s, Order::ACTIVE, 'ORD-1');
        app(CodeService::class)->change($this->partCoded('NEW-1'), 'NEW-2', $this->someone()); // the part's main code changed: the file still carries NEW-1
        $other = $this->order(['B-2' => '1'], $s, Order::WAITING);
        $other->update(['supplier_order_no' => null]);

        $preview = $this->svc->preview($this->dplUpload([
            ['NEW-1', 'A', 2, 1, 2, 'ORD-1'],
            ['ZZZ-9', 'B', 1, 1, 1, 'ORD-1'],      // not a line of ORD-1
            ['B-2', 'C', 1, 1, 1, 'NOT-OURS'],     // no order of ours
        ]));

        $rows = $preview['orders'][0]['rows'];
        $this->assertSame([false, true], [$rows[0]['is_ignored'], $rows[0]['old_code']]);
        $this->assertSame([true, "Այս կոդը {$order->number}-ում չկա · անտեսվում է"], [$rows[1]['is_ignored'], $rows[1]['reason']]);
        $this->assertSame('«NOT-OURS» պատվերը մերը չէ · անտեսվում է', $preview['ignored'][0]['reason']);
        $this->assertNull($preview['ignored'][0]['other']); // not ours: no order to name (the preview's «մերը չէ» — AS-009)
        $this->assertSame(['rows' => 1, 'ignored' => 2], array_intersect_key($preview['totals'], ['rows' => 0, 'ignored' => 0]));

        $invoice = $this->svc->save($this->dplUpload([['NEW-1', 'A', 2, 1, 2, 'ORD-1'], ['ZZZ-9', 'B', 1, 1, 1, 'ORD-1'], ['B-2', 'C', 1, 1, 1, 'NOT-OURS']]), 'X1', $this->someone());
        $this->assertSame([[false, $order->id], [true, $order->id], [true, null]], InvoiceLine::query()->where('invoice_id', $invoice->id)->orderBy('row_no')->get()->map(fn ($l) => [$l->is_ignored, $l->order_id])->all());
        // NEW-1 (an old code) confirmed its line; B-2's row named another order, so its line here stays unconfirmed
        $this->assertSame([['2.000', true], ['0.000', false]], OrderLine::query()->where('order_id', $order->id)->orderBy('id')->get()->map(fn ($l) => [$l->confirmed_quantity, $l->is_filled])->all());
    }

    public function test_an_order_that_is_ours_but_not_active_is_ignored_with_its_status(): void
    {
        $s = $this->supplier();
        $this->order(['A-1' => '1'], $s, Order::ACTIVE, 'ORD-1');
        $done = $this->order(['A-1' => '1'], $s, Order::ACTIVE, 'ORD-2');
        $this->invoice([['A-1', '1', 'ORD-2']], 'FIRST');

        $preview = $this->svc->preview($this->dplUpload([['A-1', 'A', 1, 1, 1, 'ORD-1'], ['A-1', 'A', 1, 1, 1, 'ORD-2']]));

        $this->assertSame("{$done->number}-ը «Pickup» է, ինվոյսի չի սպասում · անտեսվում է", $preview['ignored'][0]['reason']);
        $this->assertSame(['id' => $done->id, 'number' => $done->number, 'status' => 'pickup'], $preview['ignored'][0]['other']);
    }

    public function test_the_refusals_leave_nothing_saved(): void
    {
        $s = $this->supplier();
        $this->order(['A-1' => '1'], $s, Order::ACTIVE, 'ORD-1');
        $this->order(['A-1' => '1'], $this->supplier('Chongqing'), Order::ACTIVE, 'ORD-2');

        $this->assertSame(['file' => 'Ֆայլի պատվերների համարներից (X-1, X-2) ոչ մեկը մեր ակտիվ պատվերը չէ։ Նախ ակտիվացրեք պատվերը դրա համարով։'],
            $this->refused(fn () => $this->svc->save($this->dplUpload([['A-1', 'A', 1, 1, 1, 'X-1'], ['A-1', 'A', 1, 1, 1, 'X-2']]), 'N', $this->someone())));
        $this->assertSame(['file' => 'Ֆայլում երկու մատակարարի պատվերներ կան (Chongqing, MOBITECH CO., LTD)․ մեկ ֆայլը մեկ մատակարարի առաքում է։'],
            $this->refused(fn () => $this->svc->save($this->dplUpload([['A-1', 'A', 1, 1, 1, 'ORD-1'], ['A-1', 'A', 1, 1, 1, 'ORD-2']]), 'N', $this->someone())));
        $this->assertSame(['number' => 'Գրեք ինվոյսի համարը։'], $this->refused(fn () => $this->svc->save($this->dplUpload([['A-1', 'A', 1, 1, 1, 'ORD-1']]), ' ', $this->someone())));

        $this->invoice([['A-1', '1', 'ORD-1']], 'INV-7');
        $third = $this->order(['A-1' => '1'], $s, Order::ACTIVE, 'ORD-3');
        $this->assertSame(['number' => 'MOBITECH CO., LTD-ի «inv-7» ինվոյսն արդեն մուտքագրված է։'], // the number per supplier, any case
            $this->refused(fn () => $this->svc->save($this->dplUpload([['A-1', 'A', 1, 1, 1, 'ORD-3']]), 'inv-7', $this->someone())));
        $this->assertSame(Order::ACTIVE, $third->refresh()->status);
        $this->assertSame(1, Invoice::query()->count());
        $this->assertCount(1, Storage::disk('local')->allFiles('invoices'));
    }

    public function test_customs_then_received_puts_the_good_quantity_with_no_place_and_the_damaged_apart(): void
    {
        $s = $this->supplier();
        $order = $this->order(['A-1' => '5', 'B-1' => '2'], $s, Order::ACTIVE, 'ORD-1');
        $invoice = $this->invoice([['A-1', '5', 'ORD-1'], ['B-1', '2', 'ORD-1']]);
        $rows = InvoiceLine::query()->where('invoice_id', $invoice->id)->orderBy('row_no')->pluck('id')->all();

        $this->assertArrayHasKey('status', $this->refused(fn () => $this->svc->receive($invoice, [], $this->someone()))); // not at customs yet
        $this->svc->customs($invoice, $this->someone());
        $this->assertSame([Invoice::AT_CUSTOMS, Order::AT_CUSTOMS], [$invoice->refresh()->status, $order->refresh()->status]);
        $this->assertArrayHasKey('status', $this->refused(fn () => $this->svc->customs($invoice, $this->someone())));

        $done = $this->svc->receive($invoice, [$rows[0] => 3000], $this->someone());

        $this->assertSame(['stocked' => 4000, 'damaged' => 3000], $done);
        $this->assertSame([Invoice::RECEIVED, Order::RECEIVED], [$invoice->refresh()->status, $order->refresh()->status]);
        $this->assertSame([['A-1', '2.000'], ['B-1', '2.000']], Stock::query()->whereNull('cell_id')->whereNull('place_description_id')->with('part')->orderBy('id')->get()
            ->map(fn ($s) => [$s->part->oem_code, $s->quantity])->all());
        $this->assertSame([[$rows[0], '3.000']], DamagedItem::query()->get()->map(fn ($d) => [$d->invoice_line_id, $d->quantity])->all());
        // the order's lines are untouched by the damaged (D-AS-6 (2))
        $this->assertSame(['5.000', '2.000'], OrderLine::query()->where('order_id', $order->id)->orderBy('id')->pluck('confirmed_quantity')->all());
    }

    public function test_a_refused_receive_leaves_no_stock_and_no_damaged_row(): void
    {
        $s = $this->supplier();
        $this->order(['A-1' => '5', 'B-1' => '2'], $s, Order::ACTIVE, 'ORD-1');
        $invoice = $this->invoice([['A-1', '5', 'ORD-1'], ['B-1', '2', 'ORD-1']]);
        $this->svc->customs($invoice, $this->someone());
        $rows = InvoiceLine::query()->where('invoice_id', $invoice->id)->orderBy('row_no')->pluck('id')->all();

        // the first row goes in, the second is refused: the whole receive is undone
        $this->assertSame(["damaged.{$rows[1]}" => 'Վթարված քանակը՝ 0-ից մինչև 2։'],
            $this->refused(fn () => $this->svc->receive($invoice, [$rows[0] => 1000, $rows[1] => 2500], $this->someone())));
        $this->assertSame(0, Stock::query()->count());
        $this->assertSame(0, DamagedItem::query()->count());
        $this->assertSame(Invoice::AT_CUSTOMS, $invoice->refresh()->status);

        $this->assertArrayHasKey('damaged.999999', $this->refused(fn () => $this->svc->receive($invoice, [999999 => 1000], $this->someone())));
    }

    public function test_a_second_receive_adds_to_the_same_no_place_row(): void
    {
        $s = $this->supplier();
        $this->order(['A-1' => '5'], $s, Order::ACTIVE, 'ORD-1');
        $this->order(['A-1' => '2'], $s, Order::ACTIVE, 'ORD-2');
        foreach ([['ORD-1', '5', 'I-1'], ['ORD-2', '2', 'I-2']] as [$no, $qty, $num]) {
            $invoice = $this->invoice([['A-1', $qty, $no]], $num);
            $this->svc->customs($invoice, $this->someone());
            $this->svc->receive($invoice, [], $this->someone());
        }

        $this->assertSame('7.000', Stock::query()->sole()->quantity);
    }

    private function upload(): \Illuminate\Http\UploadedFile
    {
        $copy = (string) tempnam(sys_get_temp_dir(), 'dpl');
        copy(base_path('program/analysis/orders/data/dpl-sample.xls'), $copy);
        register_shutdown_function(fn () => @unlink($copy));

        return \Database\Seeders\OrdersDemoSeeder::upload($copy, 'DPL 261120MS09167ED-AIR.xls');
    }
}
