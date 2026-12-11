<?php

namespace App\Orders;

use App\Models\Order;
use App\Models\OrderLine;
use App\Models\User;
use App\Warehouse\Quantity;
use App\Warehouse\Text;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * «Մնացած» — what the invoice did not bring (O9, O10; D-AS-6 (5)): the lines of the orders that are in an invoice
 * (`pickup`, `at_customs`, `received`) whose `is_filled` is false; remaining = ordered − confirmed. An order not yet in an
 * invoice has nothing «remaining» — it has not been answered. Only the general list makes a new order: one supplier's
 * picked lines become a draft of that supplier, and they turn filled (`carried_to_line_id`) and leave the list.
 */
final class RemainingService
{
    public function __construct(private OrderService $orders) {}

    /** @return Builder<OrderLine> the lines still remaining, of one order or one supplier when given */
    public function query(?int $orderId = null, ?int $supplierId = null): Builder
    {
        return OrderLine::query()->where('order_lines.is_filled', false)
            ->whereIn('order_lines.order_id', Order::query()->select('id')->whereIn('status', Order::INVOICED)
                ->when($supplierId, fn ($q) => $q->where('supplier_id', $supplierId)))
            ->when($orderId, fn ($q) => $q->where('order_lines.order_id', $orderId));
    }

    /**
     * The lines as the «Մնացած» window draws them: the part, ordered, in the invoice (green), remaining.
     *
     * @return list<array<string, mixed>>
     */
    public function list(?int $orderId = null, ?int $supplierId = null): array
    {
        return $this->query($orderId, $supplierId)
            ->with(['part:id,name_hy,name_en,oem_code,unit', 'order:id,number,supplier_id,status', 'order.supplier:id,name'])
            ->orderBy('order_id')->orderBy('id')->get()
            ->map(fn (OrderLine $l) => [
                'id' => $l->id,
                'order' => ['id' => $l->order->id, 'number' => $l->order->number, 'status' => $l->order->status],
                'supplier' => $l->order->supplier ? ['id' => $l->order->supplier->id, 'name' => $l->order->supplier->name] : null,
                'part' => ['id' => $l->part->id, 'name_hy' => $l->part->name_hy, 'name_en' => $l->part->name_en, 'oem_code' => $l->part->oem_code, 'unit' => $l->part->unit],
                'ordered' => Quantity::human(Quantity::toMilli($l->quantity)),
                'confirmed' => Quantity::human(Quantity::toMilli($l->confirmed_quantity)),
                'remaining' => Quantity::human(self::remainingMilli($l)),
            ])->all();
    }

    /** @return array<int, int> order id => its lines still remaining (O9's button; hidden at 0) @param list<int> $orderIds */
    public function counts(array $orderIds): array
    {
        return $this->query()->whereIn('order_lines.order_id', $orderIds)->groupBy('order_lines.order_id')
            ->selectRaw('order_lines.order_id, count(*) as n')->pluck('n', 'order_id')->map(fn ($n) => (int) $n)->all();
    }

    public static function remainingMilli(OrderLine $line): int
    {
        return max(0, Quantity::toMilli($line->quantity) - Quantity::toMilli($line->confirmed_quantity));
    }

    /**
     * O10 «Ստեղծել նոր պատվեր»: a draft of the supplier with the picked lines (a part picked from two orders is one line, the
     * quantities added); each picked line is filled with its `carried_to_line_id`. The lines locked: two people picking the
     * same line at once — the second is refused.
     *
     * @param  list<array{line_id: int, quantity: int}>  $picked  quantities in thousandths (the remaining proposed, editable)
     */
    public function newOrder(int $supplierId, array $picked, User $by): Order
    {
        if ($picked === []) {
            throw Refusal::on('lines', 'remaining_pick');
        }

        return DB::transaction(function () use ($supplierId, $picked, $by) {
            $ids = array_column($picked, 'line_id');
            $lines = OrderLine::query()->whereKey($ids)->orderBy('id')->lockForUpdate()->with('part:id,name_hy,oem_code,unit')->get()->keyBy('id');
            $still = $this->query(null, $supplierId)->whereKey($ids)->pluck('order_lines.id')->flip();
            $parts = [];
            foreach ($picked as $i => $p) {
                $line = $lines[$p['line_id']] ?? null;
                if ($line === null || ! isset($still[$line->id])) {
                    throw Refusal::on("lines.{$i}.line_id", 'remaining_gone');
                }
                if (Text::code((string) $line->part->oem_code) === '') {
                    throw Refusal::on("lines.{$i}.line_id", 'part_no_code', ['part' => $line->part->name_hy]);
                }
                if ($p['quantity'] <= 0) {
                    throw Refusal::on("lines.{$i}.quantity", 'quantity_positive');
                }
                Quantity::refuseFraction($p['quantity'], $line->part->unit, "lines.{$i}.quantity"); // D-AS-16
                $parts[$line->part_id] = ($parts[$line->part_id] ?? 0) + $p['quantity'];
            }

            $order = $this->orders->create([
                'supplier_id' => $supplierId,
                'lines' => array_map(fn ($partId, $milli) => ['part_id' => $partId, 'quantity' => $milli], array_keys($parts), array_values($parts)),
            ], $by);
            $new = $order->lines()->get()->keyBy('part_id');
            foreach ($picked as $p) {
                $line = $lines[$p['line_id']];
                $line->update(['is_filled' => true, 'carried_to_line_id' => $new[$line->part_id]->id]);
            }

            return $order;
        });
    }
}
