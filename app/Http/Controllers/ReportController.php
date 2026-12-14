<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Item;
use App\Models\StockTransaction;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\DailyReportService;
use App\Services\ReportService;
use App\Support\BranchContext;
use App\Support\BusinessDay;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReportController extends Controller
{
    private const SCREEN_MAX_DAYS = 93;

    public function __construct(private readonly ReportService $reports, private readonly DailyReportService $daily) {}

    public function daily(Request $request): View
    {
        $date = $this->dateFrom($request);
        $branchId = BranchContext::currentId();

        return view('reports.daily', [
            'date' => $date,
            'branch' => $branchId ? Branch::find($branchId) : null,
            'report' => $this->daily->build($branchId, $date),
            'canExport' => Gate::allows('export-reports'),
            'showBranch' => $branchId === null,
        ]);
    }

    public function dailyDownload(Request $request): Response
    {
        $date = $this->dateFrom($request);
        $branchId = BranchContext::currentId();
        $isPic = $request->user()->isPic();
        $report = $this->daily->build($branchId, $date);

        if ($isPic) {
            $report['rows'] = $report['rows']
                ->filter(fn ($row) => $row['lines']->isNotEmpty())
                ->map(fn ($row) => [...$row, 'adjustments' => collect()])
                ->values();
        }

        ActivityLogger::record('report.export', "Mengunduh Laporan Harian Stok {$date->toDateString()}.");

        return $this->pdf('reports.pdf.daily', [
            'report' => $report,
            'branch' => $branchId ? Branch::find($branchId) : null,
            'date' => $date,
            'showBranch' => $branchId === null,
            'picOnly' => $isPic,
        ], "laporan-harian-stok-{$date->toDateString()}.pdf", 'portrait');
    }

    public function stock(Request $request): View
    {
        $filters = $request->validate(['category_id' => ['nullable', 'integer'], 'q' => ['nullable', 'string', 'max:100']]);

        return view('reports.stock', [
            'balances' => $this->reports->stockReport($filters)->paginate(config('stock.per_page'))->withQueryString(),
            'filters' => $filters, 'categories' => Category::orderBy('name')->get(),
            'canExport' => Gate::allows('export-reports'), 'showBranch' => BranchContext::currentId() === null,
        ]);
    }

    public function stockDownload(Request $request): Response
    {
        $filters = $request->validate(['category_id' => ['nullable', 'integer'], 'q' => ['nullable', 'string', 'max:100']]);
        $isPic = $request->user()->isPic();
        $query = $this->reports->stockReport($filters);
        $todayTransactions = collect();

        if ($isPic) {
            $today = BusinessDay::today();
            $todayTransactions = StockTransaction::query()
                ->with('items.item', 'items.movements', 'recorder')
                ->whereBetween('transacted_at', [$today->startOfDay(), $today->endOfDay()])
                ->orderBy('transacted_at')->orderBy('id')
                ->get();

            $involvedIds = $todayTransactions->flatMap(fn ($t) => $t->items->pluck('item_id'))->unique()->values();
            $query->whereIn('stock_balances.item_id', $involvedIds->isEmpty() ? [-1] : $involvedIds);
        }

        ActivityLogger::record('report.export', 'Mengunduh laporan stok akhir.');

        return $this->pdf('reports.pdf.stock', [
            'balances' => $query->get(),
            'generatedAt' => BusinessDay::now(),
            'showBranch' => BranchContext::currentId() === null,
            'picOnly' => $isPic,
            'todayTransactions' => $todayTransactions,
        ], 'laporan-stok-akhir-'.BusinessDay::today()->toDateString().'.pdf', 'portrait');
    }

    public function mutation(Request $request): View
    {
        $filters = $this->mutationFilters($request, self::SCREEN_MAX_DAYS);
        $rows = $this->reports->mutationReport($filters);
        $page = LengthAwarePaginator::resolveCurrentPage();
        $perPage = config('stock.per_page');

        return view('reports.mutation', [
            'rows' => new LengthAwarePaginator($rows->forPage($page, $perPage)->values(), $rows->count(), $perPage, $page, [
                'path' => $request->url(), 'query' => $request->query(),
            ]),
            'filters' => $filters, 'categories' => Category::orderBy('name')->get(),
            'items' => Item::orderBy('name')->get(['id', 'name']),
            'pics' => User::where('role', User::ROLE_PIC)
                ->when(BranchContext::currentId(), fn ($q, $id) => $q->where('branch_id', $id))->orderBy('name')->get(['id', 'name']),
            'canExport' => Gate::allows('export-reports'), 'showBranch' => BranchContext::currentId() === null,
        ]);
    }

    public function mutationDownload(Request $request): Response
    {
        $filters = $this->mutationFilters($request, config('stock.max_export_days'));
        ActivityLogger::record('report.export', "Mengunduh laporan mutasi {$filters['from']} s.d. {$filters['to']}.");

        return $this->pdf('reports.pdf.mutation', [
            'rows' => $this->reports->mutationReport($filters), 'filters' => $filters,
            'showBranch' => BranchContext::currentId() === null,
        ], "laporan-mutasi-{$filters['from']}-{$filters['to']}.pdf", 'landscape');
    }

    private function dateFrom(Request $request): CarbonImmutable
    {
        $validated = $request->validate(['date' => ['nullable', 'date', 'before_or_equal:today']]);

        return isset($validated['date'])
            ? CarbonImmutable::parse($validated['date'], config('app.timezone'))->startOfDay()
            : BusinessDay::today();
    }

    private function mutationFilters(Request $request, int $maxDays): array
    {
        $today = BusinessDay::today();

        $request->merge([
            'from' => $request->input('from', $today->startOfMonth()->toDateString()),
            'to' => $request->input('to', $today->toDateString()),
        ]);

        $filters = $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from', 'before_or_equal:today'],
            'item_id' => ['nullable', 'integer'], 'category_id' => ['nullable', 'integer'],
            'type' => ['nullable', 'in:in,out,adjustment'], 'pic_id' => ['nullable', 'integer'],
        ]);

        $days = CarbonImmutable::parse($filters['from'])->diffInDays(CarbonImmutable::parse($filters['to'])) + 1;
        abort_if($days > $maxDays, 422, "Rentang tanggal maksimum {$maxDays} hari.");

        return $filters;
    }

    private function pdf(string $view, array $data, string $filename, string $orientation): Response
    {
        // Dibuat di memori dan langsung dikirim; container Vercel tidak menyimpan berkas.
        return Pdf::loadView($view, $data)->setPaper('a4', $orientation)->download($filename);
    }
}
