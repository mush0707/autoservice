<?php

namespace App\Warehouse;

use InvalidArgumentException;

/**
 * A quantity as `numeric(12,3)` holds it, counted in thousandths as an integer — never a float (CLAUDE.md rule 4).
 * «1.5» is 1500, and 1500 is written back as «1.500».
 */
final class Quantity
{
    public const MAX = 999_999_999_999; // numeric(12,3): nine digits before the point

    public static function toMilli(string|int $value): int
    {
        $value = trim((string) $value);
        if (! preg_match('/^(\d{1,9})(?:\.(\d{0,3}))?$/', $value, $m)) {
            throw new InvalidArgumentException("Not a quantity: {$value}");
        }

        return (int) $m[1] * 1000 + (int) str_pad($m[2] ?? '', 3, '0');
    }

    public static function format(int $milli): string
    {
        if ($milli < 0) {
            throw new InvalidArgumentException('A quantity is never below zero.');
        }

        return intdiv($milli, 1000).'.'.str_pad((string) ($milli % 1000), 3, '0', STR_PAD_LEFT);
    }

    /** For a person: «2», «1.5», «0.25» — no trailing zeros. */
    public static function human(int $milli): string
    {
        return rtrim(rtrim(self::format($milli), '0'), '.');
    }
}
