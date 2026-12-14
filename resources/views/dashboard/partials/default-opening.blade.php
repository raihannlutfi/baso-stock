<section class="card">
    <h2 class="border-b border-gray-200 px-4 py-3 font-semibold">Stok awal bawaan, belum dikonfirmasi</h2>
    @forelse ($defaultOpening as $opening)
        <div class="flex items-center justify-between gap-3 border-t border-gray-100 px-4 py-3 text-sm first:border-t-0">
            <span class="min-w-0 truncate">{{ $opening->item->name }}</span>
            <span class="shrink-0 tabular-nums text-amber-900">{{ qty($opening->quantity) }} {{ $opening->item->unit->abbreviation }}</span>
        </div>
    @empty
        <p class="px-4 py-6 text-sm text-gray-600">Semua stok awal sudah dikonfirmasi.</p>
    @endforelse
    @if ($defaultOpening->isNotEmpty())
        <p class="border-t border-gray-100 px-4 py-3 text-sm text-gray-700">
            Angka ini bawaan sistem, bukan hasil hitung fisik.
            <a href="{{ route('stock.opening.create') }}" class="font-medium text-red-700 underline">Set stok awal</a>
        </p>
    @endif
</section>
