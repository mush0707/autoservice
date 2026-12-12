<?php

namespace App\Http\Requests\Exit;

use App\Warehouse\Quantity;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The warehouse's «Ելք» forms (W2–W5), S5, S6 and O10's «attach»: every message says what to fix on the field it lands on
 * (G-UX-05), HY and EN — the general words are the warehouse's (`app.warehouse.v`), the fields' names `app.exit.fields`. The
 * route's permission is the check.
 */
abstract class ExitRequest extends FormRequest
{
    /** The most lines one sale, return or pick takes. */
    public const MAX_LINES = 100;

    /** The largest price in drams a field takes. */
    public const MAX_PRICE = 999_999_999;

    public function authorize(): bool
    {
        return true;
    }

    public function messages(): array
    {
        $v = fn (string $key) => __('app.warehouse.v.'.$key);
        // a size rule's message is keyed by the value's type (AS-008: a flat `gt.numeric` is never read)
        $size = fn (string $numeric, string $other) => ['numeric' => $numeric, 'string' => $other, 'array' => $other, 'file' => $other];

        return [
            'required' => $v('required'), 'present' => $v('required'), 'string' => $v('string'), 'integer' => $v('integer'),
            'decimal' => $v('decimal'), 'exists' => $v('exists'), 'boolean' => $v('boolean'), 'in' => $v('in'), 'array' => $v('array'),
            'distinct' => $v('distinct'), 'required_without' => $v('required'),
            'prohibits' => __('app.exit.one_source'),
            'max' => $size($v('max_number'), $v('max')),
            'min' => $size($v('min'), $v('min')),
            'gt' => $size($v('gt'), $v('gt')),
        ];
    }

    public function attributes(): array
    {
        return (array) __('app.exit.fields');
    }

    protected function prepareForValidation(): void
    {
        $this->merge(collect($this->all())->map(fn ($v) => is_string($v) ? trim($v) : $v)->all());
    }

    /** @return list<string> a quantity: above 0, three decimals at most (the unit's whole rule is the service's, D-AS-16) */
    protected static function quantity(): array
    {
        return ['required', 'decimal:0,3', 'gt:0', 'max:999999999'];
    }

    protected static function milli(mixed $value): int
    {
        return Quantity::toMilli((string) $value);
    }
}
