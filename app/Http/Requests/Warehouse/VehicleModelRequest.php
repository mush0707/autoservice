<?php

namespace App\Http\Requests\Warehouse;

/** Scenario C6: a car model and its years. */
final class VehicleModelRequest extends WarehouseRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'year_from' => ['nullable', 'integer', 'min:1950', 'max:2100'],
            'year_to' => ['nullable', 'integer', 'min:1950', 'max:2100'],
        ];
    }
}
