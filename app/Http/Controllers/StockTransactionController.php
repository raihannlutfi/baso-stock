<?php

namespace App\Http\Controllers;

use App\Http\Requests\StockCorrectionRequest;
use App\Http\Requests\TransactionRequest;
use App\Models\Category;
use App\Models\StockBalance;
use App\Models\StockTransaction;
use App\Models\TransactionRequest as TransactionChangeRequest;
use App\Models\User;
use App\Services\StockService;
use App\Support\BranchContext;
use App\Support\BusinessDay;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StockTransactionController extends Controller
{
    /** Riwayat transaksi (NFR-01a). */
    public function index(Request $request): View
    {
        $f = $request->validate([
            'from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from'],
            'item_id' => ['nullable', 'integer'], 'category_id' => ['nullable', 'integer'],
            'type' => ['nullable', 'in:in,out'], 'pic_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:posted,void'],
        ]);

        $transactions = StockTransaction::query()
            ->with('recorder', 'branch', 'items.item', 'items.movements')
            ->when($f['from'] ?? null, fn ($q, $d) => $q->where('transacted_at', '>=', $d.' 00:00:00'))
            ->when($f['to'] ?? null, fn ($q, $d) => $q->where('transacted_at', '<=', $d.' 23:59:59'))
            ->when($f['type'] ?? null, fn ($q, $v) => $q->where('type', $v))
            ->when($f['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($f['pic_id'] ?? null, fn ($q, $v) => $q->where('recorded_by', $v))
            ->when($f['item_id'] ?? null, fn ($q, $v) => $q->whereHas('items', fn ($q) => $q->where('item_id', $v)))
            ->when($f['category_id'] ?? null, fn ($q, $v) => $q->whereHas('items.item', fn ($q) => $q->where('category_id', $v)))
            ->orderByDesc('transacted_at')->orderByDesc('id')
            ->paginate(config('stock.per_page'))->withQueryString();

        return view('transactions.index', [
            'transactions' => $transactions, 'filters' => $f,
            'categories' => Category::orderBy('name')->get(),
            'items' => $this->branchItems(),
            'pics' => User::where('role', User::ROLE_PIC)
                ->when(BranchContext::currentId(), fn ($q, $id) => $q->where('branch_id', $id))->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(string $type): View
    {
        abort_unless(in_array($type, ['in', 'out'], true), 404);
        Gate::authorize('record-transactions');

        $branchId = BranchContext::requireId();

        $options = StockBalance::with('item.unit')
            ->where('branch_id', $branchId)->where('is_active', true)
            ->whereHas('item', fn ($q) => $q->where('is_active', true))
            ->get()
            ->sortBy(fn ($b) => $b->item->name)
            ->map(fn ($b) => [
                'id' => $b->item_id, 'name' => $b->item->name, 'unit' => $b->item->unit->abbreviation,
                'decimal' => $b->item->allow_decimal, 'stock' => (string) $b->quantity,
            ])->values();

        return view('transactions.form', [
            'type' => $type, 'options' => $options, 'now' => BusinessDay::now()->format(TransactionRequest::TIME_FORMAT),
            'today' => BusinessDay::today()->format('Y-m-d'),
        ]);
    }

    public function store(TransactionRequest $request, StockService $stock): RedirectResponse
    {
        $transaction = $stock->post($request->user(), BranchContext::requireId(), [
            ...$request->validated(), 'transacted_at' => $request->transactedAt(),
        ]);

        return redirect()->route('transactions.show', $transaction)->with('success', "Transaksi {$transaction->transaction_no} tersimpan.");
    }

    public function show(StockTransaction $transaction): View
    {
        $transaction->load('recorder', 'voider', 'branch', 'items.item', 'items.movements');

        $pendingRequest = TransactionChangeRequest::query()
            ->where('stock_transaction_id', $transaction->id)
            ->where('status', TransactionChangeRequest::STATUS_PENDING)
            ->first();

        return view('transactions.show', [
            'transaction' => $transaction,
            'pendingRequest' => $pendingRequest,
        ]);
    }

    public function void(StockCorrectionRequest $request, StockTransaction $transaction, StockService $stock): RedirectResponse
    {
        $stock->void($request->user(), $transaction, $request->validated('reason'));

        return redirect()->route('transactions.show', $transaction)->with('success', 'Transaksi dibatalkan.');
    }

    private function branchItems()
    {
        return StockBalance::with('item')->get()->pluck('item')->unique('id')->sortBy('name')->values();
    }
}
