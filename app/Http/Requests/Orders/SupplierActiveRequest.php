<?php

namespace App\Http\Requests\Orders;

/** O11: archive (false) or restore (true) a supplier. */
final class SupplierActiveRequest extends OrdersRequest
{
    public function rules(): array
    {
        return ['is_active' => ['required', 'boolean']];
    }
}
