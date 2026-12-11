<?php

namespace App\Http\Requests\Warehouse;

/** Scenario C1: a section's or a kind's name in Armenian and English. */
final class NamesRequest extends WarehouseRequest
{
    public function rules(): array
    {
        return ['name_hy' => ['required', 'string', 'max:255'], 'name_en' => ['required', 'string', 'max:255']];
    }
}
