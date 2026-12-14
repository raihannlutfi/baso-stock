<?php

namespace App\Services;

use App\Models\DailyStockSummary;
use App\Models\StockAdjustment;
use App\Models\StockTransactionItem;
use App\Support\BusinessDay;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class DailyReportService
{
    public function __construct(private readonly DailySummaryService $summaries) {}

    /**
     * @return array{date: CarbonImmutable, closed: bool, rows: Collection<int, array<string, mixed>>}
     */
    public function build(?int $branchId, CarbonImmutable $date): array
    {
        $this->summaries->ensureForBranch($branchId);

        $summaries = DailyStockSummary::query()
            ->with('item.unit', 'item.category', 'branch')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->where('summary_date', $date->toDateString())
            ->get()
            ->sortBy(fn ($s) => $s->branch->name.'|'.$s->item->category->name.'|'.$s->item->name);

        $start = $date->startOfDay();
        $end = $date->endOfDay();

        $transactionLines = StockTransactionItem::query()
            ->with(['transaction.recorder', 'movements' => fn ($q) => $q->whereIn('movement_type', ['in', 'out'])])
            ->whereHas('transaction', fn ($q) => $q
                ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                ->whereBetween('transacted_at', [$start, $end]))
            ->get()
            ->sortBy(fn ($line) => $line->transaction->transacted_at)
            ->groupBy(fn ($line) => $line->transaction->branch_id.'|'.$line->item_id);

        $adjustments = StockAdjustment::with('actor')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->whereBetween('adjusted_at', [$start, $end])
            ->orderBy('adjusted_at')->get()
            ->groupBy(fn ($adj) => $adj->branch_id.'|'.$adj->item_id);

        return [
            'date' => $date,
            'closed' => BusinessDay::isClosed($date),
            'rows' => $summaries->map(function (DailyStockSummary $s) use ($transactionLines, $adjustments) {
                $key = $s->branch_id.'|'.$s->item_id;

                return [
                    'summary' => $s,
                    'lines' => $transactionLines->get($key, collect()),
                    'adjustments' => $adjustments->get($key, collect()),
                ];
            })->values(),
        ];
    }
}
