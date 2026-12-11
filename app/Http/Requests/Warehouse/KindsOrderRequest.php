<?php

namespace App\Http\Requests\Warehouse;

/** Scenario C1: every kind of the section, in the new order. */
final class KindsOrderRequest extends WarehouseRequest
{
    public function rules(): array
    {
        return ['ids' => ['required', 'array', 'max:500'], 'ids.*' => ['integer', 'distinct']];
    }
}
