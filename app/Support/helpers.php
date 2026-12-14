<?php

use App\Support\Quantity;
use Carbon\CarbonInterface;

if (! function_exists('qty')) {
    function qty(float|string|null $value): string
    {
        return Quantity::format($value);
    }
}

if (! function_exists('dt')) {
    /** Tanggal-waktu dalam WIB, format Indonesia ringkas. */
    function dt(?CarbonInterface $date, string $format = 'd M Y, H:i'): string
    {
        return $date ? $date->timezone(config('app.timezone'))->translatedFormat($format) : '-';
    }
}
