<?php

namespace App\Http\Requests\Warehouse;

/** Scenarios A3, A4, A6: switch a row, a rack or a cell off or on. */
final class ActiveRequest extends WarehouseRequest
{
    public function rules(): array
    {
        return ['is_active' => ['required', 'boolean']];
    }
}
