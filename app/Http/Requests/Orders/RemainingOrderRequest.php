<?php

namespace App\Http\Requests\Orders;

/** O10 «Ստեղծել նոր պատվեր»: one supplier, the picked remaining lines with their quantities (the remaining proposed). */
final class RemainingOrderRequest extends OrdersRequest
{
    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'lines' => ['required', 'array', 'max:'.OrderRequest::MAX_LINES],
            'lines.*' => ['array'],
            'lines.*.line_id' => ['required', 'integer', 'distinct'],
            'lines.*.quantity' => ['required', 'decimal:0,3', 'gt:0', 'max:999999999'],
        ];
    }

    /** @return list<array{line_id: int, quantity: int}> */
    public function picked(): array
    {
        return array_values(array_map(fn (array $l) => ['line_id' => (int) $l['line_id'], 'quantity' => self::milli($l['quantity'])], (array) $this->validated('lines')));
    }
}
