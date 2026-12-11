<?php

namespace App\Http\Requests\Orders;

use App\Warehouse\Quantity;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The orders' forms: every message says what to fix on the field it lands on (G-UX-05), HY and EN — the general words are
 * the warehouse's (`app.warehouse.v`), the files' and the e-mail's are `app.orders.v`, the fields' names `app.orders.fields`.
 * The route's permission is the check.
 */
abstract class OrdersRequest extends FormRequest
{
    /** What an order's file may be (the PO contract and the like) and its size in KB. */
    public const FILE_TYPES = 'pdf,xls,xlsx,doc,docx,jpg,jpeg,png';

    public const FILE_KB = 20480;

    public function authorize(): bool
    {
        return true;
    }

    public function messages(): array
    {
        $v = fn (string $key) => __('app.warehouse.v.'.$key);
        $o = fn (string $key) => __('app.orders.v.'.$key);

        // a size rule's message is keyed by the value's type (Laravel reads `gt` → ['numeric' => …]; a flat `gt.numeric` is never read)
        $size = fn (string $numeric, string $other) => ['numeric' => $numeric, 'string' => $other, 'array' => $other, 'file' => $other];

        return [
            'required' => $v('required'), 'string' => $v('string'), 'integer' => $v('integer'), 'decimal' => $v('decimal'),
            'exists' => $v('exists'), 'boolean' => $v('boolean'), 'in' => $v('in'), 'array' => $v('array'), 'distinct' => $v('distinct'),
            'present' => $v('required'), 'email' => $o('email'), 'file' => $o('file'), 'uploaded' => $o('uploaded'),
            'extensions' => $o('extensions'), 'mimes' => $o('extensions'),
            'max' => ['numeric' => $v('max_number'), 'string' => $v('max'), 'array' => $o('max_array'), 'file' => $o('max_file')],
            'min' => $size($v('min'), $o('min_array')),
            'gt' => $size($v('gt'), $v('gt')),
        ];
    }

    public function attributes(): array
    {
        return (array) __('app.orders.fields');
    }

    protected function prepareForValidation(): void
    {
        $this->merge(collect($this->all())->map(fn ($v) => is_string($v) ? trim($v) : $v)->all());
    }

    protected static function milli(mixed $value): int
    {
        return Quantity::toMilli((string) $value);
    }
}
