<?php

namespace Tests\Feature;

use App\Models\DamagedItem;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Part;
use App\Models\Stock;
use App\Orders\Invoice\InvoiceService;
use App\Warehouse\Quantity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Orders\Builds;
use Tests\TestCase;
use Tests\Warehouse\Http;

/**
 * D-AS-16 (AS-010, B-STOCK-25): a quantity of a part in «հատ» or «հավաքածու» is a whole number everywhere it is typed — the
 * entry, the change, the move, the minimum, an order's line, the general «Remaining»'s new quantity, the damaged — refused
 * on its field in the person's words; «լ», «կգ», «մ» keep three decimals. An invoice's row with a fraction for such a part is
 * ignored with that reason (B-INVOICE-11). The data check reads only.
 */
final class WholeUnitsTest extends TestCase
{
    use Builds, Http, RefreshDatabase;

    private const WHOLE = 'Քանակը պետք է ամբողջ թիվ լինի (հատ)';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->setUpHttp();
        $this->actingAs($this->admin());
    }

    public function test_the_rule_by_unit(): void
    {
        $this->assertSame(['հատ', 'հավաքածու'], Part::WHOLE_UNITS);
        foreach (['հատ', 'հավաքածու'] as $unit) {
            $this->assertTrue(Quantity::fits(3000, $unit));
            $this->assertFalse(Quantity::fits(1500, $unit));
            $this->assertFalse(Quantity::fits(1, $unit));
        }
        foreach (['լ', 'կգ', 'մ'] as $unit) {
            $this->assertTrue(Quantity::fits(1500, $unit));
            $this->assertTrue(Quantity::fits(1, $unit));
        }
    }

    public function test_the_entry_refuses_a_fraction_in_whole_units_and_takes_it_in_litres(): void
    {
        $cell = $this->aCell();
        $piece = $this->part(['sale_price' => 1000]);
        $set = $this->part(['sale_price' => 1000, 'unit' => 'հավաքածու']);
        $litre = $this->part(['sale_price' => 1000, 'unit' => 'լ']);

        $this->post('/warehouse/stock', ['part_id' => $piece->id, 'cell_id' => $cell->id, 'quantity' => '1.5'])->assertSessionHasErrors(['quantity' => self::WHOLE]);
        $this->post('/warehouse/stock', ['part_id' => $set->id, 'cell_id' => $cell->id, 'quantity' => '2.25'])->assertSessionHasErrors(['quantity' => 'Քանակը պետք է ամբողջ թիվ լինի (հավաքածու)']);
        $this->post('/warehouse/stock', ['part_id' => $piece->id, 'cell_id' => $cell->id, 'quantity' => '0.001'])->assertSessionHasErrors(['quantity' => self::WHOLE]);
        $this->assertSame(0, Stock::query()->count());

        $this->post('/warehouse/stock', ['part_id' => $piece->id, 'cell_id' => $cell->id, 'quantity' => '2.000'])->assertSessionHasNoErrors(); // whole, as written with its zeros
        $this->post('/warehouse/stock', ['part_id' => $litre->id, 'cell_id' => $cell->id, 'quantity' => '1.5'])->assertSessionHasNoErrors();
        $this->assertSame(['2.000', '1.500'], Stock::query()->orderBy('id')->pluck('quantity')->all());
    }

    public function test_a_new_part_in_the_entry_is_in_pieces_and_its_fraction_leaves_nothing_behind(): void
    {
        $before = Part::query()->count();
        $this->post('/warehouse/stock', [
            'new_part' => ['name_hy' => 'Նոր մաս', 'kind_id' => $this->kind()->id, 'oem_code' => 'NEW-1'],
            'description' => 'Բակ', 'quantity' => '1.5', 'sale_price' => 100,
        ])->assertSessionHasErrors(['quantity' => self::WHOLE]);

        $this->assertSame($before, Part::query()->count());
        $this->assertSame(0, Stock::query()->count());
    }

    public function test_the_change_and_the_move_refuse_a_fraction_in_whole_units(): void
    {
        $row = $this->lay($this->part(), $this->aCell(), '4');

        $this->put("/warehouse/stock/{$row->id}", ['quantity' => '2.5'])->assertSessionHasErrors(['quantity' => self::WHOLE]);
        $this->post("/warehouse/stock/{$row->id}/move", ['description' => 'Բակ', 'quantity' => '0.5'])->assertSessionHasErrors(['quantity' => self::WHOLE]);
        $this->assertSame(['4.000'], Stock::query()->pluck('quantity')->all());

        $this->put("/warehouse/stock/{$row->id}", ['quantity' => '3'])->assertSessionHasNoErrors();
        $this->post("/warehouse/stock/{$row->id}/move", ['description' => 'Բակ', 'quantity' => '1'])->assertSessionHasNoErrors();
        $this->assertSame(['2.000', '1.000'], Stock::query()->orderBy('id')->pluck('quantity')->all());
    }

    public function test_the_minimum_is_whole_in_whole_units_and_a_part_becomes_one_only_without_a_fraction(): void
    {
        $form = fn (array $over = []) => $over + [
            'kind_id' => $this->kind()->id, 'name_hy' => 'Յուղ', 'oem_code' => 'OIL-1', 'unit' => 'հատ', 'min_stock' => '1.5',
        ];
        $this->post('/warehouse/parts', $form())->assertSessionHasErrors(['min_stock' => self::WHOLE]);
        $this->assertSame(0, Part::query()->count());
        $this->post('/warehouse/parts', $form(['unit' => 'լ']))->assertSessionHasNoErrors();
        $oil = Part::query()->sole();
        $this->assertSame('1.500', $oil->min_stock);

        // the minimum itself would be a fraction in pieces
        $this->put("/warehouse/parts/{$oil->id}", $form(['unit' => 'հատ']))->assertSessionHasErrors(['min_stock' => self::WHOLE]);

        // a fraction in an order's line keeps the unit (B-PARTFORM-8)
        $this->order(['OIL-1' => '0.5']);
        $this->put("/warehouse/parts/{$oil->id}", $form(['unit' => 'հատ', 'min_stock' => '2']))
            ->assertSessionHasErrors(['unit' => 'Միավորը չի դառնում «հատ»․ այս պահեստամասի քանակներից մեկը կոտորակային է (պահեստում, պատվերում, տեխսպասարկումում կամ ինվոյսում)։']);
        $this->assertSame('լ', $oil->fresh()->unit);

        // whole quantities only: it may become pieces
        $other = $this->part(['unit' => 'կգ', 'oem_code' => 'KG-1']);
        $this->lay($other, $this->aCell(), '3');
        $this->put("/warehouse/parts/{$other->id}", $form(['unit' => 'հատ', 'min_stock' => '2', 'oem_code' => 'KG-1']))->assertSessionHasNoErrors();
        $this->assertSame('հատ', $other->fresh()->unit);
    }

    public function test_an_order_line_and_the_remaining_new_quantity_refuse_a_fraction_in_whole_units(): void
    {
        $s = $this->supplier();
        $piece = $this->partCoded('A-1');
        $litre = $this->partCoded('L-1', ['unit' => 'լ']);

        $this->post('/orders', ['lines' => [['part_id' => $litre->id, 'quantity' => '1'], ['part_id' => $piece->id, 'quantity' => '2.5']]])
            ->assertSessionHasErrors(['lines.1.quantity' => self::WHOLE]);
        $this->assertSame(0, Order::query()->count());
        $this->post('/orders', ['lines' => [['part_id' => $litre->id, 'quantity' => '2.5'], ['part_id' => $piece->id, 'quantity' => '2']]])->assertSessionHasNoErrors();
        $draft = Order::query()->sole();
        $this->put("/orders/{$draft->id}", ['lines' => [['part_id' => $piece->id, 'quantity' => '1.5']]])->assertSessionHasErrors(['lines.0.quantity' => self::WHOLE]);
        $this->assertSame(['2.500', '2.000'], $draft->lines()->orderBy('id')->pluck('quantity')->all());

        $order = $this->order(['A-1' => '5'], $s, Order::ACTIVE, 'ORD-1');
        $this->invoice([['A-1', '3', 'ORD-1']]);
        $line = $order->lines()->value('id');
        $this->post('/orders/remaining/new', ['supplier_id' => $s->id, 'lines' => [['line_id' => $line, 'quantity' => '1.5']]])
            ->assertSessionHasErrors(['lines.0.quantity' => self::WHOLE]);
        $this->assertSame(2, Order::query()->count());
        $this->post('/orders/remaining/new', ['supplier_id' => $s->id, 'lines' => [['line_id' => $line, 'quantity' => '2']]])->assertSessionHasNoErrors();
    }

    public function test_an_invoice_row_with_a_fraction_in_whole_units_is_ignored_with_that_reason(): void
    {
        $s = $this->supplier();
        $this->partCoded('L-1', ['unit' => 'լ']);
        $order = $this->order(['A-1' => '5', 'L-1' => '2'], $s, Order::ACTIVE, 'ORD-1');
        $rows = [['A-1', 'PART A', 2.5, 10, 25, 'ORD-1'], ['L-1', 'OIL', 1.5, 10, 15, 'ORD-1']];

        $this->post('/orders/invoices/preview', ['file' => $this->dplUpload($rows)])->assertSessionHasNoErrors()
            ->assertSessionHas('flash.preview.orders.0.rows.0.is_ignored', true)
            ->assertSessionHas('flash.preview.orders.0.rows.0.reason', 'Քանակը պետք է ամբողջ թիվ լինի (հատ) · անտեսվում է')
            ->assertSessionHas('flash.preview.orders.0.rows.1.is_ignored', false)
            ->assertSessionHas('flash.preview.totals.rows', 1)
            ->assertSessionHas('flash.preview.totals.ignored', 1)
            ->assertSessionHas('flash.preview.totals.quantity', '1.5');

        $this->post('/orders/invoices', ['file' => $this->dplUpload($rows), 'number' => 'INV-1'])->assertSessionHasNoErrors();
        $invoice = Invoice::query()->sole();
        $this->assertSame([true, false], $invoice->lines()->orderBy('row_no')->pluck('is_ignored')->all());
        // the ignored row filled nothing: its line stays remaining with its whole quantity
        $a = $order->lines()->where('part_id', $this->partCoded('A-1')->id)->first();
        $this->assertSame(['0.000', false], [$a->confirmed_quantity, $a->is_filled]);

        $this->get("/orders/invoices/{$invoice->id}")->assertInertia(fn (Assert $page) => $page
            ->where('invoice.lines.0.is_ignored', true)
            ->where('invoice.lines.0.reason', 'Քանակը պետք է ամբողջ թիվ լինի (հատ) · անտեսվում է')
            ->where('invoice.lines.1.reason', null));
    }

    public function test_an_ignored_fraction_row_counts_nowhere_and_a_code_not_in_the_order_keeps_its_own_reason(): void
    {
        $s = $this->supplier();
        $this->partCoded('L-1', ['unit' => 'լ']);
        $this->partCoded('X-9'); // in pieces, not a line of ORD-1
        $order = $this->order(['A-1' => '5', 'L-1' => '2'], $s, Order::ACTIVE, 'ORD-1');
        $this->post('/orders/invoices', ['file' => $this->dplUpload([
            ['A-1', 'PART A', 2.5, 10, 25, 'ORD-1'], ['X-9', 'PART X', 2.5, 10, 25, 'ORD-1'], ['L-1', 'OIL', 1.5, 10, 15, 'ORD-1'],
        ]), 'number' => 'INV-1'])->assertSessionHasNoErrors();
        $invoice = Invoice::query()->sole();

        // review #2: the row of a code not in the order says so, not «a whole number»
        $this->get("/orders/invoices/{$invoice->id}")->assertInertia(fn (Assert $page) => $page
            ->where('invoice.lines.0.reason', 'Քանակը պետք է ամբողջ թիվ լինի (հատ) · անտեսվում է')
            ->where('invoice.lines.1.reason', "Այս կոդը {$order->number}-ի մեկ տողի չի համապատասխանում · անտեսվում է"));

        // review #1: the ignored rows' fractions are kept, never counted — the data check passes, X-9 may stay in pieces
        // and a կգ part named only by such a row may become pieces
        $this->artisan('as:check-whole')->assertSuccessful();
        $kg = $this->partCoded('K-1', ['unit' => 'կգ']);
        DB::table('invoice_lines')->where('code', 'X-9')->update(['part_id' => $kg->id]);
        $this->put("/warehouse/parts/{$kg->id}", ['kind_id' => $kg->kind_id, 'name_hy' => $kg->name_hy, 'unit' => 'հատ', 'min_stock' => '1'])->assertSessionHasNoErrors();
        $this->assertSame('հատ', $kg->fresh()->unit);
    }

    public function test_a_file_whose_every_matched_row_is_a_fraction_says_so(): void
    {
        $this->order(['A-1' => '5'], $this->supplier(), Order::ACTIVE, 'ORD-1');
        $this->post('/orders/invoices/preview', ['file' => $this->dplUpload([['A-1', 'PART A', 2.5, 10, 25, 'ORD-1']])])
            ->assertSessionHasErrors(['file' => 'Ֆայլի տողերը մեր պատվերներինն են, բայց քանակները կոտորակային են «հատ» կամ «հավաքածու» պահեստամասերի համար (տող 2)։ Ուղղեք քանակները ֆայլում։']);
    }

    public function test_the_damaged_at_received_refuses_a_fraction_in_whole_units(): void
    {
        $this->partCoded('L-1', ['unit' => 'լ']);
        $this->order(['A-1' => '5', 'L-1' => '2'], $this->supplier(), Order::ACTIVE, 'ORD-1');
        $invoice = $this->invoice([['A-1', '5', 'ORD-1'], ['L-1', '2', 'ORD-1']]);
        app(InvoiceService::class)->customs($invoice, $this->someone());
        [$piece, $litre] = $invoice->lines()->orderBy('row_no')->pluck('id')->all();

        $this->put("/orders/invoices/{$invoice->id}/received", ['damaged' => [$piece => '1.5']])->assertSessionHasErrors(["damaged.{$piece}" => self::WHOLE]);
        $this->assertSame([0, 0], [Stock::query()->count(), DamagedItem::query()->count()]);

        $this->put("/orders/invoices/{$invoice->id}/received", ['damaged' => [$piece => '1', $litre => '0.5']])->assertSessionHasNoErrors();
        $this->assertSame(['1.000', '0.500'], DamagedItem::query()->orderBy('id')->pluck('quantity')->all());
    }

    public function test_the_refusal_in_english(): void
    {
        $this->actingAs($this->admin()->forceFill(['locale' => 'en']));
        app()->setLocale('en');
        $this->assertSame('The quantity must be a whole number (pcs)', Quantity::fractionRefusal('հատ', 'quantity')->errors()['quantity'][0]);
        $this->assertSame('The quantity must be a whole number (sets)', Quantity::fractionRefusal('հավաքածու', 'quantity')->errors()['quantity'][0]);
    }

    public function test_the_data_check_reads_only_and_fails_on_a_fraction(): void
    {
        $piece = $this->part();
        $this->lay($piece, $this->aCell(), '2');
        $this->lay($this->part(['unit' => 'լ']), $this->aCell('A', '01', '02'), '1.5');

        $this->artisan('as:check-whole')->expectsOutputToContain('No fraction')->assertSuccessful();

        // a fraction slipped in under the rules (by hand in the database): found, nothing changed
        DB::table('stock')->where('part_id', $piece->id)->update(['quantity' => '2.500']);
        $this->artisan('as:check-whole')->assertFailed();
        $this->assertSame('2.500', Stock::query()->where('part_id', $piece->id)->value('quantity'));
    }

    public function test_a_part_named_by_an_order_tells_its_page_why_it_is_not_deleted(): void
    {
        $free = $this->partCoded('F-1');
        $order = $this->order(['A-1' => '1']);
        $named = $this->partCoded('A-1');

        $this->get("/warehouse/parts/{$free->id}")->assertInertia(fn (Assert $page) => $page->where('deleteRefused', null));
        $this->get("/warehouse/parts/{$named->id}")->assertInertia(fn (Assert $page) => $page
            ->where('deleteRefused', "Պահեստամասը չի ջնջվում․ այն կա պատվերում, տեխսպասարկումում, վաճառքում, ինվոյսում կամ դուրսգրումում՝ {$order->number}։ Արխիվացրեք այն։"));
        $this->delete("/warehouse/parts/{$named->id}")->assertSessionHasErrors('part');
        $this->delete("/warehouse/parts/{$free->id}")->assertSessionHasNoErrors();
    }
}
