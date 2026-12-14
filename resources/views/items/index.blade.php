<x-layouts.app title="Barang">
    <x-page-header title="Barang" subtitle="Katalog barang dan stok di cabang aktif.">
        @can('manage-items')
            <x-slot:actions>
                <a href="{{ route('items.create') }}" class="btn-primary"><x-icon name="plus" /> Tambah barang</a>
            </x-slot:actions>
        @endcan
    </x-page-header>

    <form method="GET" class="mb-4 grid gap-3 sm:grid-cols-[1fr_12rem_10rem_auto]">
        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama barang" aria-label="Cari nama barang" class="input">
        <select name="category_id" class="input" aria-label="Kategori">
            <option value="">Semua kategori</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(($filters['category_id'] ?? null) == $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        <select name="status" class="input" aria-label="Status">
            <option value="">Semua status</option>
            <option value="active" @selected(($filters['status'] ?? '') === 'active')>Aktif</option>
            <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Nonaktif</option>
        </select>
        <button class="btn-secondary"><x-icon name="search" /> Cari</button>
    </form>

    @if ($items->isEmpty())
        <x-empty title="Barang tidak ditemukan" text="Ubah kata kunci atau filter, atau tambahkan barang baru." />
    @else
        <div class="table-wrap">
            <table class="rtable">
                <thead>
                    <tr>
                        <th>Barang</th><th>Kategori</th>@if ($showDistributor)<th>Distributor</th>@endif<th class="num">Stok</th><th class="num">Minimum</th><th>Status</th><th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $item)
                        @php
                            $rows = $balances->get($item->id, collect());
                            $balance = $branchId ? $rows->first() : null;
                            $total = $branchId ? $balance?->quantity : ($rows->isNotEmpty() ? $rows->sum(fn ($b) => \App\Support\Decimal::toUnits($b->quantity)) / 1000 : null);
                        @endphp
                        <tr>
                            <td data-label="Barang" class="font-medium">
                                {{ $item->name }}
                                @if ($unconfirmed->has($item->id))
                                    <span class="tag-warn ml-1" title="Stok awal memakai angka bawaan sistem">Stok awal bawaan, belum dikonfirmasi</span>
                                @endif
                            </td>
                            <td data-label="Kategori">{{ $item->category->name }}</td>
                            @if ($showDistributor)
                                <td data-label="Distributor">
                                    @if ($item->distributor)
                                        <a href="{{ route('distributors.show', $item->distributor) }}" class="font-medium text-red-700 underline">{{ $item->distributor->name }}</a>
                                    @else
                                        <span class="text-gray-600">-</span>
                                    @endif
                                </td>
                            @endif
                            <td data-label="Stok" class="num">
                                @if ($total !== null)
                                    <span class="{{ $balance?->isLow() ? 'font-semibold text-red-700' : '' }}">{{ qty($total) }} {{ $item->unit->abbreviation }}</span>
                                @else
                                    <span class="text-gray-600">Belum aktif di cabang</span>
                                @endif
                            </td>
                            <td data-label="Minimum" class="num">{{ $balance ? qty($balance->min_stock).' '.$item->unit->abbreviation : '-' }}</td>
                            <td data-label="Status">
                                <span class="{{ $item->is_active ? 'tag-in' : 'tag-neutral' }}">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            </td>
                            <td data-label="" class="md:text-right">
                                @can('manage-items')
                                    <div class="flex flex-wrap justify-end gap-2">
                                        <a href="{{ route('items.edit', $item) }}" class="btn-secondary btn-sm"><x-icon name="pencil" class="size-4" /> Ubah</a>
                                        @if ($branchId)
                                            <a href="{{ route('items.branch.edit', $item) }}" class="btn-secondary btn-sm">{{ $balance ? 'Atur cabang' : 'Aktifkan di cabang' }}</a>
                                        @endif
                                    </div>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $items->links() }}
    @endif
</x-layouts.app>
