<?php

namespace App\Orders;

use Illuminate\Validation\ValidationException;

/** A rule of the orders said no: the reason lands on the field the person acts on (G-UX-05), HY / EN in `app.orders`. */
final class Refusal
{
    /** @param array<string, mixed> $replace */
    public static function on(string $field, string $key, array $replace = []): ValidationException
    {
        return ValidationException::withMessages([$field => __('app.orders.'.$key, $replace)]);
    }
}
