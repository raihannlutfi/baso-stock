<?php

namespace App\Http\Controllers;

use App\Http\Requests\EditTransactionChangeRequest;
use App\Models\Item;
use App\Models\StockBalance;
use App\Models\StockTransaction;
use App\Models\TransactionRequest;
use App\Services\TransactionRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TransactionRequestController extends Controller
{
    public function __construct(private readonly TransactionRequestService $service) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $status = $request->validate(['status' => ['nullable', 'in:pending,approved,rejected,all']])['status']
            ?? ($user->isOwner() ? TransactionRequest::STATUS_PENDING : 'all');

        $requests = TransactionRequest::query()
            ->with('branch', 'requester', 'reviewer', 'transaction')
            ->when($user->isPic(), fn ($q) => $q->where('requested_by', $user->id))
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest('id')
            ->paginate(config('stock.per_page'))
            ->withQueryString();

        return view('requests.index', ['requests' => $requests, 'status' => $status]);
    }

    public function show(Request $request, TransactionRequest $transactionRequest): View
    {
        $user = $request->user();
        if ($user->isPic() && $transactionRequest->requested_by !== $user->id) {
            abort(403);
        }

        $transactionRequest->load('branch', 'requester', 'reviewer', 'transaction.items.item.unit');

        $proposedItems = collect();
        if ($transactionRequest->action === TransactionRequest::ACTION_EDIT) {
            $ids = collect($transactionRequest->payload['items'] ?? [])->pluck('item_id')->all();
            $itemMap = Item::with('unit')->whereIn('id', $ids)->get()->keyBy('id');
            $proposedItems = collect($transactionRequest->payload['items'] ?? [])->map(fn ($row) => [
                'item' => $itemMap->get($row['item_id']),
                'quantity' => $row['quantity'],
            ]);
        }

        return view('requests.show', [
            'req' => $transactionRequest,
            'proposedItems' => $proposedItems,
        ]);
    }

    public function createEdit(StockTransaction $transaction): View
    {
        Gate::authorize('request-transaction-change');
        $transaction->load('items.item.unit');

        $options = StockBalance::with('item.unit')
            ->where('branch_id', $transaction->branch_id)->where('is_active', true)
            ->whereHas('item', fn ($q) => $q->where('is_active', true))
            ->get()
            ->sortBy(fn ($b) => $b->item->name)
            ->map(fn ($b) => [
                'id' => $b->item_id, 'name' => $b->item->name, 'unit' => $b->item->unit->abbreviation,
                'decimal' => $b->item->allow_decimal, 'stock' => (string) $b->quantity,
            ])->values();

        $initialLines = $transaction->items->map(fn ($line) => [
            'item_id' => $line->item_id,
            'quantity' => (float) $line->quantity,
        ])->values()->all();

        return view('requests.edit-form', [
            'transaction' => $transaction,
            'options' => $options,
            'initialLines' => $initialLines,
        ]);
    }

    public function storeEdit(EditTransactionChangeRequest $request, StockTransaction $transaction): RedirectResponse
    {
        $validated = $request->validated();

        $this->service->submitEdit($request->user(), $transaction, [
            'counterparty_name' => $validated['counterparty_name'],
            'receiver_name' => $validated['receiver_name'],
            'notes' => $validated['notes'] ?? null,
            'items' => $validated['items'],
        ], $validated['reason']);

        return redirect()->route('transactions.show', $transaction)
            ->with('success', 'Permintaan edit dikirim ke Owner untuk persetujuan.');
    }

    public function storeDelete(Request $request, StockTransaction $transaction): RedirectResponse
    {
        Gate::authorize('request-transaction-change');
        $validated = $request->validate(
            ['reason' => ['required', 'string', 'min:5', 'max:500']],
            ['reason.min' => 'Alasan minimal 5 karakter.'],
            ['reason' => 'alasan'],
        );

        $this->service->submitDelete($request->user(), $transaction, $validated['reason']);

        return redirect()->route('transactions.show', $transaction)
            ->with('success', 'Permintaan hapus dikirim ke Owner untuk persetujuan.');
    }

    public function approve(Request $request, TransactionRequest $transactionRequest): RedirectResponse
    {
        Gate::authorize('review-transaction-requests');
        $validated = $request->validate(['review_notes' => ['nullable', 'string', 'max:500']]);

        $this->service->approve($request->user(), $transactionRequest, $validated['review_notes'] ?? null);

        return redirect()->route('requests.show', $transactionRequest)
            ->with('success', 'Permintaan disetujui dan data stok telah diperbarui.');
    }

    public function reject(Request $request, TransactionRequest $transactionRequest): RedirectResponse
    {
        Gate::authorize('review-transaction-requests');
        $validated = $request->validate(
            ['reason' => ['required', 'string', 'min:5', 'max:500']],
            ['reason.min' => 'Alasan penolakan minimal 5 karakter.'],
            ['reason' => 'alasan'],
        );

        $this->service->reject($request->user(), $transactionRequest, $validated['reason']);

        return redirect()->route('requests.show', $transactionRequest)
            ->with('success', 'Permintaan ditolak.');
    }
}
