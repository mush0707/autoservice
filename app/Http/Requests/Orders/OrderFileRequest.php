<?php

namespace App\Http\Requests\Orders;

use App\Models\OrderFile;
use Illuminate\Validation\Rule;

/** O5: a file kept with the order — the PO contract or another. */
final class OrderFileRequest extends OrdersRequest
{
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:'.self::FILE_KB, 'extensions:'.self::FILE_TYPES],
            'kind' => ['required', 'string', Rule::in(OrderFile::KINDS)],
        ];
    }
}
