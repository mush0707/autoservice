<?php

namespace App\Orders;

use App\Models\Order;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderPart;
use App\Service\WorkOrderService;
use App\Warehouse\Quantity;
use Illuminate\Support\Facades\DB;

/**
 * S6 «Պատվիրել պակասը» (D-AS-25 (6), -36 Q2 (a)): a work order's missing parts — what the warehouse could not give — ordered:
 * the person picks which lines and how many (some left out, the quantities changed), then a new draft order (O2, no supplier
 * yet) or an existing order in `draft` / `waiting` (the quantity added to its line, or a new line). Each picked line keeps its
 * link (`order_line_id`). One transaction: the work order, the order, then the lines locked.
 */
final class MissingService
{
    public function __construct(private OrderService $orders) {}

    /**
     * @param  list<array{line_id: int, quantity: int}>  $picked  quantities in thousandths
     * @param  ?int  $orderId  the order to attach to; null makes a new draft
     */
    public function order(WorkOrder $workOrder, array $picked, ?int $orderId, User $by): Order
    {
        if ($picked === []) {
            throw Refusal::on('lines', 'missing_pick');
        }

        return DB::transaction(function () use ($workOrder, $picked, $orderId, $by) {
            $wo = WorkOrder::query()->whereKey($workOrder->id)->lockForUpdate()->firstOrFail();
            if (! $wo->isOpen()) {
                throw Refusal::on('lines', 'missing_closed', ['number' => $wo->number, 'status' => WorkOrderService::statusWord($wo->status)]);
            }
            // the order before the lines: its cancel locks the order, then frees the lines linked to it (B-EXIT-13)
            $target = null;
            if ($orderId !== null) {
                $target = Order::query()->find($orderId) ?? throw Refusal::on('order_id', 'attach_missing');
                $target = $this->orders->locked($target);
            }
            $ids = array_column($picked, 'line_id');
            $lines = WorkOrderPart::query()->whereKey($ids)->where('work_order_id', $wo->id)->orderBy('id')->lockForUpdate()
                ->with(['part:id,name_hy,oem_code,unit', 'orderLine.order:id,number,status'])->get()->keyBy('id');
            $parts = [];
            foreach ($picked as $i => $p) {
                $line = $lines[$p['line_id']] ?? throw Refusal::on("lines.{$i}.line_id", 'missing_not_this_order', ['number' => $wo->number]);
                $missing = $line->status === WorkOrderPart::ANSWERED ? Quantity::toMilli($line->quantity) - Quantity::toMilli($line->issued_quantity) : 0;
                if ($missing <= 0) {
                    throw Refusal::on("lines.{$i}.line_id", 'missing_none', ['part' => $line->part->name_hy]);
                }
                if ($line->orderLine !== null && $line->orderLine->order->status !== Order::CANCELLED) {
                    throw Refusal::on("lines.{$i}.line_id", 'missing_ordered', ['part' => $line->part->name_hy, 'number' => $line->orderLine->order->number]);
                }
                if ($p['quantity'] <= 0) {
                    throw Refusal::on("lines.{$i}.quantity", 'quantity_positive');
                }
                Quantity::refuseFraction($p['quantity'], $line->part->unit, "lines.{$i}.quantity"); // D-AS-16
                $parts[$line->part_id] = ($parts[$line->part_id] ?? 0) + $p['quantity'];
            }

            if ($target === null) {
                $order = $this->orders->create([
                    'supplier_id' => null,
                    'lines' => array_map(fn ($partId, $milli) => ['part_id' => $partId, 'quantity' => $milli], array_keys($parts), array_values($parts)),
                ], $by);
                $byPart = $order->lines()->get()->keyBy('part_id')->all();
            } else {
                $order = $target;
                $byPart = $this->orders->attach($order, $parts);
            }
            foreach ($picked as $p) {
                $line = $lines[$p['line_id']];
                $line->update(['order_line_id' => $byPart[$line->part_id]->id]);
            }

            return $order;
        });
    }
}
