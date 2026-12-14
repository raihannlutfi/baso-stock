<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Distributor;
use App\Models\Item;
use App\Models\Unit;
use App\Models\User;
use App\Services\ItemActivationService;
use App\Services\StockService;
use App\Support\BusinessDay;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Hanya untuk lingkungan local. Password acak dicetak ke konsol, tidak ada password tetap di kode. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            $this->command->error('DemoSeeder hanya boleh dijalankan di lingkungan local.');

            return;
        }

        $this->call([BranchSeeder::class, CategorySeeder::class, UnitSeeder::class]);

        $main = Branch::where('code', 'PST')->firstOrFail();
        $second = Branch::firstOrCreate(['code' => 'DMO'], ['name' => 'DEMO Cabang Contoh']);
        $owner = User::where('role', 'owner')->first() ?? $this->createOwner();

        $this->accounts($main, $second, $owner);
        $this->items($main, $owner);
        $this->transactions($main);
    }

    private function createOwner(): User
    {
        $password = Str::password(12, symbols: false);
        $owner = User::create([
            'name' => 'DEMO Owner', 'username' => 'demo_owner', 'password' => $password,
            'role' => 'owner', 'must_change_password' => true,
        ]);
        $this->command->info("demo_owner: {$password}");

        return $owner;
    }

    private function transactions(Branch $main): void
    {
        $pic = User::where('username', 'demo_pic')->first();
        $stock = app(StockService::class);

        if (! $pic || $stock->hasAnyTransaction($main->id)) {
            return;
        }

        $item = fn (string $name) => Item::where('name', $name)->firstOrFail()->id;
        $base = ['transacted_at' => BusinessDay::now(), 'receiver_name' => 'Gudang'];

        $stock->post($pic, $main->id, [...$base, 'type' => 'in', 'counterparty_name' => 'Supplier Jaya', 'notes' => null,
            'items' => [['item_id' => $item('DEMO Daging Sapi'), 'quantity' => 15.5], ['item_id' => $item('DEMO Tepung Tapioka'), 'quantity' => 50]]]);
        $stock->post($pic, $main->id, [...$base, 'type' => 'out', 'counterparty_name' => 'Tim Dapur', 'notes' => 'Produksi baso',
            'items' => [['item_id' => $item('DEMO Daging Sapi'), 'quantity' => 8.25], ['item_id' => $item('DEMO Plastik Kemasan 1 Kg'), 'quantity' => 40]]]);
        $stock->post($pic, $main->id, [...$base, 'type' => 'out', 'counterparty_name' => 'Tim Dapur', 'notes' => 'Adonan tambahan',
            'items' => [['item_id' => $item('DEMO Tepung Tapioka'), 'quantity' => 20]]]);
    }

    private function accounts(Branch $main, Branch $second, User $owner): void
    {
        $definitions = [
            ['demo_admin', 'DEMO Admin', 'admin', null, ['manage_items', 'manage_stock', 'record_transactions', 'view_reports', 'export_reports']],
            ['demo_pic', 'DEMO PIC Pusat', 'pic', $main->id, null],
            ['demo_pic2', 'DEMO PIC Cabang Contoh', 'pic', $second->id, null],
        ];

        foreach ($definitions as [$username, $name, $role, $branchId, $permissions]) {
            if (User::where('username', $username)->exists()) {
                continue;
            }

            $password = Str::password(12, symbols: false);
            User::create([
                'name' => $name, 'username' => $username, 'password' => $password, 'role' => $role,
                'branch_id' => $branchId, 'permissions' => $permissions, 'must_change_password' => true, 'created_by' => $owner->id,
            ]);
            $this->command->info("{$username}: {$password}");
        }
    }

    private function items(Branch $main, User $owner): void
    {
        $bahan = Category::where('name', 'Bahan')->value('id');
        $plastik = Category::where('name', 'Plastik')->value('id');
        $kg = Unit::where('abbreviation', 'kg')->value('id');
        $pcs = Unit::where('abbreviation', 'pcs')->value('id');
        $liter = Unit::where('abbreviation', 'L')->value('id');
        $activation = app(ItemActivationService::class);

        $distBahan = Distributor::firstOrCreate(
            ['name' => 'DEMO CV Sumber Bahan'],
            ['location' => 'Pasar Legi, Solo', 'contact' => '0812-3456-7890', 'is_active' => true],
        );
        $distPlastik = Distributor::firstOrCreate(
            ['name' => 'DEMO Toko Plastik Solo'],
            ['location' => 'Jl. Slamet Riyadi, Solo', 'contact' => '0813-9876-5432', 'is_active' => true],
        );

        $samples = [
            ['DEMO Daging Sapi', $bahan, $kg, $distBahan->id, true, 40],
            ['DEMO Tepung Tapioka', $bahan, $kg, $distBahan->id, true, null],
            ['DEMO Plastik Kemasan 1 Kg', $plastik, $pcs, $distPlastik->id, false, 200],
            ['DEMO Minyak Goreng', $bahan, $liter, $distBahan->id, true, 12],
            ['DEMO Plastik Es Batu', $plastik, $pcs, $distPlastik->id, false, 8],
        ];

        foreach ($samples as [$name, $category, $unit, $distributorId, $decimal, $opening]) {
            $item = Item::firstOrCreate(['name' => $name], [
                'category_id' => $category, 'unit_id' => $unit, 'distributor_id' => $distributorId,
                'allow_decimal' => $decimal, 'is_active' => true, 'created_by' => $owner->id,
            ]);

            if (! $item->distributor_id) {
                $item->update(['distributor_id' => $distributorId]);
            }

            $exists = $item->balances()->withoutGlobalScopes()->where('branch_id', $main->id)->exists();
            if (! $exists) {
                $activation->activate($owner, $main->id, $item, $opening, $name === 'DEMO Plastik Es Batu' ? 20 : 10);
            }
        }
    }
}
