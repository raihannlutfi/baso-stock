<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\DailyStockSummary;
use App\Models\Item;
use App\Models\StockAdjustment;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\StockTransaction;
use App\Models\User;
use App\Support\BusinessDay;
use App\Support\Decimal;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Seluruh logika stok berada di sini (NFR-08). Setiap metode publik berjalan dalam satu
 * transaksi database dengan kunci baris berurutan menurut item_id supaya tidak terjadi deadlock
 * antar transaksi multi-item.
 */
class StockService
{
    private const DEADLOCK_RETRIES = 3;

    public function __construct(
        private readonly LedgerWriter $ledger,
        private readonly DailySummaryService $summaries,
        private readonly TransactionNumberGenerator $numbers,
    ) {}

    /**
     * @param  array{type: string, transacted_at: \Carbon\CarbonInterface, counterparty_name: string, receiver_name: string, notes: ?string, items: array<int, array{item_id: int, quantity: string|float}>}  $data
     */
    public function post(User $actor, int $branchId, array $data): StockTransaction
    {
        $transactedAt = $data['transacted_at'];

        if (! BusinessDay::isToday($transactedAt)) {
            throw new BusinessRuleException('Waktu transaksi harus pada hari ini. Tanggal lampau atau mendatang tidak diizinkan.');
        }

        $lines = collect($data['items'])->sortBy('item_id')->values();

        if ($lines->isEmpty()) {
            throw new BusinessRuleException('Tambahkan minimal satu barang.');
        }

        if ($lines->pluck('item_id')->duplicates()->isNotEmpty()) {
            throw new BusinessRuleException('Satu barang hanya boleh muncul sekali dalam satu transaksi.');
        }

        return DB::transaction(function () use ($actor, $branchId, $data, $lines, $transactedAt) {
            $items = Item::with('unit')->whereIn('id', $lines->pluck('item_id'))->get()->keyBy('id');
            $balances = $this->lockBalances($branchId, $lines->pluck('item_id')->all());

            $this->assertLinesValid($lines, $items, $balances);

            $summaries = $balances->map(fn (StockBalance $b) => $this->summaries->ensureForBalance($b));
            $isIn = $data['type'] === 'in';

            $transaction = StockTransaction::create([
                'branch_id' => $branchId,
                'transaction_no' => $this->numbers->next($branchId, $data['type'], $transactedAt),
                'type' => $data['type'],
                'transacted_at' => $transactedAt,
                'recorded_at' => BusinessDay::now(),
                'recorded_by' => $actor->id,
                'counterparty_name' => $data['counterparty_name'],
                'receiver_name' => $data['receiver_name'],
                'notes' => $data['notes'] ?? null,
                'status' => 'posted',
            ]);

            foreach ($lines as $line) {
                $item = $items[$line['item_id']];
                $qty = Decimal::fromUnits(Decimal::toUnits($line['quantity']));

                $row = $transaction->items()->create([
                    'item_id' => $item->id,
                    'quantity' => $qty,
                    'unit_abbreviation' => $item->unit->abbreviation,
                ]);

                $summary = $summaries[$item->id];
                $this->ledger->write(
                    $balances[$item->id], $summary, $data['type'],
                    $isIn ? $qty : Decimal::sub(0, $qty),
                    $transactedAt, ['stock_transaction_item_id' => $row->id], $actor->id, $item->name,
                );

                if ($isIn) {
                    $summary->total_in = Decimal::add($summary->total_in, $qty);
                    $summary->count_in++;
                } else {
                    $summary->total_out = Decimal::add($summary->total_out, $qty);
                    $summary->count_out++;
                }
                $summary->save();
            }

            ActivityLogger::record(
                'transaction.create',
                sprintf('Mencatat barang %s %s (%d barang).', $isIn ? 'masuk' : 'keluar', $transaction->transaction_no, $lines->count()),
                $transaction, null, $branchId, $actor,
            );

            return $transaction->load('items.item', 'recorder');
        }, self::DEADLOCK_RETRIES);
    }

    public function void(User $actor, StockTransaction $transaction, string $reason): StockTransaction
    {
        return DB::transaction(function () use ($actor, $transaction, $reason) {
            $locked = StockTransaction::withoutGlobalScopes()->lockForUpdate()->findOrFail($transaction->id);

            if ($locked->isVoid()) {
                throw new BusinessRuleException('Transaksi ini sudah dibatalkan.');
            }

            if (! BusinessDay::isToday($locked->transacted_at)) {
                throw new BusinessRuleException('Hanya transaksi hari ini yang dapat dibatalkan. Gunakan penyesuaian stok untuk koreksi hari yang sudah ditutup.');
            }

            $items = $locked->items()->with('item')->orderBy('item_id')->get();
            $balances = $this->lockBalances($locked->branch_id, $items->pluck('item_id')->all());
            $isIn = $locked->type === 'in';
            $now = BusinessDay::now();

            foreach ($items as $row) {
                $summary = $this->summaries->ensureForBalance($balances[$row->item_id]);
                $qty = (string) $row->quantity;

                $this->ledger->write(
                    $balances[$row->item_id], $summary, 'void_reversal',
                    $isIn ? Decimal::sub(0, $qty) : $qty,
                    $now, ['stock_transaction_item_id' => $row->id], $actor->id, $row->item->name,
                );

                if ($isIn) {
                    $summary->total_in = Decimal::sub($summary->total_in, $qty);
                    $summary->count_in = max(0, $summary->count_in - 1);
                } else {
                    $summary->total_out = Decimal::sub($summary->total_out, $qty);
                    $summary->count_out = max(0, $summary->count_out - 1);
                }
                $summary->save();
            }

            $locked->update([
                'status' => 'void', 'voided_by' => $actor->id, 'voided_at' => $now, 'void_reason' => $reason,
            ]);

            ActivityLogger::record(
                'transaction.void', "Membatalkan transaksi {$locked->transaction_no}.",
                $locked, ['reason' => $reason], $locked->branch_id, $actor,
            );

            return $locked;
        }, self::DEADLOCK_RETRIES);
    }

    public function adjust(User $actor, int $branchId, int $itemId, string|float $counted, string $reason): StockAdjustment
    {
        return DB::transaction(function () use ($actor, $branchId, $itemId, $counted, $reason) {
            $item = Item::findOrFail($itemId);
            $this->assertQuantityRule($item, $counted, allowZero: true);

            $balance = $this->lockBalances($branchId, [$itemId])->get($itemId)
                ?? throw new BusinessRuleException('Barang belum diaktifkan di cabang ini.');
            $summary = $this->summaries->ensureForBalance($balance);

            $system = (string) $balance->quantity;
            $counted = Decimal::fromUnits(Decimal::toUnits($counted));
            $difference = Decimal::sub($counted, $system);
            $now = BusinessDay::now();

            $adjustment = StockAdjustment::create([
                'branch_id' => $branchId, 'item_id' => $itemId, 'kind' => 'adjustment',
                'system_quantity' => $system, 'counted_quantity' => $counted, 'difference' => $difference,
                'reason' => $reason, 'adjusted_by' => $actor->id, 'adjusted_at' => $now,
            ]);

            $this->ledger->write($balance, $summary, 'adjustment', $difference, $now,
                ['stock_adjustment_id' => $adjustment->id], $actor->id, $item->name);

            $summary->total_adjustment = Decimal::add($summary->total_adjustment, $difference);
            $summary->count_adjustment++;
            $summary->save();

            ActivityLogger::record('stock.adjust', "Penyesuaian stok {$item->name}.", $adjustment,
                ['system' => $system, 'counted' => $counted, 'reason' => $reason], $branchId, $actor);

            return $adjustment;
        }, self::DEADLOCK_RETRIES);
    }

    /** Set stok awal hari ini; hanya sah bila belum ada pergerakan lain hari ini (PRD 9.4). */
    public function setOpeningForToday(User $actor, int $branchId, int $itemId, string|float $quantity, string $reason): StockAdjustment
    {
        return DB::transaction(function () use ($actor, $branchId, $itemId, $quantity, $reason) {
            $item = Item::findOrFail($itemId);
            $this->assertQuantityRule($item, $quantity, allowZero: true);

            $balance = $this->lockBalances($branchId, [$itemId])->get($itemId)
                ?? throw new BusinessRuleException('Barang belum diaktifkan di cabang ini.');
            $summary = $this->summaries->ensureForBalance($balance);

            if ($this->hasMovementToday($branchId, $itemId)) {
                throw new BusinessRuleException('Barang ini sudah memiliki pergerakan hari ini. Gunakan penyesuaian stok.');
            }

            $new = Decimal::fromUnits(Decimal::toUnits($quantity));
            $old = (string) $summary->opening_qty;
            $difference = Decimal::sub($new, $old);
            $now = BusinessDay::now();

            $adjustment = StockAdjustment::create([
                'branch_id' => $branchId, 'item_id' => $itemId, 'kind' => 'opening_correction',
                'system_quantity' => $old, 'counted_quantity' => $new, 'difference' => $difference,
                'reason' => $reason, 'adjusted_by' => $actor->id, 'adjusted_at' => $now,
            ]);

            $this->ledger->write($balance, $summary, 'opening_correction', $difference, $now,
                ['stock_adjustment_id' => $adjustment->id], $actor->id, $item->name);

            $summary->opening_qty = $new;
            $summary->opening_source = 'manual';
            $summary->opening_set_by = $actor->id;
            $summary->opening_set_reason = $reason;
            $summary->opening_set_at = $now;
            $summary->save();

            ActivityLogger::record('stock.opening_correction', "Set stok awal hari {$item->name}.", $adjustment,
                ['old' => $old, 'new' => $new, 'reason' => $reason], $branchId, $actor);

            return $adjustment;
        }, self::DEADLOCK_RETRIES);
    }

    public function hasAnyTransaction(int $branchId): bool
    {
        return StockTransaction::withoutGlobalScopes()->where('branch_id', $branchId)->exists();
    }

    public function hasMovementToday(int $branchId, int $itemId): bool
    {
        $today = BusinessDay::today();

        return StockMovement::withoutGlobalScopes()
            ->where('branch_id', $branchId)->where('item_id', $itemId)
            ->whereIn('movement_type', ['in', 'out', 'adjustment', 'void_reversal'])
            ->whereBetween('occurred_at', [$today, $today->endOfDay()])
            ->exists();
    }

    /** @return Collection<int, StockBalance> keyed by item_id, dikunci berurutan menurut item_id */
    private function lockBalances(int $branchId, array $itemIds): Collection
    {
        return StockBalance::withoutGlobalScopes()
            ->where('branch_id', $branchId)
            ->whereIn('item_id', $itemIds)
            ->orderBy('item_id')
            ->lockForUpdate()
            ->get()
            ->keyBy('item_id');
    }

    private function assertLinesValid(Collection $lines, Collection $items, Collection $balances): void
    {
        foreach ($lines as $line) {
            $item = $items->get($line['item_id']);
            $balance = $balances->get($line['item_id']);

            if (! $item || ! $item->is_active) {
                throw new BusinessRuleException('Salah satu barang tidak ditemukan atau sudah nonaktif.');
            }

            if (! $balance || ! $balance->is_active) {
                throw new BusinessRuleException("Barang {$item->name} tidak aktif di cabang ini.");
            }

            $this->assertQuantityRule($item, $line['quantity']);
        }
    }

    private function assertQuantityRule(Item $item, string|float $quantity, bool $allowZero = false): void
    {
        $units = Decimal::toUnits($quantity);

        if ($units < 0 || ($units === 0 && ! $allowZero)) {
            throw new BusinessRuleException("Jumlah {$item->name} harus lebih dari 0.");
        }

        if (! $item->allow_decimal && Decimal::hasFraction($quantity)) {
            throw new BusinessRuleException("{$item->name} tidak mengizinkan jumlah desimal.");
        }
    }
}
