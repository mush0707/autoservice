<?php

namespace App\Service;

use Illuminate\Validation\ValidationException;

/** A rule of the service (work orders, the services library) said no: the reason lands on the field the person acts on (G-UX-05), HY / EN in `app.service`. */
final class Refusal
{
    /** @param array<string, mixed> $replace */
    public static function on(string $field, string $key, array $replace = []): ValidationException
    {
        return ValidationException::withMessages([$field => __('app.service.'.$key, $replace)]);
    }
}
