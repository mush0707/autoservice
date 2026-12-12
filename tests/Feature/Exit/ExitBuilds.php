<?php

namespace Tests\Feature\Exit;

use App\Models\DamagedItem;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Part;
use App\Models\Stock;
use App\Models\Supplier;
use App\Models\WorkOrder;
use App\Models\WorkOrderPart;
use App\Service\WorkOrderService;
use App\Warehouse\Quantity;

/** «Ելք»'s records for its tests: a work order's request, an answer, an order's damaged item. */
trait ExitBuilds
{
    protected function request(WorkOrder $order, Part $part, string $quantity, ?int $price = null): WorkOrderPart
    {
        return app(WorkOrderService::class)->addPart($order, ['part_id' => $part->id, 'quantity' => Quantity::toMilli($quantity)] + ($price === null ? [] : ['price' => $price]));
    }

    /** @param array<int, string> $picks stock id => quantity */
    protected function answer(WorkOrderPart $line, array $picks): void
    {
        $this->put("/warehouse/exit/requests/{$line->id}", ['picks' => array_map(fn ($id, $q) => ['stock_id' => $id, 'quantity' => $q], array_keys($picks), array_values($picks))])
            ->assertSessionHasNoErrors();
    }

    protected function qty(Stock $stock): ?string
    {
        $q = Stock::query()->whereKey($stock->id)->value('quantity');

        return $q === null ? null : Quantity::human(Quantity::toMilli((string) $q));
    }

    protected function damaged(Part $part, string $quantity): DamagedItem
    {
        $supplier = Supplier::query()->firstOrCreate(['name' => 'Չինաստան ՍՊԸ'], ['is_active' => true]);
        $invoice = Invoice::query()->create([
            'number' => 'INV'.uniqid(), 'supplier_id' => $supplier->id, 'currency' => 'USD', 'file_path' => 'x', 'original_name' => 'x.xls',
            'status' => 'received', 'uploaded_by' => $this->by()->id,
        ]);
        $line = InvoiceLine::query()->create([
            'invoice_id' => $invoice->id, 'row_no' => 1, 'part_id' => $part->id, 'is_ignored' => true, 'code' => (string) $part->oem_code,
            'quantity' => $quantity, 'unit_price' => 100, 'amount' => 100,
        ]);

        return DamagedItem::query()->create(['invoice_line_id' => $line->id, 'part_id' => $part->id, 'quantity' => $quantity, 'user_id' => $this->by()->id, 'created_at' => now()]);
    }
}
