<?php

namespace Tests\Orders;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\Part;
use App\Models\Supplier;
use App\Models\User;
use App\Orders\Invoice\InvoiceService;
use App\Orders\OrderService;
use Database\Seeders\OrdersDemoSeeder;
use Illuminate\Http\UploadedFile;

/**
 * The orders' records for the tests, made through the services so every step is the real one (no factories). A test uses it
 * beside the warehouse's builders (`Tests\Warehouse\Builds`, or `Http` which carries them).
 */
trait Builds
{
    protected function supplier(string $name = 'MOBITECH CO., LTD', bool $active = true): Supplier
    {
        return Supplier::query()->create(['name' => $name, 'country' => 'Չինաստան', 'is_active' => $active]);
    }

    protected function someone(): User
    {
        return User::query()->orderBy('id')->first() ?? User::factory()->create();
    }

    /** @param array<string, string> $lines part code => quantity; the parts made when missing */
    protected function order(array $lines, ?Supplier $supplier = null, string $status = Order::DRAFT, ?string $supplierNo = null): Order
    {
        $svc = app(OrderService::class);
        $by = $this->someone();
        $order = $svc->create([
            'supplier_id' => $supplier?->id,
            'lines' => collect($lines)->map(fn ($qty, $code) => ['part_id' => $this->partCoded($code)->id, 'quantity' => (int) round((float) $qty * 1000)])->values()->all(),
        ], $by, toWaiting: $status !== Order::DRAFT);
        if (in_array($status, [Order::ACTIVE], true)) {
            $svc->activate($order, $supplierNo ?? 'SUP-'.$order->id, null, $by);
        }

        return $order->refresh();
    }

    protected function partCoded(string $code, array $attributes = []): Part
    {
        $part = Part::query()->where('oem_code', $code)->first();

        return $part ?? $this->part(['oem_code' => $code, 'name_hy' => 'Մաս '.$code] + $attributes, [$code]);
    }

    /** @param list<array{0: string, 1: string, 2: int|float|string, 3: int|float|string, 4: int|float|string, 5: string}> $rows */
    protected function dplUpload(array $rows, string $name = 'DPL 261119MS09131ED-AIR.xlsx', string $currency = 'USD', ?array $header = null): UploadedFile
    {
        return OrdersDemoSeeder::upload(OrdersDemoSeeder::dpl($rows, $currency, $header), $name);
    }

    /** An invoice saved over the rows (each: code, qty, order's supplier number). */
    protected function invoice(array $rows, string $number = 'INV-1'): Invoice
    {
        return app(InvoiceService::class)->save(
            $this->dplUpload(array_map(fn ($r) => [$r[0], 'PART', $r[1], 10, 10 * (float) $r[1], $r[2]], $rows)), $number, $this->someone(),
        );
    }
}
