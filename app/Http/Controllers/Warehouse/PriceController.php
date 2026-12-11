<?php

namespace App\Http\Controllers\Warehouse;

use App\Http\Requests\Warehouse\PriceRequest;
use App\Models\Part;
use App\Warehouse\Price\PriceService;
use Illuminate\Http\RedirectResponse;

/** Scenario E2 (D-AS-3): the sale price's window — a new price, written to the history; the same price writes nothing. */
final class PriceController
{
    public function __construct(private PriceService $prices) {}

    public function update(PriceRequest $request, Part $part): RedirectResponse
    {
        $change = $this->prices->change($part, $request->drams(), $request->user());

        return Flash::saved($change?->id);
    }
}
