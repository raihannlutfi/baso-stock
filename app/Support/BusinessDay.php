<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Satu-satunya sumber "hari ini (WIB)". Semua aturan hari berjalan/ditutup memakai kelas ini
 * agar tidak ada pembanding tanggal yang memakai zona waktu berbeda.
 */
class BusinessDay
{
    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(config('app.timezone'));
    }

    public static function today(): CarbonImmutable
    {
        return self::now()->startOfDay();
    }

    public static function isToday(\DateTimeInterface|string $date): bool
    {
        return CarbonImmutable::parse($date, config('app.timezone'))->toDateString() === self::today()->toDateString();
    }

    public static function isClosed(\DateTimeInterface|string $date): bool
    {
        return CarbonImmutable::parse($date, config('app.timezone'))->startOfDay()->lt(self::today());
    }
}
