<?php

namespace App\Clients;

/**
 * A client's phone as stored and as compared (B-CLIENT-4): `+` and the digits — «091 23-45-67», «(091) 234567»,
 * «+374 91 234567», «0037491234567», «91234567» are all `+37491234567`. An Armenian number is 8 digits after 374; a foreign
 * one is written with its `+` (or `00`) and has 8–15 digits.
 */
final class Phone
{
    /** The stored form, or null when the text is not a phone. */
    public static function normalise(string $text): ?string
    {
        $text = trim($text);
        $plus = str_starts_with($text, '+');
        // only digits and the usual separators: a letter is never a phone
        if (preg_match('/^\+?[\d\s\-().]+$/', $text) !== 1) {
            return null;
        }
        $digits = (string) preg_replace('/\D/', '', $text);
        if (! $plus && str_starts_with($digits, '00')) {
            [$plus, $digits] = [true, substr($digits, 2)];
        }
        if (! $plus) {
            $digits = match (true) {
                strlen($digits) === 11 && str_starts_with($digits, '374') => $digits,
                strlen($digits) === 9 && str_starts_with($digits, '0') => '374'.substr($digits, 1),
                strlen($digits) === 8 => '374'.$digits,
                default => '',
            };
        }
        if (str_starts_with($digits, '374') && strlen($digits) !== 11) {
            return null;
        }

        return preg_match('/^[1-9]\d{7,14}$/', $digits) === 1 ? '+'.$digits : null;
    }

    /** For a person: «+374 91 23 45 67»; a foreign number as stored. */
    public static function human(string $phone): string
    {
        if (preg_match('/^\+374(\d{2})(\d{2})(\d{2})(\d{2})$/', $phone, $m) === 1) {
            return "+374 {$m[1]} {$m[2]} {$m[3]} {$m[4]}";
        }

        return $phone;
    }

    /**
     * The digits a search compares (C1, S1): what was typed without its separators and a leading 0 or 374 — «091 23» finds
     * `+3749123…`; empty when fewer than 3 digits are typed, when only a country code is, or when the text holds a letter.
     */
    public static function searchDigits(string $text): string
    {
        if (preg_match('/^\+?[\d\s\-().]+$/', trim($text)) !== 1) {
            return '';
        }
        $typed = (string) preg_replace('/\D/', '', $text);
        $digits = (string) preg_replace('/^(00374|374|0)/', '', $typed);

        // three digits typed are a phone search («091» finds +37491…); a bare country code finds nothing by itself
        return strlen($typed) >= 3 && $digits !== '' ? $digits : '';
    }
}
