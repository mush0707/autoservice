<?php

namespace App\Http\Requests\Orders;

/** O8 «Ստացված»: per invoice row (its id) the damaged quantity — empty is 0, at most three decimals, never below 0. */
final class ReceiveRequest extends OrdersRequest
{
    public function rules(): array
    {
        return [
            'damaged' => ['sometimes', 'array'],
            'damaged.*' => ['nullable', 'decimal:0,3', 'min:0', 'max:999999999'],
        ];
    }

    /** @return array<int, int> invoice line id => thousandths */
    public function damaged(): array
    {
        return collect((array) $this->validated('damaged', []))
            ->filter(fn ($v) => $v !== null && $v !== '')
            ->mapWithKeys(fn ($v, $id) => [(int) $id => self::milli($v)])->all();
    }
}
