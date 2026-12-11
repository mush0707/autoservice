<?php

namespace App\Http\Requests\Orders;

/**
 * O2 / O3: the order's form — the supplier (may stay empty in a draft), the lines (a part from the library, the quantity > 0
 * with at most three decimals, a part once), and «Ուղարկել սպասման» (`to_waiting`).
 */
final class OrderRequest extends OrdersRequest
{
    public const MAX_LINES = 300;

    public function rules(): array
    {
        return [
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'lines' => ['present', 'array', 'max:'.self::MAX_LINES],
            'lines.*' => ['array'],
            'lines.*.part_id' => ['required', 'integer', 'distinct', 'exists:parts,id'],
            'lines.*.quantity' => ['required', 'decimal:0,3', 'gt:0', 'max:999999999'],
            'to_waiting' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array{supplier_id: ?int, lines: list<array{part_id: int, quantity: int}>} */
    public function order(): array
    {
        return [
            'supplier_id' => $this->filled('supplier_id') ? (int) $this->validated('supplier_id') : null,
            'lines' => array_values(array_map(fn (array $l) => ['part_id' => (int) $l['part_id'], 'quantity' => self::milli($l['quantity'])], (array) $this->validated('lines'))),
        ];
    }

    public function toWaiting(): bool
    {
        return $this->boolean('to_waiting');
    }
}
