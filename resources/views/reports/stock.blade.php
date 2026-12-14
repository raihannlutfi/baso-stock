<x-layouts.app title="Laporan stok akhir">
    <x-page-header title="Laporan stok akhir" subtitle="Posisi stok terkini per barang.">
        @if ($canExport)
            <x-slot:actions>
                <a href="{{ route('reports.stock.download', $filters) }}" class="btn-secondary"><x-icon name="download" /> Unduh PDF</a>
            </x-slot:actions>
        @endif
    </x-page-header>

    <form method="GET" class="mb-4 grid gap-3 sm:grid-cols-[1fr_12rem_auto]">
        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama barang" aria-label="Cari nama barang" class="input">
        <select name="category_id" class="input" aria-label="Kategori">
            <option value="">Semua kategori</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(($filters['category_id'] ?? null) == $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        <button class="btn-secondary"><x-icon name="search" /> Cari</button>
    </form>

    @if ($balances->isEmpty())
        <x-empty title="Tidak ada data stok" />
    @else
        <div class="table-wrap">
            <table class="rtable">
                <thead><tr>@if ($showBranch)<th>Cabang</th>@endif<th>Barang</th><th>Kategori</th><th>Satuan</th><th class="num">Stok akhir</th><th class="num">Minimum</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach ($balances as $b)
                        <tr>
                            @if ($showBranch)<td data-label="Cabang">{{ $b->branch->name }}</td>@endif
                            <td data-label="Barang" class="font-medium">{{ $b->item->name }}</td>
                            <td data-label="Kategori">{{ $b->item->category->name }}</td>
                            <td data-label="Satuan">{{ $b->item->unit->abbreviation }}</td>
                            <td data-label="Stok akhir" class="num font-medium">{{ qty($b->quantity) }}</td>
                            <td data-label="Minimum" class="num">{{ qty($b->min_stock) }}</td>
                            <td data-label="Status">
                                @if (! $b->is_active) <span class="tag-neutral">Nonaktif</span>
                                @elseif ($b->isLow()) <span class="tag-out">Di bawah minimum</span>
                                @else <span class="tag-in">Aman</span> @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $balances->links() }}
    @endif
</x-layouts.app>
