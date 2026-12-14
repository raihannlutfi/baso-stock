<x-layouts.app title="Distributor">
    <x-page-header title="Distributor" subtitle="Daftar pemasok barang (khusus Owner).">
        <x-slot:actions>
            <a href="{{ route('distributors.create') }}" class="btn-primary"><x-icon name="plus" /> Tambah distributor</a>
        </x-slot:actions>
    </x-page-header>

    <form method="GET" class="mb-4 grid gap-3 sm:grid-cols-[1fr_10rem_auto]">
        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama, lokasi, atau kontak" aria-label="Cari distributor" class="input">
        <select name="status" class="input" aria-label="Status">
            <option value="">Semua status</option>
            <option value="active" @selected(($filters['status'] ?? '') === 'active')>Aktif</option>
            <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Nonaktif</option>
        </select>
        <button class="btn-secondary"><x-icon name="search" /> Cari</button>
    </form>

    @if ($distributors->isEmpty())
        <x-empty title="Belum ada distributor" text="Tambahkan distributor agar dapat dihubungkan ke barang." />
    @else
        <div class="table-wrap">
            <table class="rtable">
                <thead>
                    <tr><th>Nama distributor</th><th>Lokasi</th><th>Kontak</th><th class="num">Barang</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($distributors as $distributor)
                        <tr>
                            <td data-label="Nama distributor" class="font-medium">
                                <a href="{{ route('distributors.show', $distributor) }}" class="text-red-700 underline">{{ $distributor->name }}</a>
                            </td>
                            <td data-label="Lokasi">{{ $distributor->location ?: '-' }}</td>
                            <td data-label="Kontak">{{ $distributor->contact ?: '-' }}</td>
                            <td data-label="Barang" class="num">{{ $distributor->items_count }}</td>
                            <td data-label="Status">
                                <span class="{{ $distributor->is_active ? 'tag-in' : 'tag-neutral' }}">{{ $distributor->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            </td>
                            <td data-label="" class="md:text-right">
                                <div class="flex flex-wrap justify-end gap-2">
                                    <a href="{{ route('distributors.show', $distributor) }}" class="btn-secondary btn-sm">Detail</a>
                                    <a href="{{ route('distributors.edit', $distributor) }}" class="btn-secondary btn-sm"><x-icon name="pencil" class="size-4" /> Ubah</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $distributors->links() }}
    @endif
</x-layouts.app>
