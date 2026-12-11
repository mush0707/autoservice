<?php

namespace App\Warehouse\Stock;

use App\Models\Part;
use App\Models\Stock;
use App\Warehouse\Places\DescriptionLibrary;
use App\Warehouse\Quantity;
use App\Warehouse\Refusal;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * The quantities in places (scenarios D1–D3, D-PX-968: no documents, the numbers live only in `stock`). Every change runs
 * in one transaction with the touched rows locked; a quantity never goes below zero; a place set to 0 is removed. What an
 * invoice brought in lies with no place (`Place::none()`, O8 / O12) until a move (D3) from it places it.
 */
final class StockService
{
    public function __construct(private DescriptionLibrary $descriptions) {}

    /** Puts `$milli` thousandths of the part in the place (D1, or no place — O8); the same place again adds to it. */
    public function put(Part $part, Place $place, int $milli): Stock
    {
        if ($milli <= 0) {
            throw Refusal::on('quantity', 'v.gt', ['attribute' => __('app.warehouse.fields.quantity')]);
        }
        Quantity::refuseFraction($milli, $part->unit, 'quantity'); // D-AS-16
        $this->refuseUnusable($place);

        return DB::transaction(function () use ($part, $place, $milli) {
            $stock = $this->lockedAt($part->id, $place);
            if ($stock === null) {
                try {
                    // In a savepoint: when another person's first put of this part here wins the race, the row is theirs.
                    $stock = DB::transaction(fn () => Stock::query()->create(['part_id' => $part->id, ...$place->columns(), 'quantity' => Quantity::format($milli)]));
                } catch (UniqueConstraintViolationException) {
                    $stock = $this->lockedAt($part->id, $place);
                    $stock->update(['quantity' => Quantity::format(Quantity::toMilli($stock->quantity) + $milli)]);
                }
            } else {
                $stock->update(['quantity' => Quantity::format(Quantity::toMilli($stock->quantity) + $milli)]);
            }
            if ($place->description !== null) {
                $this->descriptions->markUsed($place->description);
            }

            return $stock;
        });
    }

    /** Sets the quantity in a place to `$milli` (D2); 0 removes the part from that place and returns null. */
    public function set(Stock $stock, int $milli): ?Stock
    {
        Quantity::refuseFraction($milli, $stock->part->unit, 'quantity'); // D-AS-16

        return DB::transaction(function () use ($stock, $milli) {
            $locked = Stock::query()->whereKey($stock->id)->lockForUpdate()->firstOrFail();
            if ($milli === 0) {
                $locked->delete();

                return null;
            }
            $locked->update(['quantity' => Quantity::format($milli)]);

            return $locked;
        });
    }

    /**
     * Moves `$milli` from the stock row's place to `$to` (D3): less here, more there, in one step; never more than lies here.
     * The row may be the part's «no place» one (O12 «Տեղադրել»).
     *
     * @return Stock the row at the destination
     */
    public function move(Stock $from, Place $to, int $milli): Stock
    {
        if ($milli <= 0) {
            throw Refusal::on('quantity', 'v.gt', ['attribute' => __('app.warehouse.fields.quantity')]);
        }
        Quantity::refuseFraction($milli, $from->part->unit, 'quantity'); // D-AS-16
        if ($to->isNone()) {
            throw Refusal::on('cell_id', 'place_required'); // a move places a part; it never takes it back to «no place»
        }
        if ($to->columns() === ['cell_id' => $from->cell_id, 'place_description_id' => $from->place_description_id]) {
            throw Refusal::on($to->cell !== null ? 'cell_id' : 'description', 'place_same');
        }
        $this->refuseUnusable($to);

        return DB::transaction(function () use ($from, $to, $milli) {
            // Both rows locked in the order of their ids, so two opposite moves (here → there, there → here) never deadlock.
            $there = Stock::query()->where('part_id', $from->part_id)
                ->where('cell_id', $to->cell?->id)->where('place_description_id', $to->description?->id)->value('id');
            $rows = Stock::query()->whereKey(array_values(array_filter([$from->id, $there])))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $locked = $rows[$from->id] ?? throw (new ModelNotFoundException)->setModel(Stock::class, [$from->id]);
            $have = Quantity::toMilli($locked->quantity);
            if ($milli > $have) {
                throw Refusal::on('quantity', 'not_enough', ['have' => Quantity::human($have), 'unit' => $locked->part->unit]);
            }
            $have === $milli ? $locked->delete() : $locked->update(['quantity' => Quantity::format($have - $milli)]);

            return $this->put($locked->part, $to, $milli);
        });
    }

    private function lockedAt(int $partId, Place $place): ?Stock
    {
        return Stock::query()->where('part_id', $partId)
            ->where('cell_id', $place->cell?->id)->where('place_description_id', $place->description?->id)
            ->lockForUpdate()->first();
    }

    private function refuseUnusable(Place $place): void
    {
        if ($place->cell !== null && ! $place->cell->isUsable()) {
            throw Refusal::on('cell_id', 'cell_unusable', ['code' => $place->cell->full_code]);
        }
    }
}
