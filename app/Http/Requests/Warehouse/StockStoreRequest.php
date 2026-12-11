<?php

namespace App\Http\Requests\Warehouse;

/** Scenario D1: put a part in a place. */
final class StockStoreRequest extends PlaceRequest
{
    public function rules(): array
    {
        return ['part_id' => ['required', 'integer', 'exists:parts,id'], ...$this->placeRules()];
    }
}
