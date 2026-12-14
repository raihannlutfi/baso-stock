<?php

namespace App\Support;

/**
 * Aritmatika DECIMAL(15,3) memakai bilangan bulat per seperseribu agar tidak ada galat float
 * dan tidak bergantung pada ekstensi bcmath.
 */
class Decimal
{
    public const SCALE = 1000;

    public static function toUnits(string|int|float|null $value): int
    {
        return (int) round(((float) $value) * self::SCALE);
    }

    public static function fromUnits(int $units): string
    {
        $sign = $units < 0 ? '-' : '';
        $abs = abs($units);

        return sprintf('%s%d.%03d', $sign, intdiv($abs, self::SCALE), $abs % self::SCALE);
    }

    public static function add(string|int|float|null $a, string|int|float|null $b): string
    {
        return self::fromUnits(self::toUnits($a) + self::toUnits($b));
    }

    public static function sub(string|int|float|null $a, string|int|float|null $b): string
    {
        return self::fromUnits(self::toUnits($a) - self::toUnits($b));
    }

    public static function cmp(string|int|float|null $a, string|int|float|null $b): int
    {
        return self::toUnits($a) <=> self::toUnits($b);
    }

    public static function hasFraction(string|int|float $value): bool
    {
        return self::toUnits($value) % self::SCALE !== 0;
    }
}
