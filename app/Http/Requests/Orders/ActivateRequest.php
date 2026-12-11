<?php

namespace App\Http\Requests\Orders;

/** O4 «Ակտիվացնել»: the supplier's order number (the PO contract's `Contract No`) and, optionally, the contract's file. */
final class ActivateRequest extends OrdersRequest
{
    public function rules(): array
    {
        return [
            'supplier_order_no' => ['required', 'string', 'max:64'],
            'file' => ['nullable', 'file', 'max:'.self::FILE_KB, 'extensions:'.self::FILE_TYPES],
        ];
    }
}
