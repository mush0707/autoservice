<?php

namespace App\Warehouse\Exit;

use App\Models\Sale;
use App\Models\SaleLine;
use App\Models\SaleReturn;
use App\Models\SaleReturnLine;
use App\Models\Stock;
use App\Models\User;
use App\Models\WriteOff;
use App\Service\WorkOrderService;
use App\Warehouse\Quantity;
use App\Warehouse\Stock\Place;
use App\Warehouse\Stock\StockService;
use Illuminate\Support\Facades\DB;

/**
 * W4 — a return of a sale (D-AS-32): only what that sale sold, each line at most its quantity less what came back before, at
 * the sale's price; a good part goes back to stock with no place («Չդասավորված», placed later by a move), a broken one is
 * written off at once (reason «Վնասված») and never enters the stock. `R-0001` …, the sale's client; one transaction with the
 * sale's row locked, so two returns of one sale never give back more than it sold (B-RETURN-3).
 */
final class ReturnService
{
    public function __construct(private StockService $stock) {}

    /**
     * @param  list<array{sale_line_id: int, quantity: int, broken: bool}>  $lines  quantities in thousandths
     */
    public function give(Sale $sale, array $lines, ?string $note, User $by): SaleReturn
    {
        if ($lines === []) {
            throw Refusal::on('lines', 'return_lines_required');
        }

        return DB::transaction(function () use ($sale, $lines, $note, $by) {
            Sale::query()->whereKey($sale->id)->lockForUpdate()->firstOrFail();
            $sold = SaleLine::query()->where('sale_id', $sale->id)->with('part')->get()->keyBy('id');
            $back = self::returned($sold->keys()->all());
            $note = trim((string) $note);
            // every line checked before the return takes its number: a refused return takes none
            $checked = [];
            foreach ($lines as $i => $l) {
                $line = $sold[$l['sale_line_id']] ?? throw Refusal::on("lines.{$i}.sale_line_id", 'not_this_sale', ['number' => $sale->number]);
                if ($l['quantity'] <= 0) {
                    throw Refusal::on("lines.{$i}.quantity", 'quantity_positive');
                }
                Quantity::refuseFraction($l['quantity'], $line->part->unit, "lines.{$i}.quantity"); // D-AS-16
                $left = Quantity::toMilli($line->quantity) - ($back[$line->id] ?? 0);
                if ($l['quantity'] > $left) {
                    throw Refusal::on("lines.{$i}.quantity", 'above_returnable', ['left' => Quantity::human(max(0, $left)), 'unit' => __('app.units.'.$line->part->unit)]);
                }
                $back[$line->id] = ($back[$line->id] ?? 0) + $l['quantity'];
                $checked[] = [$line, $l['quantity'], $l['broken']];
            }
            $return = SaleReturn::query()->create([
                'number' => self::nextNumber(), 'sale_id' => $sale->id, 'client_id' => $sale->client_id,
                'note' => $note === '' ? null : $note, 'user_id' => $by->id, 'created_at' => now(),
            ]);
            // the parts' «no place» rows locked in the order of their ids before the puts, as every other writer does (B-RETURN-3)
            $good = array_values(array_unique(array_map(fn ($c) => $c[0]->part_id, array_filter($checked, fn ($c) => ! $c[2]))));
            Stock::query()->whereIn('part_id', $good)->whereNull('cell_id')->whereNull('place_description_id')->orderBy('id')->lockForUpdate()->get();
            $given = self::returned($sold->keys()->all());
            foreach ($checked as [$line, $milli, $broken]) {
                $quantity = Quantity::format($milli);
                // B-RETURN-2: what came back of a line is rounded as a whole, so its refunds never exceed its amount
                $before = $given[$line->id] ?? 0;
                $given[$line->id] = $before + $milli;
                $amount = WorkOrderService::partAmount(Quantity::format($before + $milli), $line->price) - WorkOrderService::partAmount(Quantity::format($before), $line->price);
                $writeOff = null;
                if ($broken) {
                    // B-RETURN-5: a broken part never enters the stock; its write-off names the return
                    $writeOff = WriteOff::query()->create([
                        'part_id' => $line->part_id, 'stock_id' => null, 'quantity' => $quantity,
                        'reason' => WriteOff::DAMAGED, 'note' => $return->number, 'user_id' => $by->id, 'created_at' => now(),
                    ]);
                } else {
                    $this->stock->put($line->part, Place::none(), $milli);
                }
                SaleReturnLine::query()->create([
                    'sale_return_id' => $return->id, 'sale_line_id' => $line->id, 'part_id' => $line->part_id, 'quantity' => $quantity,
                    'amount' => $amount, 'write_off_id' => $writeOff?->id,
                ]);
            }

            return $return;
        });
    }

    /**
     * What came back already of each sale line, in thousandths.
     *
     * @param  list<int>  $saleLineIds
     * @return array<int, int>
     */
    public static function returned(array $saleLineIds): array
    {
        return SaleReturnLine::query()->whereIn('sale_line_id', $saleLineIds)->groupBy('sale_line_id')
            ->get(['sale_line_id', DB::raw('sum(quantity) as back')])
            ->mapWithKeys(fn ($r) => [(int) $r->sale_line_id => Quantity::toMilli((string) $r->getAttribute('back'))])->all();
    }

    /** `R-0001` … (D-AS-32): from the sequence — never reused, distinct under parallel returns. */
    public static function nextNumber(): string
    {
        return sprintf('R-%04d', (int) DB::selectOne("select nextval('sale_returns_number_seq') as n")->n);
    }
}
