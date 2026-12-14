<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    public function run(): void
    {
        Branch::firstOrCreate(['code' => 'PST'], ['name' => 'Baso Solo Swalayan (Pusat)', 'is_active' => true]);
    }
}
