<?php

namespace App\Services;

use App\Models\DailyStockSummary;
use App\Models\StockBalance;
use App\Support\BusinessDay;
use Illuminate\Support\Facades\DB;

/**
 * Membuat baris ringkasan harian yang terlewat tanpa cron (DATABASE.md 3.12).
 * Pemanggil `ensureForBalance` wajib sudah memegang kunci baris `stock_balances` di dalam transaksi,
 * sehingga dua proses tidak bisa mengisi tanggal yang sama bersamaan.
 */
class DailySummaryService
{
    public function ensureForBalance(StockBalance $balance): DailyStockSummary
    {
        $today = BusinessDay::today();

        $last = DailyStockSummary::withoutGlobalScopes()
            ->where('branch_id', $balance->branch_id)
            ->where('item_id', $balance->item_id)
            ->orderByDesc('summary_date')
            ->first();

        if (! $last) {
            throw new \LogicException('Barang belum memiliki ringkasan awal; aktifkan barang di cabang terlebih dahulu.');
        }

        if ($last->summary_date->toDateString() < $today->toDateString()) {
            $this->fillGap($last, $today);
            $last = DailyStockSummary::withoutGlobalScopes()
                ->where('branch_id', $balance->branch_id)
                ->where('item_id', $balance->item_id)
                ->where('summary_date', $today->toDateString())
                ->firstOrFail();
        }

        return $last;
    }

    /** Dipanggil saat halaman memakai data hari berjalan agar baris hari ini sudah tersedia. */
    public function ensureForBranch(?int $branchId): void
    {
        $today = BusinessDay::today()->toDateString();

        $stale = StockBalance::withoutGlobalScopes()
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->whereNotExists(function ($q) use ($today) {
                $q->select(DB::raw(1))->from('daily_stock_summaries as d')
                    ->whereColumn('d.branch_id', 'stock_balances.branch_id')
                    ->whereColumn('d.item_id', 'stock_balances.item_id')
                    ->where('d.summary_date', $today);
            })
            ->orderBy('item_id')
            ->get(['id']);

        foreach ($stale as $row) {
            DB::transaction(function () use ($row) {
                $balance = StockBalance::withoutGlobalScopes()->lockForUpdate()->find($row->id);
                $this->ensureForBalance($balance);
            });
        }
    }

    private function fillGap(DailyStockSummary $last, \Carbon\CarbonImmutable $today): void
    {
        $rows = [];
        $opening = $last->closing_qty;
        $now = now();

        for ($date = $last->summary_date->toImmutable()->addDay(); $date->lte($today); $date = $date->addDay()) {
            $rows[] = [
                'branch_id' => $last->branch_id,
                'item_id' => $last->item_id,
                'summary_date' => $date->toDateString(),
                'opening_qty' => $opening,
                'opening_source' => 'carried',
                'closing_qty' => $opening,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            DailyStockSummary::withoutGlobalScopes()->insert($chunk);
        }
    }
}
