<?php

namespace App\Http\Requests\Warehouse;

/** Scenario C6: a car make. */
final class MakeRequest extends WarehouseRequest
{
    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:100']];
    }
}
