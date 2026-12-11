<?php

namespace App\Warehouse;

use App\Models\Part;
use Illuminate\Validation\ValidationException;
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
        // What the `decimal:0,3` rule lets through: «+2», «.5», «0007.250» — the sign and leading zeros dropped.
        if (! preg_match('/^\+?(\d*)(?:\.(\d{0,3}))?$/', $value, $m) || ($m[1] === '' && ($m[2] ?? '') === '')) {
            throw new InvalidArgumentException("Not a quantity: {$value}");
        }
        $whole = ltrim($m[1], '0');
        if (strlen($whole) > 9) {
            throw new InvalidArgumentException("Too large a quantity: {$value}");
        }

        return (int) $whole * 1000 + (int) str_pad($m[2] ?? '', 3, '0');
    }

    public static function format(int $milli): string
    {
        if ($milli < 0) {
            throw new InvalidArgumentException('A quantity is never below zero.');
        }

        return intdiv($milli, 1000).'.'.str_pad((string) ($milli % 1000), 3, '0', STR_PAD_LEFT);
    }

    /** D-AS-16, B-STOCK-10: `$milli` fits the unit — any for լ, կգ, մ; only a whole number for «հատ», «հավաքածու». */
    public static function fits(int $milli, ?string $unit): bool
    {
        return ! Part::countsWhole($unit) || $milli % 1000 === 0;
    }

    /**
     * The one rule every request and service applies (D-AS-16): a fraction for a part counted in whole units is refused on
     * the field the person typed it in — «Քանակը պետք է ամբողջ թիվ լինի (հատ)».
     *
     * @throws ValidationException
     */
    public static function refuseFraction(int $milli, ?string $unit, string $field): void
    {
        if (! self::fits($milli, $unit)) {
            throw self::fractionRefusal($unit, $field);
        }
    }

    public static function fractionRefusal(?string $unit, string $field): ValidationException
    {
        return Refusal::on($field, 'qty_whole', ['unit' => __('app.units.'.$unit)]);
    }

    /** For a person: «2», «1.5», «0.25» — no trailing zeros. */
    public static function human(int $milli): string
    {
        return rtrim(rtrim(self::format($milli), '0'), '.');
    }
}
