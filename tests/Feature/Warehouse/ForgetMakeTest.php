<?php

namespace Tests\Feature\Warehouse;

use App\Models\InvoiceLine;
use App\Models\Order;
use App\Models\Part;
use App\Models\Stock;
use App\Models\VehicleMake;
use App\Models\VehicleModel;
use App\Models\WorkOrderPart;
use App\Warehouse\Code\CodeService;
use App\Warehouse\Price\PriceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Clients\Builds as ClientBuilds;
use Tests\Orders\Builds as OrderBuilds;
use Tests\TestCase;
use Tests\Warehouse\Builds;

/** D-AS-28, B-PARTS-13: `as:forget-make` — the dry run writes nothing, the refusals delete nothing, the apply leaves no orphan. */
final class ForgetMakeTest extends TestCase
{
    use Builds, ClientBuilds, OrderBuilds, RefreshDatabase;

    /** The tables a forgotten make's rows live in, with their row counts. */
    private function counts(): array
    {
        return collect(['vehicle_makes', 'vehicle_models', 'parts', 'part_codes', 'part_code_changes', 'part_price_changes',
            'part_vehicle_model', 'stock', 'order_lines', 'invoice_lines', 'damaged_items'])
            ->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()])->all();
    }

    /**
     * «Gone» (the make to forget, two models) beside Changan: a brand part with codes, history, stock in a cell and with
     * no place; a part of no brand that fits only Gone's models; Changan's part; another brand's part that names Gone.
     *
     * @return array{gone: Part, fitsOnly: Part, changan: Part, named: Part}
     */
    private function world(): array
    {
        $sealish = $this->model('Gone', 'Seal');
        $hanish = $this->model('Gone', 'Han');
        $eado = $this->model('Changan', 'Eado');
        $by = $this->someone();

        $gone = $this->part(['name_hy' => 'Կոճղակ Gone', 'brand' => 'GONE', 'oem_code' => 'G-1'], ['G-1', 'G-1B']);
        $gone->models()->attach([$sealish->id, $hanish->id]);
        app(PriceService::class)->change($gone, 12000, $by);
        app(CodeService::class)->change($gone, 'G-2', $by);
        $cell = $this->aCell('A', '01', '01');
        $this->lay($gone, $cell, '3');
        Stock::query()->create(['part_id' => $gone->id, 'quantity' => '1']);

        $fitsOnly = $this->part(['name_hy' => 'Բամպեր', 'brand' => null, 'oem_code' => 'F-1'], ['F-1']);
        $fitsOnly->models()->attach($hanish->id);

        $changan = $this->part(['name_hy' => 'Կոճղակ Changan', 'brand' => 'Changan', 'oem_code' => 'C-1'], ['C-1']);
        $changan->models()->attach($eado->id);
        $this->lay($changan, $cell, '2');
        app(PriceService::class)->change($changan, 9000, $by);

        $named = $this->part(['name_hy' => 'Gone-ի համար ադապտեր', 'brand' => 'Deepal', 'oem_code' => 'D-1'], ['D-1']);

        return compact('gone', 'fitsOnly', 'changan', 'named');
    }

    public function test_the_dry_run_lists_everything_and_writes_nothing(): void
    {
        $this->world();
        $before = $this->counts();

        $this->artisan('as:forget-make', ['make' => 'gone'])
            ->expectsOutputToContain('Dry run — would forget «Gone»')
            ->expectsOutputToContain('Models: Han, Seal')
            ->expectsOutputToContain('Parts by brand: GONE 1, — 1')
            ->expectsOutputToContain('A-01-01')
            ->expectsOutputToContain('2 -> 1')
            ->expectsOutputToContain('Gone-ի համար ադապտեր')
            ->expectsOutputToContain('Dry run — nothing deleted.')
            ->assertSuccessful();

        $this->assertSame($before, $this->counts());
    }

    public function test_the_apply_deletes_the_make_its_models_parts_and_every_row_on_them_and_keeps_changan(): void
    {
        ['gone' => $gone, 'fitsOnly' => $fitsOnly, 'changan' => $changan, 'named' => $named] = $this->world();

        $this->artisan('as:forget-make', ['make' => 'GONE', '--apply' => true])
            ->expectsOutputToContain('Applied: «Gone» forgotten.')
            ->assertSuccessful();

        $this->assertNull(VehicleMake::query()->where('name', 'Gone')->first());
        $this->assertSame(['Eado'], VehicleModel::query()->pluck('name')->all());
        $this->assertSame([$changan->id, $named->id], Part::query()->orderBy('id')->pluck('id')->all());
        foreach ([$gone->id, $fitsOnly->id] as $id) {
            foreach (['part_codes', 'part_code_changes', 'part_price_changes', 'part_vehicle_model', 'stock'] as $table) {
                $this->assertSame(0, DB::table($table)->where('part_id', $id)->count(), "{$table} keeps part {$id}");
            }
        }
        // no row points at a deleted one, Changan's rows untouched
        $this->assertSame(0, DB::table('part_vehicle_model')->whereNotIn('vehicle_model_id', VehicleModel::query()->pluck('id'))->count());
        $this->assertSame(['2.000'], Stock::query()->pluck('quantity')->all());
        $this->assertSame(1, DB::table('part_price_changes')->where('part_id', $changan->id)->count());
        $this->assertSame(['C-1'], $changan->codes()->pluck('code')->all());
        $this->assertSame(1, $changan->models()->count());

        // a second run finds nothing more to forget
        $this->artisan('as:forget-make', ['make' => 'Gone', '--apply' => true])->assertSuccessful();
        $this->assertSame(2, Part::query()->count());
    }

    public function test_a_part_on_an_order_refuses_and_deletes_nothing(): void
    {
        $this->world();
        $this->order(['G-2' => '2']); // G-2: the part's main code now
        $before = $this->counts();

        $this->artisan('as:forget-make', ['make' => 'Gone', '--apply' => true])
            ->expectsOutputToContain('Refused — nothing deleted: Parts on orders / invoices (B-PARTS-12): P-')
            ->assertFailed();

        $this->assertSame($before, $this->counts());
    }

    public function test_a_clients_car_of_its_models_or_a_work_orders_request_for_its_part_refuses(): void
    {
        ['gone' => $gone] = $this->world();
        $car = $this->car($this->client(), ['model_id' => VehicleModel::query()->where('name', 'Seal')->value('id'), 'plate' => '35 OS 350']);
        $before = $this->counts();

        $this->artisan('as:forget-make', ['make' => 'Gone', '--apply' => true])
            ->expectsOutputToContain("Clients' cars of its models: #{$car->id} 35 OS 350.")
            ->assertFailed();
        $this->assertSame($before, $this->counts());

        $car->update(['model_id' => VehicleModel::query()->where('name', 'Eado')->value('id')]);
        $order = $this->workOrder($car);
        WorkOrderPart::query()->create(['work_order_id' => $order->id, 'part_id' => $gone->id, 'quantity' => '1', 'price' => 1]);
        $this->artisan('as:forget-make', ['make' => 'Gone', '--apply' => true])
            ->expectsOutputToContain("Parts on orders / invoices (B-PARTS-12): {$order->number}")
            ->assertFailed();
        $this->assertSame($before, $this->counts());
    }

    public function test_a_part_on_an_invoices_row_alone_refuses(): void
    {
        Storage::fake('local');
        ['gone' => $gone] = $this->world();
        $this->order(['OTHER-1' => '2'], $this->supplier(), Order::ACTIVE, 'SUP-9');
        $invoice = $this->invoice([['OTHER-1', '2', 'SUP-9']], 'INV-77');
        // a row kept ignored that names the part (on no order line of it)
        InvoiceLine::query()->create(['invoice_id' => $invoice->id, 'row_no' => 2, 'part_id' => $gone->id, 'is_ignored' => true,
            'code' => 'G-2', 'quantity' => '1', 'unit_price' => 10, 'amount' => 10]);
        $before = $this->counts();

        $this->artisan('as:forget-make', ['make' => 'Gone', '--apply' => true])
            ->expectsOutputToContain('invoice INV-77')
            ->assertFailed();

        $this->assertSame($before, $this->counts());
    }

    public function test_a_damaged_item_of_the_part_on_another_parts_invoice_row_refuses(): void
    {
        Storage::fake('local');
        ['gone' => $gone] = $this->world();
        $this->order(['OTHER-1' => '2'], $this->supplier(), Order::ACTIVE, 'SUP-9');
        $invoice = $this->invoice([['OTHER-1', '2', 'SUP-9']], 'INV-88');
        DB::table('damaged_items')->insert(['invoice_line_id' => $invoice->lines()->value('id'), 'part_id' => $gone->id,
            'quantity' => '1', 'user_id' => $this->someone()->id, 'created_at' => now()]);
        $before = $this->counts();

        $this->artisan('as:forget-make', ['make' => 'Gone', '--apply' => true])
            ->expectsOutputToContain('invoice INV-88')
            ->assertFailed();

        $this->assertSame($before, $this->counts());
    }

    public function test_an_invoice_row_on_the_parts_order_line_refuses_by_the_line(): void
    {
        Storage::fake('local');
        ['gone' => $gone] = $this->world();
        $order = $this->order(['G-2' => '2'], $this->supplier(), Order::ACTIVE, 'SUP-7');
        $invoice = $this->invoice([['G-2', '2', 'SUP-7']], 'INV-99');
        // the row keeps its order line; its own part column emptied, the line still names the part
        DB::table('invoice_lines')->where('invoice_id', $invoice->id)->update(['part_id' => null]);

        $this->artisan('as:forget-make', ['make' => 'Gone'])
            ->expectsOutputToContain("{$order->number}; invoice INV-99")
            ->assertFailed();
    }

    public function test_a_part_of_another_brand_fitting_only_the_makes_models_refuses(): void
    {
        $this->world();
        $stray = $this->part(['name_hy' => 'Սխալ կապ', 'brand' => 'Changan', 'oem_code' => 'S-1'], ['S-1']);
        $stray->models()->attach($this->model('Gone', 'Seal')->id);
        $before = $this->counts();

        $this->artisan('as:forget-make', ['make' => 'Gone', '--apply' => true])
            ->expectsOutputToContain("Parts of another brand fitting only this make: #{$stray->id} Սխալ կապ (Changan)")
            ->assertFailed();

        $this->assertSame($before, $this->counts());
    }

    public function test_a_part_that_names_the_make_in_its_brand_or_a_code_is_listed_and_kept(): void
    {
        $this->world();
        $variant = $this->part(['name_hy' => 'Զտիչ', 'brand' => 'Gone Auto', 'oem_code' => 'V-1'], ['V-1']);
        $coded = $this->part(['name_hy' => 'Լամպ', 'brand' => 'Nevo', 'oem_code' => 'N-1'], ['N-1', 'GONE-77']);

        $this->artisan('as:forget-make', ['make' => 'Gone', '--apply' => true])
            ->expectsOutputToContain('Զտիչ')
            ->expectsOutputToContain('Լամպ')
            ->assertSuccessful();

        $this->assertSame(2, Part::query()->whereKey([$variant->id, $coded->id])->count());
    }

    public function test_a_part_that_fits_another_makes_model_too_refuses(): void
    {
        ['gone' => $gone] = $this->world();
        $gone->models()->attach($this->model('Changan', 'Hunter')->id);
        $before = $this->counts();

        $this->artisan('as:forget-make', ['make' => 'Gone', '--apply' => true])
            ->expectsOutputToContain("Parts fitting another make's model too: #{$gone->id} Կոճղակ Gone (GONE)")
            ->assertFailed();

        $this->assertSame($before, $this->counts());
    }

    public function test_another_brands_part_that_fits_the_makes_model_and_another_refuses(): void
    {
        ['changan' => $changan] = $this->world();
        $changan->models()->attach($this->model('Gone', 'Seal')->id);

        $this->artisan('as:forget-make', ['make' => 'Gone'])
            ->expectsOutputToContain("#{$changan->id} Կոճղակ Changan (Changan)")
            ->assertFailed();
    }

    public function test_an_unknown_make_with_no_parts_forgets_nothing(): void
    {
        $this->world();
        $before = $this->counts();

        $this->artisan('as:forget-make', ['make' => 'Nothing', '--apply' => true])
            ->expectsOutputToContain('(no such make; its brand\'s parts only)')
            ->expectsOutputToContain('Parts by brand: none')
            ->assertSuccessful();

        $this->assertSame($before, $this->counts());
    }
}
