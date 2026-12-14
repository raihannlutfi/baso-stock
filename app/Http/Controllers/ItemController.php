<?php

namespace App\Http\Controllers;

use App\Http\Requests\ItemRequest;
use App\Models\Category;
use App\Models\Distributor;
use App\Models\Item;
use App\Models\OpeningStock;
use App\Models\StockBalance;
use App\Models\Unit;
use App\Services\ActivityLogger;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ItemController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);

        $showDistributor = $request->user()->isOwner();

        $items = Item::query()
            ->with($showDistributor ? ['category', 'unit', 'distributor'] : ['category', 'unit'])
            ->when($filters['q'] ?? null, fn ($q, $text) => $q->where('name', 'like', "%{$text}%"))
            ->when($filters['category_id'] ?? null, fn ($q, $id) => $q->where('category_id', $id))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('is_active', $s === 'active'))
            ->orderBy('name')
            ->paginate(config('stock.per_page'))
            ->withQueryString();

        $branchId = BranchContext::currentId();
        $balances = StockBalance::whereIn('item_id', $items->pluck('id'))->get()->groupBy('item_id');
        $unconfirmed = OpeningStock::query()
            ->where('source', 'default')
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('stock_adjustments as a')
                ->whereColumn('a.branch_id', 'opening_stocks.branch_id')
                ->whereColumn('a.item_id', 'opening_stocks.item_id')
                ->where('a.kind', 'opening_correction'))
            ->whereIn('item_id', $items->pluck('id'))
            ->pluck('item_id')->flip();

        return view('items.index', [
            'items' => $items, 'balances' => $balances, 'unconfirmed' => $unconfirmed, 'filters' => $filters,
            'categories' => Category::orderBy('name')->get(), 'branchId' => $branchId, 'showDistributor' => $showDistributor,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('manage-items');

        return view('items.form', ['item' => new Item(['allow_decimal' => false]), ...$this->formOptions()]);
    }

    public function store(ItemRequest $request): RedirectResponse
    {
        $item = Item::create([...$request->validated(), 'created_by' => $request->user()->id, 'updated_by' => $request->user()->id]);

        ActivityLogger::record('item.update', "Menambah barang {$item->name}.", $item, ['new' => $item->only(['name', 'category_id', 'unit_id', 'allow_decimal'])]);

        return redirect()->route('items.branch.edit', $item)->with('success', 'Barang ditambahkan. Aktifkan di cabang agar bisa dipakai transaksi.');
    }

    public function edit(Item $item): View
    {
        Gate::authorize('manage-items');

        return view('items.form', ['item' => $item, 'unitLocked' => $item->hasMovements(), ...$this->formOptions($item)]);
    }

    public function update(ItemRequest $request, Item $item): RedirectResponse
    {
        $old = $item->only(['name', 'category_id', 'unit_id', 'distributor_id', 'allow_decimal']);
        $item->update([...$request->validated(), 'updated_by' => $request->user()->id]);

        ActivityLogger::record('item.update', "Mengubah barang {$item->name}.", $item, ['old' => $old, 'new' => $item->only(array_keys($old))]);

        return redirect()->route('items.index')->with('success', 'Barang diperbarui.');
    }

    public function toggle(Item $item): RedirectResponse
    {
        Gate::authorize('manage-items');

        $item->update(['is_active' => ! $item->is_active, 'updated_by' => auth()->id()]);

        ActivityLogger::record('item.update', ($item->is_active ? 'Mengaktifkan' : 'Menonaktifkan')." barang {$item->name}.", $item, ['is_active' => $item->is_active]);

        return back()->with('success', $item->is_active ? 'Barang diaktifkan.' : 'Barang dinonaktifkan.');
    }

    private function formOptions(?Item $item = null): array
    {
        $isOwner = auth()->user()?->isOwner() ?? false;

        return [
            'categories' => Category::orderBy('name')->get(),
            'units' => Unit::orderBy('name')->get(),
            'distributors' => $isOwner
                ? Distributor::query()
                    ->where('is_active', true)
                    ->when($item?->distributor_id, fn ($q, $id) => $q->orWhere('id', $id))
                    ->orderBy('name')->get()
                : collect(),
            'showDistributor' => $isOwner,
            'unitLocked' => false,
        ];
    }
}
