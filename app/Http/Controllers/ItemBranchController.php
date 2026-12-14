<?php

namespace App\Http\Controllers;

use App\Http\Requests\ItemBranchRequest;
use App\Models\Item;
use App\Models\StockBalance;
use App\Services\ItemActivationService;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ItemBranchController extends Controller
{
    public function edit(Item $item): View
    {
        Gate::authorize('manage-items');

        $branchId = BranchContext::requireId();

        return view('items.branch', [
            'item' => $item->load('unit', 'category'),
            'balance' => StockBalance::where('branch_id', $branchId)->where('item_id', $item->id)->first(),
            'branch' => BranchContext::current(),
            'defaultOpening' => config('stock.default_opening'),
            'canSetOpening' => Gate::allows('manage-stock'),
        ]);
    }

    public function store(ItemBranchRequest $request, Item $item, ItemActivationService $activation): RedirectResponse
    {
        $opening = Gate::allows('manage-stock') ? $request->validated('opening_quantity') : null;

        $activation->activate($request->user(), BranchContext::requireId(), $item, $opening, $request->validated('min_stock'));

        return redirect()->route('items.index')->with('success', 'Barang diaktifkan di cabang.');
    }

    public function update(ItemBranchRequest $request, Item $item, ItemActivationService $activation): RedirectResponse
    {
        $activation->updateBranchSettings(
            $request->user(), BranchContext::requireId(), $item,
            $request->validated('min_stock'), (bool) $request->validated('is_active'),
        );

        return redirect()->route('items.index')->with('success', 'Pengaturan cabang disimpan.');
    }
}
