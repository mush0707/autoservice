<?php

namespace App\Http\Requests\Service;

use App\Warehouse\Quantity;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The service's forms (S2–S4, S7, S9): every message says what to fix on the field it lands on (G-UX-05), HY and EN — the
 * general words are the warehouse's (`app.warehouse.v`), the fields' names `app.service.fields`. The route's permission is
 * the check.
 */
abstract class ServiceRequest extends FormRequest
{
    /** The largest price in drams a field takes (bigint has room; a person never types more). */
    public const MAX_PRICE = 999_999_999;

    public function authorize(): bool
    {
        return true;
    }

    public function messages(): array
    {
        $v = fn (string $key) => __('app.warehouse.v.'.$key);
        $size = fn (string $numeric, string $other) => ['numeric' => $numeric, 'string' => $other, 'array' => $other, 'file' => $other];

        return [
            'required' => $v('required'), 'string' => $v('string'), 'integer' => $v('integer'), 'decimal' => $v('decimal'),
            'exists' => $v('exists'), 'boolean' => $v('boolean'), 'in' => $v('in'), 'required_without' => $v('required'),
            'max' => $size($v('max_number'), $v('max')),
            'min' => $size($v('min'), $v('min')),
            'gt' => $size($v('gt'), $v('gt')),
        ];
    }

    public function attributes(): array
    {
        return (array) __('app.service.fields');
    }

    protected function prepareForValidation(): void
    {
        $this->merge(collect($this->all())->map(fn ($v) => is_string($v) ? trim($v) : $v)->all());
    }

    /** @return list<string> */
    protected static function price(bool $required = true): array
    {
        return [$required ? 'required' : 'nullable', 'integer', 'min:0', 'max:'.self::MAX_PRICE];
    }

    protected static function milli(mixed $value): int
    {
        return Quantity::toMilli((string) $value);
    }
}
