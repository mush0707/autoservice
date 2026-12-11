<?php

namespace App\Http\Requests\Orders;

/**
 * O7: the shipment's file (.xls / .xlsx) — for the preview; with `number` (prefilled from the file's name, editable) for
 * «Հաստատել». Its content is the reader's to judge: a file that is not a table of the DPL's shape is refused on `file`.
 */
final class InvoiceFileRequest extends OrdersRequest
{
    public const FILE_KB = 10240;

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:'.self::FILE_KB, 'extensions:xls,xlsx'],
            ...($this->routeIs('orders.invoices.store') ? ['number' => ['required', 'string', 'max:64']] : []),
        ];
    }
}
