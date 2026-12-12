<?php

namespace App\Http\Requests\Exit;

/** W3: a direct sale — the client (required, D-AS-30), the lines each a place, a quantity and a price (empty: the sale price). */
final class SaleRequest extends ExitRequest
{
    public function rules(): array
    {
        return [
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'lines' => ['required', 'array', 'max:'.self::MAX_LINES],
            'lines.*' => ['array'],
            'lines.*.stock_id' => ['required', 'integer', 'distinct'],
            'lines.*.quantity' => self::quantity(),
            'lines.*.price' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_PRICE],
        ];
    }

    /** @return list<array{stock_id: int, quantity: int, price: ?int}> */
    public function lines(): array
    {
        return array_values(array_map(fn (array $l) => [
            'stock_id' => (int) $l['stock_id'], 'quantity' => self::milli($l['quantity']),
            'price' => isset($l['price']) && $l['price'] !== '' ? (int) $l['price'] : null,
        ], (array) $this->validated('lines')));
    }
}
