<?php

namespace App\Http\Controllers;

use App\Http\Requests\StockCorrectionRequest;
use App\Models\StockBalance;
use App\Services\StockService;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Penyesuaian stok dan set stok awal hari: dua alur koreksi yang selalu memakai alasan wajib. */
class StockCorrectionController extends Controller
{
    public function adjustment(): View
    {
        return view('stock.adjustment', ['balances' => $this->balances(), 'mode' => 'adjustment']);
    }

    public function storeAdjustment(StockCorrectionRequest $request, StockService $stock): RedirectResponse
    {
        $stock->adjust(
            $request->user(), BranchContext::requireId(), (int) $request->validated('item_id'),
            $request->validated('quantity'), $request->validated('reason'),
        );

        return redirect()->route('stock.adjustment.create')->with('success', 'Penyesuaian stok tersimpan.');
    }

    public function opening(): View
    {
        return view('stock.adjustment', ['balances' => $this->balances(), 'mode' => 'opening']);
    }

    public function storeOpening(StockCorrectionRequest $request, StockService $stock): RedirectResponse
    {
        $stock->setOpeningForToday(
            $request->user(), BranchContext::requireId(), (int) $request->validated('item_id'),
            $request->validated('quantity'), $request->validated('reason'),
        );

        return redirect()->route('stock.opening.create')->with('success', 'Stok awal hari ini diperbarui.');
    }

    private function balances()
    {
        Gate::authorize('manage-stock');
        $branchId = BranchContext::requireId();

        return StockBalance::with('item.unit')
            ->where('branch_id', $branchId)->where('is_active', true)
            ->get()->sortBy(fn ($b) => $b->item->name)->values();
    }
}
