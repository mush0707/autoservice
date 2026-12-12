<?php

namespace App\Warehouse\Exit;

use App\Models\DamagedItem;
use App\Models\User;
use App\Models\WriteOff;
use App\Warehouse\Quantity;
use App\Warehouse\Stock\StockService;
use Illuminate\Support\Facades\DB;

/**
 * W5 — a write-off (D-AS-24 (4), -25 (8)): from a place, at most its free quantity, the stock down at once; or an order's
 * damaged item (D-AS-6 (2)) by reference, at most what of it is not written off yet — it never lay in stock, so no stock moves.
 * The reason from the fixed list, a note required for «Այլ». Never edited.
 */
final class WriteOffService
{
    public function __construct(private StockService $stock) {}

    /**
     * @param  array{stock_id?: ?int, damaged_item_id?: ?int, quantity: int, reason: string, note?: ?string}  $data  the quantity in thousandths
     */
    public function writeOff(array $data, User $by): WriteOff
    {
        $reason = $data['reason'];
        if (! in_array($reason, WriteOff::REASONS, true)) {
            throw Refusal::on('reason', 'reason_unknown');
        }
        $note = trim((string) ($data['note'] ?? ''));
        if ($reason === WriteOff::OTHER && $note === '') {
            throw Refusal::on('note', 'note_required');
        }
        $milli = $data['quantity'];
        if ($milli <= 0) {
            throw Refusal::on('quantity', 'quantity_positive');
        }

        return DB::transaction(function () use ($data, $reason, $note, $milli, $by) {
            $row = ['quantity' => Quantity::format($milli), 'reason' => $reason, 'note' => $note === '' ? null : $note, 'user_id' => $by->id, 'created_at' => now()];
            if (! empty($data['damaged_item_id'])) {
                $item = DamagedItem::query()->whereKey($data['damaged_item_id'])->lockForUpdate()->with('part')->firstOrFail();
                Quantity::refuseFraction($milli, $item->part->unit, 'quantity'); // D-AS-16
                $left = self::damagedLeft([$item->id])[$item->id];
                if ($milli > $left) {
                    throw Refusal::on('quantity', 'above_damaged', ['left' => Quantity::human($left), 'unit' => __('app.units.'.$item->part->unit)]);
                }

                return WriteOff::query()->create([...$row, 'part_id' => $item->part_id, 'stock_id' => null, 'damaged_item_id' => $item->id]);
            }
            $id = (int) ($data['stock_id'] ?? 0);
            $stock = ($this->stock->lockedFree([$id])[$id] ?? null)['stock'] ?? throw Refusal::on('stock_id', 'place_gone');
            Quantity::refuseFraction($milli, $stock->part->unit, 'quantity'); // D-AS-16
            $this->stock->takeOut($stock, $milli, 'quantity'); // only the free quantity (B-STOCK-27); a place at 0 is removed

            return WriteOff::query()->create([...$row, 'part_id' => $stock->part_id, 'stock_id' => $stock->exists ? $stock->id : null]);
        });
    }

    /**
     * What of each damaged item is not written off yet, in thousandths (W5 offers those above 0).
     *
     * @param  list<int>  $ids
     * @return array<int, int>
     */
    public static function damagedLeft(array $ids): array
    {
        $done = WriteOff::query()->whereIn('damaged_item_id', $ids)->groupBy('damaged_item_id')
            ->get(['damaged_item_id', DB::raw('sum(quantity) as done')])
            ->mapWithKeys(fn ($r) => [(int) $r->damaged_item_id => Quantity::toMilli((string) $r->getAttribute('done'))]);

        return DamagedItem::query()->whereKey($ids)->get(['id', 'quantity'])
            ->mapWithKeys(fn (DamagedItem $d) => [$d->id => Quantity::toMilli($d->quantity) - ($done[$d->id] ?? 0)])->all();
    }
}
