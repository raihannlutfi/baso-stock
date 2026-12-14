<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Data master saja. DemoSeeder dijalankan terpisah: `php artisan db:seed --class=DemoSeeder`. */
    public function run(): void
    {
        $this->call([BranchSeeder::class, CategorySeeder::class, UnitSeeder::class]);
    }
}
