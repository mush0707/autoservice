<?php

namespace App\Http\Controllers\Warehouse;

use App\Http\Requests\Warehouse\StockMoveRequest;
use App\Http\Requests\Warehouse\StockStoreRequest;
use App\Http\Requests\Warehouse\StockUpdateRequest;
use App\Models\Part;
use App\Models\Stock;
use App\Warehouse\Stock\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/** Scenarios D1–D3: put, set, move — the quantities in places, no documents (D-PX-968). */
final class StockController
{
    public function __construct(private StockService $stock) {}

    public function store(StockStoreRequest $request): RedirectResponse
    {
        // One transaction with the place: a refused put leaves no new description behind in the library.
        $row = DB::transaction(fn () => $this->stock->put(Part::query()->findOrFail($request->validated('part_id')), $request->place(), $request->milli()));

        return Flash::saved($row->id);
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
