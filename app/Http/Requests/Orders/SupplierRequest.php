<?php

namespace App\Http\Requests\Orders;

/** O11: a supplier's fields — the name required, the e-mail checked. */
final class SupplierRequest extends OrdersRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:64'],
            'email' => ['nullable', 'string', 'max:255', 'email'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
