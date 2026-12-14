<x-layouts.app :title="$distributor->name">
    <x-page-header :title="$distributor->name" subtitle="Detail distributor">
        <x-slot:actions>
            <a href="{{ route('distributors.index') }}" class="btn-secondary">Kembali</a>
            <a href="{{ route('distributors.edit', $distributor) }}" class="btn-primary"><x-icon name="pencil" class="size-4" /> Ubah</a>
        </x-slot:actions>
    </x-page-header>

    <dl class="card card-body grid gap-4 text-sm sm:grid-cols-3">
        <div>
            <dt class="text-gray-600">Lokasi</dt>
            <dd class="mt-0.5 font-medium">{{ $distributor->location ?: '-' }}</dd>
        </div>
        <div>
            <dt class="text-gray-600">Kontak</dt>
            <dd class="mt-0.5 font-medium">{{ $distributor->contact ?: '-' }}</dd>
        </div>
        <div>
            <dt class="text-gray-600">Status</dt>
            <dd class="mt-0.5">
                <span class="{{ $distributor->is_active ? 'tag-in' : 'tag-neutral' }}">{{ $distributor->is_active ? 'Aktif' : 'Nonaktif' }}</span>
            </dd>
        </div>
    </dl>

    <h2 class="mb-2 mt-6 text-lg font-semibold">Barang dari distributor ini</h2>
    @if ($distributor->items->isEmpty())
        <x-empty title="Belum ada barang terhubung" text="Hubungkan barang ke distributor ini melalui menu Ubah barang." />
    @else
        <div class="table-wrap">
            <table class="rtable">
                <thead><tr><th>Barang</th><th>Kategori</th><th>Satuan</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @foreach ($distributor->items as $item)
                        <tr>
                            <td data-label="Barang" class="font-medium">{{ $item->name }}</td>
                            <td data-label="Kategori">{{ $item->category->name }}</td>
                            <td data-label="Satuan">{{ $item->unit->abbreviation }}</td>
                            <td data-label="Status">
                                <span class="{{ $item->is_active ? 'tag-in' : 'tag-neutral' }}">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            </td>
                            <td data-label="" class="md:text-right">
                                <a href="{{ route('items.edit', $item) }}" class="btn-secondary btn-sm"><x-icon name="pencil" class="size-4" /> Ubah</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layouts.app>
