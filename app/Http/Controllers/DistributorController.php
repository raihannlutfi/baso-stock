<?php

namespace App\Http\Controllers;

use App\Http\Requests\DistributorRequest;
use App\Models\Distributor;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DistributorController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);

        $distributors = Distributor::query()
            ->withCount('items')
            ->when($filters['q'] ?? null, fn ($q, $text) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$text}%")
                ->orWhere('location', 'like', "%{$text}%")
                ->orWhere('contact', 'like', "%{$text}%")))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('is_active', $s === 'active'))
            ->orderBy('name')
            ->paginate(config('stock.per_page'))
            ->withQueryString();

        return view('distributors.index', ['distributors' => $distributors, 'filters' => $filters]);
    }

    public function create(): View
    {
        return view('distributors.form', ['distributor' => new Distributor(['is_active' => true])]);
    }

    public function store(DistributorRequest $request): RedirectResponse
    {
        $distributor = Distributor::create($request->validated());

        ActivityLogger::record('distributor.update', "Menambah distributor {$distributor->name}.", $distributor);

        return redirect()->route('distributors.index')->with('success', 'Distributor ditambahkan.');
    }

    public function show(Distributor $distributor): View
    {
        $distributor->load(['items' => fn ($q) => $q->with('category', 'unit')->orderBy('name')]);

        return view('distributors.show', ['distributor' => $distributor]);
    }

    public function edit(Distributor $distributor): View
    {
        return view('distributors.form', ['distributor' => $distributor]);
    }

    public function update(DistributorRequest $request, Distributor $distributor): RedirectResponse
    {
        $old = $distributor->only(['name', 'location', 'contact', 'is_active']);
        $distributor->update($request->validated());

        ActivityLogger::record('distributor.update', "Mengubah distributor {$distributor->name}.", $distributor, [
            'old' => $old,
            'new' => $distributor->only(array_keys($old)),
        ]);

        return redirect()->route('distributors.index')->with('success', 'Distributor diperbarui.');
    }
}
