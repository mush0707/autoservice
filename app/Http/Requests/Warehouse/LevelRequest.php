<?php

namespace App\Http\Requests\Warehouse;

/** Scenarios A3, A4: a row's or a rack's code (letters and digits) and name. */
final class LevelRequest extends WarehouseRequest
{
    public function rules(): array
    {
        return ['code' => ['required', 'string', 'max:10', 'regex:'.self::CODE], 'name' => ['nullable', 'string', 'max:255']];
    }
}
