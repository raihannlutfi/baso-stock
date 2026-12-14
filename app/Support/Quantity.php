<?php

namespace App\Support;

class Quantity
{
    /** Tampilkan jumlah tanpa nol di belakang koma, format Indonesia. */
    public static function format(float|string|null $value): string
    {
        if ($value === null) {
            return '-';
        }

        $formatted = number_format((float) $value, 3, ',', '.');

        return rtrim(rtrim($formatted, '0'), ',');
    }
}
