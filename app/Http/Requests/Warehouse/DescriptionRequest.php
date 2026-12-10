<?php

namespace App\Http\Requests\Warehouse;

/** Scenario B2: a description's new text. */
final class DescriptionRequest extends WarehouseRequest
{
    public function rules(): array
    {
        return ['text' => ['required', 'string', 'max:255']];
    }
}
