<?php

namespace App\Http\Requests\Orders;

/** O6: the cancel's reason, required. */
final class CancelRequest extends OrdersRequest
{
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'max:1000']];
    }
}
