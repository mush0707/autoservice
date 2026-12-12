<?php

namespace App\Http\Requests\Service;

/**
 * S4: a part asked of the warehouse — on add the part, the quantity (> 0, three decimals at most) and the price (empty: the
 * part's sale price); on edit the quantity (while it waits) and the price.
 */
final class PartLineRequest extends ServiceRequest
{
    public function rules(): array
    {
        $quantity = ['decimal:0,3', 'gt:0', 'max:999999999'];

        return $this->isMethod('POST') ? [
            'part_id' => ['required', 'integer', 'exists:parts,id'],
            'quantity' => ['required', ...$quantity],
            'price' => self::price(false),
        ] : [
            'quantity' => ['sometimes', 'required', ...$quantity],
            'price' => self::price(),
        ];
    }

    /** @return array{part_id?: int, quantity?: int, price?: ?int} quantities in thousandths */
    public function line(): array
    {
        $v = $this->validated();

        return array_filter([
            'part_id' => isset($v['part_id']) ? (int) $v['part_id'] : null,
            'quantity' => isset($v['quantity']) ? self::milli($v['quantity']) : null,
            'price' => isset($v['price']) ? (int) $v['price'] : null,
        ], fn ($x) => $x !== null);
    }
}
