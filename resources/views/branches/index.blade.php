<x-layouts.app title="Cabang">
    <x-page-header title="Cabang">
        <x-slot:actions>
            <a href="{{ route('branches.create') }}" class="btn-primary"><x-icon name="plus" /> Tambah cabang</a>
        </x-slot:actions>
    </x-page-header>

    <div class="table-wrap">
        <table class="rtable">
            <thead><tr><th>Kode</th><th>Nama</th><th>Alamat</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @foreach ($branches as $branch)
                    <tr>
                        <td data-label="Kode" class="font-mono">{{ $branch->code }}</td>
                        <td data-label="Nama" class="font-medium">{{ $branch->name }}</td>
                        <td data-label="Alamat">{{ $branch->address ?: '-' }}</td>
                        <td data-label="Status"><span class="{{ $branch->is_active ? 'tag-in' : 'tag-neutral' }}">{{ $branch->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td data-label="" class="md:text-right"><a href="{{ route('branches.edit', $branch) }}" class="btn-secondary btn-sm"><x-icon name="pencil" class="size-4" /> Ubah</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <h2 class="mb-2 mt-8 text-lg font-semibold">Stok antarcabang</h2>
    @if ($comparison->isEmpty())
        <x-empty title="Belum ada stok di cabang mana pun" />
    @else
        <div class="table-wrap">
            <table class="rtable">
                <thead><tr><th>Barang</th>@foreach ($branches as $b)<th class="num">{{ $b->code }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach ($comparison as $item => $rows)
                        <tr>
                            <td data-label="Barang" class="font-medium">{{ $item }} <span class="text-gray-600">({{ $rows->first()->unit }})</span></td>
                            @foreach ($branches as $b)
                                <td data-label="{{ $b->code }}" class="num">{{ ($r = $rows->firstWhere('branch_id', $b->id)) ? qty($r->quantity) : '-' }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layouts.app>
