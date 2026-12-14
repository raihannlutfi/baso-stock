<section class="card">
    <h2 class="border-b border-gray-200 px-4 py-3 font-semibold">Stok di bawah atau sama dengan minimum</h2>
    @forelse ($lowStock as $balance)
        <a href="{{ route('items.index', ['q' => $balance->item->name]) }}" class="flex items-center justify-between gap-3 border-t border-gray-100 px-4 py-3 text-sm first:border-t-0 hover:bg-gray-50">
            <span class="min-w-0 truncate">{{ $balance->item->name }}</span>
            <span class="shrink-0 tabular-nums text-red-700">{{ qty($balance->quantity) }} {{ $balance->item->unit->abbreviation }}
                <span class="text-gray-600">/ min {{ qty($balance->min_stock) }}</span></span>
        </a>
    @empty
        <p class="px-4 py-6 text-sm text-gray-600">Semua barang di atas stok minimum.</p>
    @endforelse
</section>
