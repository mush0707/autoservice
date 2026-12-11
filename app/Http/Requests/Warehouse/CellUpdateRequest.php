<?php

namespace App\Http\Requests\Warehouse;

/** Scenario A6: a cell's new code. */
final class CellUpdateRequest extends WarehouseRequest
{
    public function rules(): array
    {
        return ['code' => ['required', 'string', 'max:10', 'regex:'.self::CODE]];
    }
}
