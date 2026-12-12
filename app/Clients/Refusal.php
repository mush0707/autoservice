<?php

namespace App\Clients;

use Illuminate\Validation\ValidationException;

/**
 * A rule of the clients said no: the reason lands on the field the person acts on (G-UX-05), HY / EN in `app.clients`.
 * `held()` is the refusal of a value another record holds (a phone, a VIN, a ՀՎՀՀ — D-AS-30): the words name the holder and
 * the page's `flash` carries its link (`{type: 'refused', field, message, link: {kind, id, label}}`, B-CLIENT-5).
 */
final class Refusal
{
    /** @param array<string, mixed> $replace */
    public static function on(string $field, string $key, array $replace = []): ValidationException
    {
        return ValidationException::withMessages([$field => __('app.clients.'.$key, $replace)]);
    }

    /**
     * @param  array<string, mixed>  $replace
     * @param  array{kind: 'client'|'car', id: int, label: string}  $link
     */
    public static function held(string $field, string $key, array $replace, array $link): ValidationException
    {
        $message = __('app.clients.'.$key, $replace);
        if (app()->bound('session')) {
            session()->flash('flash', ['type' => 'refused', 'message' => $message, 'field' => $field, 'link' => $link]);
        }

        return ValidationException::withMessages([$field => $message]);
    }
}
