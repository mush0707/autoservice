<?php

namespace App\Http\Requests\Warehouse;

use App\Warehouse\Quantity;

/** Scenario D2: the new quantity in a place; 0 removes the part from it. */
final class StockUpdateRequest extends WarehouseRequest
{
    public function rules(): array
    {
        return ['quantity' => ['required', 'decimal:0,3', 'min:0', 'max:999999999']];
    }

    public function milli(): int
    {
        return Quantity::toMilli((string) $this->validated('quantity'));
    }
}
