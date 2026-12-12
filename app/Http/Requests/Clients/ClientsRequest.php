<?php

namespace App\Http\Requests\Clients;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The clients' forms (C2, C4, C5): every message says what to fix on the field it lands on (G-UX-05), HY and EN — the general
 * words are the warehouse's (`app.warehouse.v`), the clients' own `app.clients.v`, the fields' names `app.clients.fields`.
 * The route's permission is the check.
 */
abstract class ClientsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function messages(): array
    {
        $v = fn (string $key) => __('app.warehouse.v.'.$key);
        $c = fn (string $key) => __('app.clients.v.'.$key);
        $size = fn (string $numeric, string $other) => ['numeric' => $numeric, 'string' => $other, 'array' => $other, 'file' => $other];

        return [
            'required' => $v('required'), 'string' => $v('string'), 'integer' => $v('integer'), 'exists' => $v('exists'),
            'boolean' => $v('boolean'), 'in' => $v('in'), 'array' => $v('array'), 'present' => $v('required'),
            'required_with' => $v('required'), 'email' => $c('email'), 'tax_number.regex' => $c('tax_number'),
            'max' => ['numeric' => $v('max_number'), 'string' => $v('max'), 'array' => $c('max_array'), 'file' => $v('max')],
            'min' => $size($v('min'), $c('min_array')),
        ];
    }

    public function attributes(): array
    {
        return (array) __('app.clients.fields');
    }

    protected function prepareForValidation(): void
    {
        $this->merge(self::trimmed($this->all()));
    }

    /** @param array<mixed> $values @return array<mixed> */
    private static function trimmed(array $values): array
    {
        return array_map(fn ($v) => is_string($v) ? trim($v) : (is_array($v) ? self::trimmed($v) : $v), $values);
    }

    /** C4: a car's fields, at `$prefix` (`car.` inside the new client's form). @return array<string, list<string>> */
    public static function carRules(string $prefix = '', bool $required = true): array
    {
        $need = $required ? 'required' : 'required_with:car';

        return [
            $prefix.'model_id' => [$need, 'integer', 'exists:vehicle_models,id'],
            $prefix.'year' => ['nullable', 'integer', 'min:1900', 'max:9999'],
            $prefix.'plate' => ['nullable', 'string', 'max:32'],
            $prefix.'vin' => ['nullable', 'string', 'max:32'],
            $prefix.'mileage' => ['nullable', 'integer', 'min:0', 'max:9999999'],
            $prefix.'note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
