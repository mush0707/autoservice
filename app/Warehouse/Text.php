<?php

namespace App\Warehouse;

/** The warehouse's text rules: how a code and a description are compared (scenarios B3, C2). */
final class Text
{
    /** A text as stored: outer spaces cut, inner runs of spaces made one. */
    public static function clean(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /** A description as compared: clean and lower case — «Պահեստի  բակ» and «պահեստի բակ» are one place. */
    public static function norm(string $text): string
    {
        return mb_strtolower(self::clean($text));
    }

    /** A part's code as compared: letters and digits only, upper case — «SA2E-8121211E E1» is «SA2E8121211EE1». */
    public static function code(string $code): string
    {
        return mb_strtoupper((string) preg_replace('/[^\p{L}\p{N}]+/u', '', $code));
    }

    /** A structure code as stored (a row «A», a rack «03», a cell «12»): clean and upper case. */
    public static function structureCode(string $code): string
    {
        return mb_strtoupper(self::clean($code));
    }

    /** `%`, `_` and `\` taken literally inside a LIKE pattern. */
    public static function like(string $text): string
    {
        return addcslashes($text, '%_\\');
    }
}
