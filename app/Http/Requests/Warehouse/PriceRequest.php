<?php

namespace App\Http\Requests\Warehouse;

use App\Warehouse\Price\PriceService;

/** Scenario E2 (D-AS-3): a part's new sale price — whole drams, 0 or more. */
final class PriceRequest extends WarehouseRequest
{
    public function rules(): array
    {
        return ['price' => ['required', 'integer', 'min:0', 'max:'.PriceService::MAX]];
    }

    public function messages(): array
    {
        $whole = __('app.warehouse.price_whole');

        return [...parent::messages(), 'price.integer' => $whole, 'price.min' => $whole, 'price.max' => __('app.warehouse.v.max_number')];
    }

    public function drams(): int
    {
        return (int) $this->validated('price');
    }
}
