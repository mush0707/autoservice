<?php

namespace App\Warehouse\Exit;

use App\Models\Client;
use App\Models\Sale;
use App\Models\SaleLine;
use App\Models\StockReservation;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderPart;
use App\Service\WorkOrderService;
use App\Warehouse\Quantity;
use App\Warehouse\Stock\StockService;
use Illuminate\Support\Facades\DB;

/**
 * The sales (clients' db.md § 4, D-AS-24 (1), -25 (7), -30): a work order's handover turns its reservations into a sale at the
 * order's prices (S5); a direct sale in «Ելք» takes the free quantity of the places it names at once (W3). Always a client,
 * numbered `S-0001` …; the stock goes down in the same transaction; never edited (a return is its own row).
 */
final class SaleService
{
    public function __construct(private StockService $stock) {}

    /**
     * S5: the reservations of a locked work order (its lines locked, then their stock rows by id) become one sale of its
     * client — a line per reservation at its line's price; the stock goes down and the reservations close. Nothing issued:
     * no sale. Runs inside the handover's transaction (B-EXIT-8).
     */
    public function fromWorkOrder(WorkOrder $locked, User $by): ?Sale
    {
        $lines = WorkOrderPart::query()->where('work_order_id', $locked->id)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $reservations = StockReservation::query()->whereIn('work_order_part_id', $lines->keys()->all())->orderBy('id')->get();
        if ($reservations->isEmpty()) {
            return null;
        }
        $rows = $this->stock->lockedFree($reservations->pluck('stock_id')->all());

        $sale = Sale::query()->create([
            'number' => self::nextNumber(), 'work_order_id' => $locked->id, 'client_id' => $locked->client_id, 'total' => 0,
            'user_id' => $by->id, 'created_at' => now(),
        ]);
        $total = 0;
        $done = []; // per work-order line: what its earlier reservations took, in thousandths
        foreach ($reservations as $r) {
            $line = $lines[$r->work_order_part_id];
            $milli = Quantity::toMilli($r->quantity);
            // B-EXIT-8: a line's amount is rounded once (B-WORK-11) and split over its places, so the sale equals the order
            $before = $done[$line->id] ?? 0;
            $done[$line->id] = $before + $milli;
            $amount = WorkOrderService::partAmount(Quantity::format($before + $milli), $line->price) - WorkOrderService::partAmount(Quantity::format($before), $line->price);
            SaleLine::query()->create([
                'sale_id' => $sale->id, 'part_id' => $line->part_id, 'stock_id' => $r->stock_id, 'quantity' => Quantity::format($milli),
                'price' => $line->price, 'amount' => $amount,
            ]);
            $total += $amount;
            $r->delete();
            $this->stock->takeReserved($rows[$r->stock_id]['stock'], $milli);
        }
        $sale->update(['total' => $total]);

        return $sale;
    }

    /**
     * W3: a direct sale — a client (not archived, no car needed: D-AS-30), its lines each a place (a stock row), a quantity up
     * to that place's free quantity and a price (the part's sale price when not given). One transaction, the stock rows locked.
     *
     * @param  list<array{stock_id: int, quantity: int, price?: ?int}>  $lines  quantities in thousandths
     */
    public function sell(int $clientId, array $lines, User $by): Sale
    {
        if ($lines === []) {
            throw Refusal::on('lines', 'lines_required');
        }

        return DB::transaction(function () use ($clientId, $lines, $by) {
            $client = Client::query()->whereKey($clientId)->lockForUpdate()->firstOrFail();
            if ($client->is_archived) {
                throw Refusal::on('client_id', 'client_archived', ['name' => $client->name]);
            }
            $rows = $this->stock->lockedFree(array_column($lines, 'stock_id'));
            // every line checked before the sale takes its number: a refused sale takes none
            foreach ($lines as $i => $l) {
                $row = $rows[$l['stock_id']] ?? throw Refusal::on("lines.{$i}.stock_id", 'place_gone');
                if ($l['quantity'] <= 0) {
                    throw Refusal::on("lines.{$i}.quantity", 'quantity_positive');
                }
                Quantity::refuseFraction($l['quantity'], $row['stock']->part->unit, "lines.{$i}.quantity"); // D-AS-16
                $this->stock->refuseAboveFree($row['stock'], $row['free'], $l['quantity'], "lines.{$i}.quantity"); // B-STOCK-27
                // a part priced 0 is never given away by an empty field (as the entry asks a price for it, B-STOCK-21)
                if ($l['price'] === null && (int) $row['stock']->part->sale_price === 0) {
                    throw Refusal::on("lines.{$i}.price", 'price_required', ['part' => $row['stock']->part->name_hy]); // B-SALE-2
                }
            }
            $sale = Sale::query()->create([
                'number' => self::nextNumber(), 'work_order_id' => null, 'client_id' => $client->id, 'total' => 0,
                'user_id' => $by->id, 'created_at' => now(),
            ]);
            $total = 0;
            foreach ($lines as $i => $l) {
                $stock = $rows[$l['stock_id']]['stock'];
                $price = (int) ($l['price'] ?? $stock->part->sale_price);
                $amount = WorkOrderService::partAmount(Quantity::format($l['quantity']), $price);
                $this->stock->takeOut($stock, $l['quantity'], "lines.{$i}.quantity");
                SaleLine::query()->create([
                    'sale_id' => $sale->id, 'part_id' => $stock->part_id, 'stock_id' => $stock->exists ? $stock->id : null,
                    'quantity' => Quantity::format($l['quantity']), 'price' => $price, 'amount' => $amount,
                ]);
                $total += $amount;
            }
            $sale->update(['total' => $total]);

            return $sale;
        });
    }

    /** `S-0001` … (D-AS-30 Q1): from the sequence — never reused, distinct under parallel sales. */
    public static function nextNumber(): string
    {
        return sprintf('S-%04d', (int) DB::selectOne("select nextval('sales_number_seq') as n")->n);
    }
}
