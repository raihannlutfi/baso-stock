<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\DailyStockSummary;
use App\Models\Item;
use App\Models\OpeningStock;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\BusinessDay;
use App\Support\Decimal;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class ItemActivationService
{
    public function __construct(private readonly DailySummaryService $summaries) {}

    /**
     * Mengaktifkan barang di cabang. Bila $openingQuantity kosong, memakai nilai bawaan dari konfigurasi
     * dan menandainya `default` agar tampil sebagai belum dikonfirmasi (PRD 9.1).
     */
    public function activate(User $actor, int $branchId, Item $item, string|float|null $openingQuantity, string|float $minStock): StockBalance
    {
        if (! $item->is_active) {
            throw new BusinessRuleException('Barang nonaktif tidak dapat diaktifkan di cabang.');
        }

        $this->assertQuantity($item, $openingQuantity);
        $this->assertQuantity($item, $minStock);

        try {
            return DB::transaction(fn () => $this->activateInTransaction($actor, $branchId, $item, $openingQuantity, $minStock));
        } catch (UniqueConstraintViolationException) {
            throw new BusinessRuleException('Barang ini sudah diaktifkan di cabang tersebut.');
        }
    }

    public function updateBranchSettings(User $actor, int $branchId, Item $item, string|float $minStock, bool $active): StockBalance
    {
        $this->assertQuantity($item, $minStock);

        return DB::transaction(function () use ($actor, $branchId, $item, $minStock, $active) {
            $balance = StockBalance::withoutGlobalScopes()
                ->where('branch_id', $branchId)->where('item_id', $item->id)->lockForUpdate()->first()
                ?? throw new BusinessRuleException('Barang belum diaktifkan di cabang ini.');

            if ($active && ! $item->is_active) {
                throw new BusinessRuleException('Aktifkan barang secara global terlebih dahulu.');
            }

            $old = ['min_stock' => (string) $balance->min_stock, 'is_active' => $balance->is_active];
            $balance->update(['min_stock' => Decimal::fromUnits(Decimal::toUnits($minStock)), 'is_active' => $active]);

            if ($active) {
                $this->summaries->ensureForBalance($balance);
            }

            ActivityLogger::record('item.update', "Mengubah pengaturan cabang barang {$item->name}.", $item,
                ['old' => $old, 'new' => ['min_stock' => (string) $balance->min_stock, 'is_active' => $active]], $branchId, $actor);

            return $balance;
        });
    }

    private function activateInTransaction(User $actor, int $branchId, Item $item, string|float|null $openingQuantity, string|float $minStock): StockBalance
    {
        $existing = StockBalance::withoutGlobalScopes()
            ->where('branch_id', $branchId)->where('item_id', $item->id)->lockForUpdate()->first();

        if ($existing) {
            throw new BusinessRuleException('Barang ini sudah diaktifkan di cabang tersebut.');
        }

        $isDefault = $openingQuantity === null || $openingQuantity === '';
        $quantity = Decimal::fromUnits(Decimal::toUnits($isDefault ? config('stock.default_opening') : $openingQuantity));
        $now = BusinessDay::now();

        $balance = StockBalance::create([
            'branch_id' => $branchId, 'item_id' => $item->id, 'quantity' => $quantity,
            'min_stock' => Decimal::fromUnits(Decimal::toUnits($minStock)), 'is_active' => true,
        ]);

        $opening = OpeningStock::create([
            'branch_id' => $branchId, 'item_id' => $item->id, 'quantity' => $quantity,
            'source' => $isDefault ? 'default' : 'manual',
            'recorded_by' => $isDefault ? null : $actor->id, 'recorded_at' => $now,
        ]);

        StockMovement::create([
            'branch_id' => $branchId, 'item_id' => $item->id, 'movement_type' => 'opening',
            'quantity_change' => $quantity, 'balance_before' => 0, 'balance_after' => $quantity,
            'occurred_at' => $now, 'opening_stock_id' => $opening->id, 'created_by' => $isDefault ? null : $actor->id,
        ]);

        DailyStockSummary::create([
            'branch_id' => $branchId, 'item_id' => $item->id, 'summary_date' => $now->toDateString(),
            'opening_qty' => $quantity, 'opening_source' => $isDefault ? 'default' : 'initial',
            'opening_set_by' => $isDefault ? null : $actor->id, 'opening_set_at' => $isDefault ? null : $now,
            'closing_qty' => $quantity,
        ]);

        ActivityLogger::record(
            $isDefault ? 'stock.opening_default' : 'stock.opening_initial',
            $isDefault ? "Stok awal bawaan {$item->name} dipakai ({$quantity})." : "Stok awal {$item->name} diisi {$quantity}.",
            $item, ['quantity' => $quantity], $branchId, $actor,
        );

        return $balance;
    }

    private function assertQuantity(Item $item, string|float|null $quantity): void
    {
        if ($quantity === null || $quantity === '') {
            return;
        }

        if (Decimal::toUnits($quantity) < 0) {
            throw new BusinessRuleException('Jumlah tidak boleh negatif.');
        }

        if (! $item->allow_decimal && Decimal::hasFraction($quantity)) {
            throw new BusinessRuleException("{$item->name} tidak mengizinkan jumlah desimal.");
        }
    }
}
