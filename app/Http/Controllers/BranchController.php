<?php

namespace App\Http\Controllers;

use App\Http\Requests\BranchRequest;
use App\Models\Branch;
use App\Models\StockBalance;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BranchController extends Controller
{
    public function index(): View
    {
        $branches = Branch::orderBy('name')->get();

        // Perbandingan stok antarcabang (DATABASE.md 7.6), dibatasi pada barang aktif.
        $comparison = StockBalance::withoutGlobalScopes()
            ->join('items', 'items.id', '=', 'stock_balances.item_id')
            ->join('units', 'units.id', '=', 'items.unit_id')
            ->where('stock_balances.is_active', true)->where('items.is_active', true)
            ->orderBy('items.name')
            ->get(['items.name as item', 'units.abbreviation as unit', 'stock_balances.branch_id', 'stock_balances.quantity'])
            ->groupBy('item');

        return view('branches.index', ['branches' => $branches, 'comparison' => $comparison]);
    }

    public function create(): View
    {
        return view('branches.form', ['branch' => new Branch(['is_active' => true]), 'codeLocked' => false]);
    }

    public function store(BranchRequest $request): RedirectResponse
    {
        $branch = Branch::create($request->validated());
        ActivityLogger::record('branch.update', "Menambah cabang {$branch->name}.", $branch, null, $branch->id);

        return redirect()->route('branches.index')->with('success', 'Cabang ditambahkan.');
    }

    public function edit(Branch $branch): View
    {
        return view('branches.form', ['branch' => $branch, 'codeLocked' => $branch->hasTransactions()]);
    }

    public function update(BranchRequest $request, Branch $branch): RedirectResponse
    {
        $old = $branch->only(['code', 'name', 'address', 'is_active']);

        $branch->update($request->validated());

        ActivityLogger::record('branch.update', "Mengubah cabang {$branch->name}.", $branch,
            ['old' => $old, 'new' => $branch->only(array_keys($old))], $branch->id);

        return redirect()->route('branches.index')->with('success', 'Cabang diperbarui.');
    }
}
