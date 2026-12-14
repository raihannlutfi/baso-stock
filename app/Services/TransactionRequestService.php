<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\DailyStockSummary;
use App\Models\Item;
use App\Models\StockBalance;
use App\Models\StockTransaction;
use App\Models\TransactionRequest;
use App\Models\User;
use App\Support\BusinessDay;
use App\Support\Decimal;
use App\Support\Quantity;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Mengelola permintaan izin edit/hapus transaksi dari PIC ke Owner.
 * Saat disetujui, transaksi diubah atau dihapus langsung lalu saldo, ledger, dan ringkasan hari itu dihitung ulang secara atomik.
 */
class TransactionRequestService
{
    private const DEADLOCK_RETRIES = 3;

    public function __construct(private readonly DailySummaryService $summaries) {}

    public function submitDelete(User $actor, StockTransaction $transaction, string $reason): TransactionRequest
    {
        $this->assertCanRequest($transaction);

        $request = TransactionRequest::create([
            'branch_id' => $transaction->branch_id,
            'stock_transaction_id' => $transaction->id,
            'transaction_no' => $transaction->transaction_no,
            'action' => TransactionRequest::ACTION_DELETE,
            'requested_by' => $actor->id,
            'reason' => $reason,
            'status' => TransactionRequest::STATUS_PENDING,
        ]);

        ActivityLogger::record(
            'transaction_request.create',
            "Mengajukan izin hapus transaksi {$transaction->transaction_no}.",
            $request,
            ['reason' => $reason],
            $transaction->branch_id,
            $actor,
        );

        return $request;
    }

    /**
     * @param  array{counterparty_name: string, receiver_name: string, notes: ?string, items: array<int, array{item_id: int, quantity: string|float}>}  $payload
     */
    public function submitEdit(User $actor, StockTransaction $transaction, array $payload, string $reason): TransactionRequest
    {
        $this->assertCanRequest($transaction);

        $lines = collect($payload['items'])->values();
        $this->validateProposedItems($transaction->branch_id, $lines);

        $normalized = [
            'counterparty_name' => $payload['counterparty_name'],
            'receiver_name' => $payload['receiver_name'],
            'notes' => $payload['notes'] ?? null,
            'items' => $lines->map(fn ($line) => [
                'item_id' => (int) $line['item_id'],
                'quantity' => Decimal::fromUnits(Decimal::toUnits($line['quantity'])),
            ])->all(),
        ];

        $request = TransactionRequest::create([
            'branch_id' => $transaction->branch_id,
            'stock_transaction_id' => $transaction->id,
            'transaction_no' => $transaction->transaction_no,
            'action' => TransactionRequest::ACTION_EDIT,
            'requested_by' => $actor->id,
            'reason' => $reason,
            'payload' => $normalized,
            'status' => TransactionRequest::STATUS_PENDING,
        ]);

        ActivityLogger::record(
            'transaction_request.create',
            "Mengajukan izin edit transaksi {$transaction->transaction_no}.",
            $request,
            ['reason' => $reason],
            $transaction->branch_id,
            $actor,
        );

        return $request;
    }

    public function approve(User $owner, TransactionRequest $request, ?string $notes = null): TransactionRequest
    {
        return DB::transaction(function () use ($owner, $request, $notes) {
            $lockedReq = TransactionRequest::withoutGlobalScopes()->lockForUpdate()->findOrFail($request->id);

            if (! $lockedReq->isPending()) {
                throw new BusinessRuleException('Permintaan ini sudah diproses sebelumnya.');
            }

            $tx = $lockedReq->stock_transaction_id
                ? StockTransaction::withoutGlobalScopes()->with('items')->lockForUpdate()->find($lockedReq->stock_transaction_id)
                : null;

            if (! $tx || $tx->isVoid()) {
                throw new BusinessRuleException('Transaksi sudah tidak tersedia atau telah dibatalkan.');
            }

            if (! BusinessDay::isToday($tx->transacted_at)) {
                throw new BusinessRuleException('Hari transaksi sudah ditutup sehingga tidak dapat diubah atau dihapus.');
            }

            if ($lockedReq->action === TransactionRequest::ACTION_DELETE) {
                $this->applyDelete($tx);
            } else {
                $this->applyEdit($tx, $lockedReq->payload ?? []);
            }

            $lockedReq->update([
                'status' => TransactionRequest::STATUS_APPROVED,
                'reviewed_by' => $owner->id,
                'reviewed_at' => BusinessDay::now(),
                'review_notes' => $notes ?: null,
            ]);

            ActivityLogger::record(
                'transaction_request.approve',
                "Menyetujui {$lockedReq->actionLabel()} {$lockedReq->transaction_no}.",
                $lockedReq,
                ['notes' => $notes],
                $lockedReq->branch_id,
                $owner,
            );

            return $lockedReq;
        }, self::DEADLOCK_RETRIES);
    }

    public function reject(User $owner, TransactionRequest $request, string $notes): TransactionRequest
    {
        return DB::transaction(function () use ($owner, $request, $notes) {
            $lockedReq = TransactionRequest::withoutGlobalScopes()->lockForUpdate()->findOrFail($request->id);

            if (! $lockedReq->isPending()) {
                throw new BusinessRuleException('Permintaan ini sudah diproses sebelumnya.');
            }

            $lockedReq->update([
                'status' => TransactionRequest::STATUS_REJECTED,
                'reviewed_by' => $owner->id,
                'reviewed_at' => BusinessDay::now(),
                'review_notes' => $notes,
            ]);

            ActivityLogger::record(
                'transaction_request.reject',
                "Menolak {$lockedReq->actionLabel()} {$lockedReq->transaction_no}.",
                $lockedReq,
                ['notes' => $notes],
                $lockedReq->branch_id,
                $owner,
            );

            return $lockedReq;
        });
    }

    private function applyDelete(StockTransaction $tx): void
    {
        $itemIds = $tx->items->pluck('item_id')->unique()->sort()->values()->all();
        $balances = $this->lockBalances($tx->branch_id, $itemIds);
        $lineIds = $tx->items->pluck('id')->all();
        $txDate = $tx->transacted_at->toDateString();

        // Hapus referensi langsung; FK di transaction_requests memakai nullOnDelete sehingga riwayat permintaan tetap ada.
        DB::table('stock_movements')->whereIn('stock_transaction_item_id', $lineIds)->delete();
        DB::table('stock_transaction_items')->where('stock_transaction_id', $tx->id)->delete();
        DB::table('stock_transactions')->where('id', $tx->id)->delete();

        $this->recalculateItems($tx->branch_id, $itemIds, $balances, $txDate);
    }

    private function applyEdit(StockTransaction $tx, array $payload): void
    {
        $newLines = collect($payload['items'] ?? [])->sortBy('item_id')->values();
        $this->validateProposedItems($tx->branch_id, $newLines);

        $affectedIds = $tx->items->pluck('item_id')
            ->merge($newLines->pluck('item_id'))
            ->unique()->sort()->values()->all();

        $balances = $this->lockBalances($tx->branch_id, $affectedIds);
        $items = Item::with('unit')->whereIn('id', $newLines->pluck('item_id'))->get()->keyBy('id');
        $oldLineIds = $tx->items->pluck('id')->all();

        DB::table('stock_movements')->whereIn('stock_transaction_item_id', $oldLineIds)->delete();
        DB::table('stock_transaction_items')->where('stock_transaction_id', $tx->id)->delete();

        $tx->update([
            'counterparty_name' => $payload['counterparty_name'],
            'receiver_name' => $payload['receiver_name'],
            'notes' => $payload['notes'] ?? null,
        ]);

        $isIn = $tx->type === 'in';
        $now = BusinessDay::now();

        foreach ($newLines as $line) {
            $item = $items[$line['item_id']];
            $qty = Decimal::fromUnits(Decimal::toUnits($line['quantity']));

            $row = $tx->items()->create([
                'item_id' => $item->id,
                'quantity' => $qty,
                'unit_abbreviation' => $item->unit->abbreviation,
            ]);

            DB::table('stock_movements')->insert([
                'branch_id' => $tx->branch_id,
                'item_id' => $item->id,
                'movement_type' => $tx->type,
                'quantity_change' => $isIn ? $qty : Decimal::sub(0, $qty),
                'balance_before' => 0,
                'balance_after' => 0,
                'occurred_at' => $tx->transacted_at,
                'stock_transaction_item_id' => $row->id,
                'created_by' => $tx->recorded_by,
                'created_at' => $now,
            ]);
        }

        $this->recalculateItems($tx->branch_id, $affectedIds, $balances, $tx->transacted_at->toDateString());
    }

    /**
     * Menghitung ulang saldo sebelum/sesudah di ledger, saldo terkini, dan ringkasan harian.
     * Menolak seluruh transaksi bila ada titik saldo yang menjadi negatif.
     */
    private function recalculateItems(int $branchId, array $itemIds, Collection $balances, string $date): void
    {
        $items = Item::whereIn('id', $itemIds)->pluck('name', 'id');
        $dayStart = $date.' 00:00:00';
        $dayEnd = $date.' 23:59:59';

        foreach ($itemIds as $itemId) {
            $balance = $balances->get($itemId);
            if (! $balance) {
                continue;
            }

            $movements = DB::table('stock_movements')
                ->where('branch_id', $branchId)
                ->where('item_id', $itemId)
                ->orderBy('occurred_at')
                ->orderBy('id')
                ->get(['id', 'quantity_change', 'balance_before', 'balance_after']);

            $running = '0.000';

            foreach ($movements as $m) {
                $before = $running;
                $after = Decimal::add($before, $m->quantity_change);

                if (Decimal::cmp($after, 0) < 0) {
                    $name = $items[$itemId] ?? 'barang';
                    throw new BusinessRuleException(sprintf(
                        'Persetujuan ditolak: perubahan ini membuat stok %s menjadi negatif (%s).',
                        $name,
                        Quantity::format($after),
                    ));
                }

                if ((string) $m->balance_before !== $before || (string) $m->balance_after !== $after) {
                    DB::table('stock_movements')->where('id', $m->id)->update([
                        'balance_before' => $before,
                        'balance_after' => $after,
                    ]);
                }

                $running = $after;
            }

            $balance->quantity = $running;
            $balance->save();

            $summary = $this->summaries->ensureForBalance($balance);
            $totals = DB::table('stock_transaction_items as ti')
                ->join('stock_transactions as t', 't.id', '=', 'ti.stock_transaction_id')
                ->where('t.branch_id', $branchId)
                ->where('ti.item_id', $itemId)
                ->where('t.status', 'posted')
                ->whereBetween('t.transacted_at', [$dayStart, $dayEnd])
                ->selectRaw("
                    COALESCE(SUM(CASE WHEN t.type = 'in' THEN ti.quantity ELSE 0 END), 0) as total_in,
                    SUM(CASE WHEN t.type = 'in' THEN 1 ELSE 0 END) as count_in,
                    COALESCE(SUM(CASE WHEN t.type = 'out' THEN ti.quantity ELSE 0 END), 0) as total_out,
                    SUM(CASE WHEN t.type = 'out' THEN 1 ELSE 0 END) as count_out
                ")
                ->first();

            $summary->total_in = Decimal::fromUnits(Decimal::toUnits($totals->total_in));
            $summary->count_in = (int) $totals->count_in;
            $summary->total_out = Decimal::fromUnits(Decimal::toUnits($totals->total_out));
            $summary->count_out = (int) $totals->count_out;
            $summary->closing_qty = Decimal::add(
                Decimal::sub(Decimal::add($summary->opening_qty, $summary->total_in), $summary->total_out),
                $summary->total_adjustment,
            );
            $summary->save();
        }
    }

    private function assertCanRequest(StockTransaction $transaction): void
    {
        if ($transaction->isVoid()) {
            throw new BusinessRuleException('Transaksi yang sudah dibatalkan tidak dapat diajukan perubahan.');
        }

        if (! BusinessDay::isToday($transaction->transacted_at)) {
            throw new BusinessRuleException('Hanya transaksi hari ini yang dapat diajukan edit atau hapus.');
        }

        $hasPending = TransactionRequest::withoutGlobalScopes()
            ->where('stock_transaction_id', $transaction->id)
            ->where('status', TransactionRequest::STATUS_PENDING)
            ->exists();

        if ($hasPending) {
            throw new BusinessRuleException('Masih ada permintaan izin yang menunggu persetujuan Owner untuk transaksi ini.');
        }
    }

    private function validateProposedItems(int $branchId, Collection $lines): void
    {
        if ($lines->isEmpty()) {
            throw new BusinessRuleException('Tambahkan minimal satu barang.');
        }

        if ($lines->pluck('item_id')->duplicates()->isNotEmpty()) {
            throw new BusinessRuleException('Satu barang hanya boleh muncul sekali dalam satu transaksi.');
        }

        $items = Item::whereIn('id', $lines->pluck('item_id'))->get()->keyBy('id');
        $balances = StockBalance::withoutGlobalScopes()
            ->where('branch_id', $branchId)
            ->whereIn('item_id', $lines->pluck('item_id'))
            ->get()->keyBy('item_id');

        foreach ($lines as $line) {
            $item = $items->get($line['item_id']);
            $balance = $balances->get($line['item_id']);

            if (! $item || ! $item->is_active || ! $balance || ! $balance->is_active) {
                throw new BusinessRuleException('Salah satu barang tidak ditemukan atau tidak aktif di cabang ini.');
            }

            if (Decimal::toUnits($line['quantity']) <= 0) {
                throw new BusinessRuleException("Jumlah {$item->name} harus lebih dari 0.");
            }

            if (! $item->allow_decimal && Decimal::hasFraction($line['quantity'])) {
                throw new BusinessRuleException("{$item->name} tidak mengizinkan jumlah desimal.");
            }
        }
    }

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
}
