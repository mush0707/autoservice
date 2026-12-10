<?php

namespace App\Http\Requests\Warehouse;

/** Scenario A2: the warehouse's name and address. */
final class WarehouseUpdateRequest extends WarehouseRequest
{
    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:255'], 'address' => ['nullable', 'string', 'max:255']];
    }
}
