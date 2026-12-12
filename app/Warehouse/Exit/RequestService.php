<?php

namespace App\Warehouse\Exit;

use App\Models\StockReservation;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderPart;
use App\Service\WorkOrderService;
use App\Warehouse\Quantity;
use App\Warehouse\Stock\StockService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * W2 — the warehouse answers a work order's request (D-AS-24 (4), -25 (6)): from one or more places, each at most its free
 * quantity, in full or in part, or «Չկա» (nothing). What it gives is reserved on its shelf (`stock_reservations`) and leaves at
 * the handover (S5); the rest is the line's missing. One transaction: the work order, then the line, then the stock rows
 * (by id) locked — the same order as the handover, so two answers on one place never take the same quantity (B-EXIT-4).
 */
final class RequestService
{
    public function __construct(private StockService $stock) {}

    /**
     * @param  list<array{stock_id: int, quantity: int}>  $picks  quantities in thousandths; empty is «Չկա» (B-EXIT-6)
     */
    public function answer(WorkOrderPart $line, array $picks, User $by): void
    {
        DB::transaction(function () use ($line, $picks, $by) {
            $order = WorkOrder::query()->whereKey($line->work_order_id)->lockForUpdate()->firstOrFail();
            if (! $order->isOpen()) {
                throw Refusal::on('picks', 'order_closed', ['number' => $order->number, 'status' => WorkOrderService::statusWord($order->status)]);
            }
            $locked = WorkOrderPart::query()->whereKey($line->id)->lockForUpdate()->with('part')->firstOrFail();
            if ($locked->status !== WorkOrderPart::REQUESTED) {
                throw Refusal::on('picks', 'answered', ['number' => $order->number]);
            }
            $unit = $locked->part->unit;
            $asked = Quantity::toMilli($locked->quantity);
            $sum = 0;
            foreach ($picks as $i => $pick) {
                if ($pick['quantity'] <= 0) {
                    throw Refusal::on("picks.{$i}.quantity", 'quantity_positive');
                }
                Quantity::refuseFraction($pick['quantity'], $unit, "picks.{$i}.quantity"); // D-AS-16
                $sum += $pick['quantity'];
            }
            if ($sum > $asked) {
                throw Refusal::on('picks', 'above_asked', ['asked' => Quantity::human($asked), 'unit' => __('app.units.'.$unit)]);
            }

            $rows = $this->stock->lockedFree(array_column($picks, 'stock_id'));
            foreach ($picks as $i => $pick) {
                $row = $rows[$pick['stock_id']] ?? null;
                if ($row === null || $row['stock']->part_id !== $locked->part_id) {
                    throw Refusal::on("picks.{$i}.stock_id", 'not_this_part', ['part' => $locked->part->name_hy]);
                }
                if ($pick['quantity'] > $row['free']) {
                    throw Refusal::on("picks.{$i}.quantity", 'above_free', [
                        'free' => Quantity::human(max(0, $row['free'])), 'unit' => __('app.units.'.$unit), 'place' => $row['stock']->placeLabel(),
                    ]);
                }
                $rows[$pick['stock_id']]['free'] -= $pick['quantity'];
                StockReservation::query()->create([
                    'work_order_part_id' => $locked->id, 'stock_id' => $pick['stock_id'], 'quantity' => Quantity::format($pick['quantity']),
                    'user_id' => $by->id, 'created_at' => now(),
                ]);
            }
            $locked->update(['status' => WorkOrderPart::ANSWERED, 'issued_quantity' => Quantity::format($sum)]);
            $line->setRawAttributes($locked->getAttributes(), true);
        });
    }

    /**
     * S7 / B-WORK-16: a cancelled work order's reservations released by themselves — inside the cancel's transaction, its row
     * locked; the parts are free on their shelves again. The lines keep what was issued, as the order's history.
     */
    public function release(WorkOrder $order): int
    {
        return StockReservation::query()
            ->whereIn('work_order_part_id', WorkOrderPart::query()->select('id')->where('work_order_id', $order->id))
            ->delete();
    }

    /** The open requests' count — the warehouse's nav badge (D-AS-37 Q4, B-EXIT-2). */
    public static function openCount(): int
    {
        return self::open()->count();
    }

    /**
     * The requests waiting for the warehouse: not answered, of an open work order (a request left at the handover is history,
     * not a request — B-EXIT-10).
     *
     * @return Builder<WorkOrderPart>
     */
    public static function open(): Builder
    {
        return WorkOrderPart::query()->where('work_order_parts.status', WorkOrderPart::REQUESTED)
            ->whereIn('work_order_parts.work_order_id', WorkOrder::query()->select('id')->whereIn('status', WorkOrder::OPEN));
    }
}
