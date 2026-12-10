<?php

namespace App\Http\Requests\Warehouse;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The warehouse's forms: every message says what to fix on the field it lands on (G-UX-05), in HY and EN
 * (`lang/{hy,en}/app.php` → `warehouse.v`, the fields' names → `warehouse.fields`). The route's permission is the check.
 */
abstract class WarehouseRequest extends FormRequest
{
    /** A structure code: letters and digits only — «-» joins the codes into a cell's full code. */
    public const CODE = '/^[\p{L}\p{N}]+$/u';

    public function authorize(): bool
    {
        return true;
    }

    public function messages(): array
    {
        $v = fn (string $key) => __('app.warehouse.v.'.$key);

        return [
            'required' => $v('required'), 'required_without' => $v('required'), 'required_with' => $v('required'),
            'string' => $v('string'), 'max.string' => $v('max'), 'max.numeric' => $v('max_number'), 'max.array' => $v('max_number'),
            'integer' => $v('integer'), 'numeric' => $v('numeric'), 'decimal' => $v('decimal'),
            'min.numeric' => $v('min'), 'gt.numeric' => $v('gt'), 'exists' => $v('exists'), 'boolean' => $v('boolean'),
            'in' => $v('in'), 'url' => $v('url'), 'array' => $v('array'), 'regex' => $v('code'), 'distinct' => $v('distinct'),
        ];
    }

    public function attributes(): array
    {
        return (array) __('app.warehouse.fields');
    }

    /** Outer spaces cut from the text fields before the rules read them. */
    protected function prepareForValidation(): void
    {
        $this->merge(collect($this->all())->map(fn ($v) => is_string($v) ? trim($v) : $v)->all());
    }
}
