<?php

namespace Tests;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Item;
use App\Models\Unit;
use App\Models\User;
use App\Services\ItemActivationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function branch(string $code = 'PST'): Branch
    {
        return Branch::firstOrCreate(['code' => $code], ['name' => "Cabang {$code}"]);
    }

    protected function user(string $role, ?Branch $branch = null, array $permissions = [], array $extra = []): User
    {
        static $n = 0;
        $n++;

        return User::create([
            'name' => "{$role} {$n}", 'username' => "{$role}{$n}", 'password' => 'password-123', 'role' => $role,
            'branch_id' => $role === 'owner' ? null : $branch?->id,
            'permissions' => $role === 'admin' ? $permissions : null,
            'must_change_password' => false, ...$extra,
        ])->fresh();
    }

    /** Barang aktif di cabang dengan stok awal tertentu (null = bawaan 100). */
    protected function item(Branch $branch, string $name = 'Tepung', float|null $opening = 40, bool $decimal = false): Item
    {
        $item = Item::firstOrCreate(['name' => $name], [
            'category_id' => Category::firstOrCreate(['name' => 'Bahan'])->id,
            'unit_id' => Unit::firstOrCreate(['abbreviation' => 'kg'], ['name' => 'Kilogram'])->id,
            'allow_decimal' => $decimal, 'is_active' => true,
        ]);

        app(ItemActivationService::class)->activate($this->user('owner'), $branch->id, $item, $opening, 0);

        return $item;
    }
}
