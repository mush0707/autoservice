<?php

namespace App\Http\Controllers\Warehouse;

use App\Http\Requests\Warehouse\StockMoveRequest;
use App\Http\Requests\Warehouse\StockStoreRequest;
use App\Http\Requests\Warehouse\StockUpdateRequest;
use App\Models\Part;
use App\Models\Stock;
use App\Warehouse\Library\PartService;
use App\Warehouse\Price\PriceService;
use App\Warehouse\Stock\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/** Scenarios E1 (the entry — D1 grown, D-AS-3), D2, D3: enter, set, move — the quantities in places, no documents (D-PX-968). */
final class StockController
{
    public function __construct(private StockService $stock, private PartService $parts, private PriceService $prices) {}

    /**
     * E1 (D-AS-3): the new part (if any), the price change and the stock in one transaction — a refused put (a switched-off
     * cell) leaves no new part, no price row and no new description behind.
     */
    public function store(StockStoreRequest $request): RedirectResponse
    {
        $row = DB::transaction(function () use ($request) {
            $new = $request->newPart();
            $part = $new !== null ? $this->parts->create($new, 'new_part.') : Part::query()->findOrFail($request->validated('part_id'));
            if (($price = $request->salePrice()) !== null) {
                $this->prices->change($part, $price, $request->user(), 'sale_price');
            }

            return $this->stock->put($part, $request->place(), $request->milli());
        });

        // the stock row lights on the part's page, the part's row on the list (B-STOCK-15, -22)
        return Flash::saved($row->id, ['part_id' => $row->part_id]);
    }

    public function update(StockUpdateRequest $request, Stock $stock): RedirectResponse
    {
        $row = $this->stock->set($stock, $request->milli());

        return Flash::saved($row?->id);
    }

    public function move(StockMoveRequest $request, Stock $stock): RedirectResponse
    {
        $row = DB::transaction(fn () => $this->stock->move($stock, $request->place(), $request->milli()));

        return Flash::saved($row->id);
    }
}
