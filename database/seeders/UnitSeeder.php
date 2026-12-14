<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;

class UnitSeeder extends Seeder
{
    private const UNITS = [
        'Kilogram' => 'kg',
        'Gram' => 'g',
        'Liter' => 'L',
        'Pieces' => 'pcs',
        'Bungkus' => 'bks',
    ];

    public function run(): void
    {
        foreach (self::UNITS as $name => $abbreviation) {
            Unit::firstOrCreate(['abbreviation' => $abbreviation], ['name' => $name]);
        }
    }
}
