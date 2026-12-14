<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\DailyStockSummary;
use App\Models\StockBalance;
use App\Support\BranchContext;
use App\Support\Decimal;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public function __construct(private readonly DailySummaryService $summaries) {}

    /** @param array{category_id?: ?int, q?: ?string} $filters */
    public function stockReport(array $filters): Builder
    {
        $this->summaries->ensureForBranch(BranchContext::currentId());

        return StockBalance::query()
            ->with('item.unit', 'item.category', 'branch')
            ->whereHas('item', function ($q) use ($filters) {
                $q->when($filters['category_id'] ?? null, fn ($q, $id) => $q->where('category_id', $id))
                    ->when($filters['q'] ?? null, fn ($q, $text) => $q->where('name', 'like', "%{$text}%"));
            })
            ->orderBy('branch_id')
            ->orderBy(\App\Models\Item::select('name')->whereColumn('items.id', 'stock_balances.item_id'));
    }

    /**
     * Laporan mutasi dari ringkasan harian. Bila PIC difilter, angka dihitung dari transaksi PIC itu
     * (ringkasan harian tidak menyimpan pelaku), sehingga stok awal/akhir dan penyesuaian tidak tersedia.
     *
     * @param  array{from: string, to: string, item_id?: ?int, category_id?: ?int, type?: ?string, pic_id?: ?int}  $filters
     * @return Collection<int, array<string, mixed>>
     */
    public function mutationReport(array $filters): Collection
    {
        $this->summaries->ensureForBranch(BranchContext::currentId());

        return ($filters['pic_id'] ?? null)
            ? $this->mutationByPic($filters)
            : $this->mutationFromSummaries($filters);
    }

    private function mutationFromSummaries(array $filters): Collection
    {
        $rows = DailyStockSummary::query()
            ->with('item.unit', 'item.category')
            ->whereBetween('summary_date', [$filters['from'], $filters['to']])
            ->when($filters['item_id'] ?? null, fn ($q, $id) => $q->where('item_id', $id))
            ->when($filters['category_id'] ?? null, fn ($q, $id) => $q->whereHas('item', fn ($q) => $q->where('category_id', $id)))
            ->orderBy('summary_date')
            ->get();

        $branches = Branch::pluck('name', 'id');

        return $rows->groupBy(fn ($r) => $r->branch_id.'|'.$r->item_id)
            ->map(function (Collection $days) use ($branches) {
                $first = $days->first();
                $last = $days->last();
                $sum = fn (string $col) => Decimal::fromUnits($days->sum(fn ($d) => Decimal::toUnits($d->$col)));

                return [
                    'branch' => $branches[$first->branch_id] ?? '-',
                    'category' => $first->item->category->name,
                    'item' => $first->item->name,
                    'unit' => $first->item->unit->abbreviation,
                    'opening' => (string) $first->opening_qty,
                    'total_in' => $sum('total_in'), 'count_in' => $days->sum('count_in'),
                    'total_out' => $sum('total_out'), 'count_out' => $days->sum('count_out'),
                    'adjustment' => $sum('total_adjustment'), 'count_adjustment' => $days->sum('count_adjustment'),
                    'closing' => (string) $last->closing_qty,
                ];
            })
            ->filter(fn ($row) => match ($filters['type'] ?? null) {
                'in' => $row['count_in'] > 0,
                'out' => $row['count_out'] > 0,
                'adjustment' => $row['count_adjustment'] > 0,
                default => true,
            })
            ->sortBy(fn ($row) => $row['branch'].$row['category'].$row['item'])
            ->values();
    }

    private function mutationByPic(array $filters): Collection
    {
        $from = CarbonImmutable::parse($filters['from'])->startOfDay();
        $to = CarbonImmutable::parse($filters['to'])->endOfDay();
        $branches = Branch::pluck('name', 'id');

        $rows = DB::table('stock_transaction_items as ti')
            ->join('stock_transactions as t', 't.id', '=', 'ti.stock_transaction_id')
            ->join('items as i', 'i.id', '=', 'ti.item_id')
            ->join('categories as c', 'c.id', '=', 'i.category_id')
            ->join('units as u', 'u.id', '=', 'i.unit_id')
            ->where('t.status', 'posted')->where('t.recorded_by', $filters['pic_id'])
            ->whereBetween('t.transacted_at', [$from, $to])
            ->when(BranchContext::currentId(), fn ($q, $id) => $q->where('t.branch_id', $id))
            ->when($filters['item_id'] ?? null, fn ($q, $id) => $q->where('ti.item_id', $id))
            ->when($filters['category_id'] ?? null, fn ($q, $id) => $q->where('i.category_id', $id))
            ->when(in_array($filters['type'] ?? null, ['in', 'out'], true), fn ($q) => $q->where('t.type', $filters['type']))
            ->groupBy('t.branch_id', 'i.id', 'i.name', 'c.name', 'u.abbreviation')
            ->get([
                't.branch_id', 'i.name as item', 'c.name as category', 'u.abbreviation as unit',
                DB::raw("SUM(CASE WHEN t.type = 'in' THEN ti.quantity ELSE 0 END) as total_in"),
                DB::raw("SUM(CASE WHEN t.type = 'in' THEN 1 ELSE 0 END) as count_in"),
                DB::raw("SUM(CASE WHEN t.type = 'out' THEN ti.quantity ELSE 0 END) as total_out"),
                DB::raw("SUM(CASE WHEN t.type = 'out' THEN 1 ELSE 0 END) as count_out"),
            ]);

        return $rows->map(fn ($r) => [
            'branch' => $branches[$r->branch_id] ?? '-', 'category' => $r->category, 'item' => $r->item, 'unit' => $r->unit,
            'opening' => null, 'total_in' => (string) $r->total_in, 'count_in' => (int) $r->count_in,
            'total_out' => (string) $r->total_out, 'count_out' => (int) $r->count_out,
            'adjustment' => null, 'count_adjustment' => null, 'closing' => null,
        ])->sortBy(fn ($row) => $row['branch'].$row['category'].$row['item'])->values();
    }
}
