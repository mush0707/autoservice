<?php

namespace App\Http\Requests\Warehouse;

/** Scenario D3: move a quantity from this place to another. */
final class StockMoveRequest extends PlaceRequest
{
    public function rules(): array
    {
        return $this->placeRules();
    }
}
