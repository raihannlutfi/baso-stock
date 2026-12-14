<x-layouts.app title="Laporan mutasi">
    <x-page-header title="Laporan mutasi stok" subtitle="Ringkasan stok awal, masuk, keluar, dan stok akhir per periode.">
        @if ($canExport)
            <x-slot:actions>
                <a href="{{ route('reports.mutation.download', $filters) }}" class="btn-secondary"><x-icon name="download" /> Unduh PDF</a>
            </x-slot:actions>
        @endif
    </x-page-header>

    <form method="GET" class="card card-body mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        <x-field label="Dari tanggal" name="from"><input id="from" type="date" name="from" value="{{ $filters['from'] }}" class="input"></x-field>
        <x-field label="Sampai tanggal" name="to"><input id="to" type="date" name="to" value="{{ $filters['to'] }}" class="input"></x-field>
        <x-field label="Jenis pergerakan" name="type">
            <select id="type" name="type" class="input">
                <option value="">Semua</option>
                <option value="in" @selected(($filters['type'] ?? '') === 'in')>Ada barang masuk</option>
                <option value="out" @selected(($filters['type'] ?? '') === 'out')>Ada barang keluar</option>
                <option value="adjustment" @selected(($filters['type'] ?? '') === 'adjustment')>Ada penyesuaian</option>
            </select>
        </x-field>
        <x-field label="Barang" name="item_id">
            <select id="item_id" name="item_id" class="input">
                <option value="">Semua barang</option>
                @foreach ($items as $item)
                    <option value="{{ $item->id }}" @selected(($filters['item_id'] ?? null) == $item->id)>{{ $item->name }}</option>
                @endforeach
            </select>
        </x-field>
        <x-field label="Kategori" name="category_id">
            <select id="category_id" name="category_id" class="input">
                <option value="">Semua kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(($filters['category_id'] ?? null) == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </x-field>
        <x-field label="PIC penginput" name="pic_id" hint="Bila dipilih, hanya masuk/keluar oleh PIC itu yang dihitung.">
            <select id="pic_id" name="pic_id" class="input">
                <option value="">Semua PIC</option>
                @foreach ($pics as $pic)
                    <option value="{{ $pic->id }}" @selected(($filters['pic_id'] ?? null) == $pic->id)>{{ $pic->name }}</option>
                @endforeach
            </select>
        </x-field>
        <div class="sm:col-span-2 lg:col-span-3"><button class="btn-primary"><x-icon name="search" /> Terapkan</button></div>
    </form>

    @if ($rows->isEmpty())
        <x-empty title="Tidak ada mutasi" text="Tidak ada data pada periode atau filter ini." />
    @else
        @include('reports.partials.mutation-table', ['rows' => $rows, 'showBranch' => $showBranch])
        {{ $rows->links() }}
    @endif
</x-layouts.app>
