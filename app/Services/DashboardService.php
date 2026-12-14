<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\DailyStockSummary;
use App\Models\OpeningStock;
use App\Models\StockAdjustment;
use App\Models\StockBalance;
use App\Models\StockTransaction;
use App\Models\User;
use App\Support\BranchContext;
use App\Support\BusinessDay;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DashboardService
{
    public function __construct(private readonly DailySummaryService $summaries) {}

    public function build(User $user): array
    {
        $branchId = BranchContext::currentId($user);
        $this->summaries->ensureForBranch($branchId);

        $activeBalances = StockBalance::query()
            ->where('is_active', true)
            ->whereHas('item', fn ($q) => $q->where('is_active', true));

        $data = [
            'itemCount' => (clone $activeBalances)->distinct()->count('item_id'),
            'categories' => $this->stockByCategory(),
            'lowStock' => (clone $activeBalances)->with('item.unit')
                ->whereColumn('quantity', '<=', 'min_stock')->orderBy('quantity')->limit(8)->get(),
            'today' => $this->todaySummary(),
            'recentTransactions' => StockTransaction::with('recorder')->withCount('items')
                ->latest('recorded_at')->limit(6)->get(),
            'showAdminSections' => ! $user->isPic(),
        ];

        if (Gate::forUser($user)->allows('manage-stock')) {
            $data['defaultOpening'] = $this->defaultOpeningItems();
            $data['recentCorrections'] = $this->recentCorrections();
        }

        if (! $user->isPic()) {
            $data['monthly'] = $this->monthlyTransactionCounts();
            $data['accountsNeedingAttention'] = $this->accountsNeedingAttention($user);
        }

        return $data;
    }

    /** Satuan berbeda tidak dijumlahkan: dikelompokkan per kategori dan satuan (PRD 12). */
    private function stockByCategory(): Collection
    {
        return StockBalance::query()
            ->join('items', 'items.id', '=', 'stock_balances.item_id')
            ->join('categories', 'categories.id', '=', 'items.category_id')
            ->join('units', 'units.id', '=', 'items.unit_id')
            ->where('stock_balances.is_active', true)->where('items.is_active', true)
            ->groupBy('categories.name', 'units.abbreviation')
            ->orderBy('categories.name')->orderBy('units.abbreviation')
            ->get([
                'categories.name as category', 'units.abbreviation as unit',
                DB::raw('COUNT(*) as item_count'), DB::raw('SUM(stock_balances.quantity) as total'),
            ]);
    }

    private function todaySummary(): array
    {
        $rows = DailyStockSummary::query()
            ->join('items', 'items.id', '=', 'daily_stock_summaries.item_id')
            ->join('units', 'units.id', '=', 'items.unit_id')
            ->where('summary_date', BusinessDay::today()->toDateString())
            ->groupBy('units.abbreviation')
            ->get([
                'units.abbreviation as unit',
                DB::raw('SUM(total_in) as total_in'), DB::raw('SUM(total_out) as total_out'),
                DB::raw('SUM(count_in) as count_in'), DB::raw('SUM(count_out) as count_out'),
            ]);

        return [
            'byUnit' => $rows->filter(fn ($r) => $r->total_in > 0 || $r->total_out > 0)->values(),
            'countIn' => (int) $rows->sum('count_in'),
            'countOut' => (int) $rows->sum('count_out'),
        ];
    }

    private function defaultOpeningItems(): Collection
    {
        return OpeningStock::with('item.unit')
            ->where('source', 'default')
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))->from('stock_adjustments as a')
                    ->whereColumn('a.branch_id', 'opening_stocks.branch_id')
                    ->whereColumn('a.item_id', 'opening_stocks.item_id')
                    ->where('a.kind', 'opening_correction');
            })
            ->limit(20)->get();
    }

    private function recentCorrections(): Collection
    {
        $voids = StockTransaction::query()->where('status', 'void')->latest('voided_at')->limit(5)->get()
            ->map(fn ($t) => ['at' => $t->voided_at, 'text' => "Pembatalan {$t->transaction_no}", 'reason' => $t->void_reason]);

        $adjustments = StockAdjustment::with('item')->where('kind', 'adjustment')->latest('adjusted_at')->limit(5)->get()
            ->map(fn ($a) => ['at' => $a->adjusted_at, 'text' => "Penyesuaian {$a->item->name}", 'reason' => $a->reason]);

        return $voids->concat($adjustments)->sortByDesc('at')->take(6)->values();
    }

    /** @return array<int, array{label: string, in: int, out: int}> */
    private function monthlyTransactionCounts(): array
    {
        $start = BusinessDay::today()->startOfMonth()->subMonths(5);
        $monthExpr = DB::getDriverName() === 'pgsql' ? "to_char(transacted_at, 'YYYY-MM')" : "DATE_FORMAT(transacted_at, '%Y-%m')";

        $counts = StockTransaction::query()
            ->where('status', 'posted')->where('transacted_at', '>=', $start)
            ->groupBy(DB::raw($monthExpr), 'type')
            ->get([DB::raw("$monthExpr as ym"), 'type', DB::raw('COUNT(*) as total')])
            ->groupBy('ym');

        $months = [];
        for ($i = 0; $i < 6; $i++) {
            $month = $start->addMonths($i);
            $group = $counts->get($month->format('Y-m'), collect());
            $months[] = [
                'label' => $month->translatedFormat('M y'),
                'in' => (int) ($group->firstWhere('type', 'in')->total ?? 0),
                'out' => (int) ($group->firstWhere('type', 'out')->total ?? 0),
            ];
        }

        return $months;
    }

    private function accountsNeedingAttention(User $user): Collection
    {
        return User::query()
            ->where('is_active', true)
            ->where(fn ($q) => $q->where('locked_until', '>', now())->orWhere('must_change_password', true))
            ->when(! $user->isOwner(), fn ($q) => $q->where('role', User::ROLE_PIC)
                ->when($user->branch_id, fn ($q) => $q->where('branch_id', $user->branch_id)))
            ->orderBy('name')->limit(8)->get();
    }
}
