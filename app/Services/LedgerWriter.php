<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\DailyStockSummary;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Support\Decimal;
use Carbon\CarbonInterface;

/**
 * Titik tunggal penulisan ledger. Menjaga tiga angka tetap sinkron: baris ledger,
 * saldo terkini, dan stok akhir ringkasan harian.
 */
class LedgerWriter
{
    /**
     * @param  array<string, int|null>  $source  salah satu: stock_transaction_item_id, stock_adjustment_id, opening_stock_id
     */
    public function write(
        StockBalance $balance,
        DailyStockSummary $summary,
        string $movementType,
        string $change,
        CarbonInterface $occurredAt,
        array $source,
        ?int $userId,
        string $itemName,
    ): StockMovement {
        $before = (string) $balance->quantity;
        $after = Decimal::add($before, $change);

        if (Decimal::cmp($after, 0) < 0) {
            throw new BusinessRuleException(sprintf(
                'Stok %s tidak cukup. Tersedia %s, perubahan %s.',
                $itemName,
                \App\Support\Quantity::format($before),
                \App\Support\Quantity::format($change),
            ));
        }

        $movement = StockMovement::create([
            'branch_id' => $balance->branch_id,
            'item_id' => $balance->item_id,
            'movement_type' => $movementType,
            'quantity_change' => $change,
            'balance_before' => $before,
            'balance_after' => $after,
            'occurred_at' => $occurredAt,
            'created_by' => $userId,
            ...$source,
        ]);

        $balance->quantity = $after;
        $balance->save();

        $summary->closing_qty = Decimal::add($summary->closing_qty, $change);

        return $movement;
    }
}
