<x-layouts.app :title="$item->exists ? 'Ubah barang' : 'Tambah barang'">
    <x-page-header :title="$item->exists ? 'Ubah barang' : 'Tambah barang'" />

    <form method="POST" action="{{ $item->exists ? route('items.update', $item) : route('items.store') }}" class="card card-body max-w-xl space-y-4" data-once>
        @csrf
        @if ($item->exists) @method('PUT') @endif

        <x-field label="Nama barang" name="name">
            <input id="name" name="name" type="text" required maxlength="150" value="{{ old('name', $item->name) }}" class="input @error('name') input-invalid @enderror">
        </x-field>

        <div class="grid gap-4 sm:grid-cols-2">
            <x-field label="Kategori" name="category_id">
                <select id="category_id" name="category_id" required class="input">
                    <option value="">Pilih kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id', $item->category_id) == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </x-field>
            <x-field label="Satuan" name="unit_id" :hint="$unitLocked ? 'Terkunci karena barang sudah memiliki pergerakan stok.' : null">
                <select id="unit_id" name="unit_id" required class="input" @disabled($unitLocked)>
                    <option value="">Pilih satuan</option>
                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}" @selected(old('unit_id', $item->unit_id) == $unit->id)>{{ $unit->name }} ({{ $unit->abbreviation }})</option>
                    @endforeach
                </select>
                @if ($unitLocked) <input type="hidden" name="unit_id" value="{{ $item->unit_id }}"> @endif
            </x-field>
        </div>

        @if ($showDistributor)
            <x-field label="Distributor" name="distributor_id">
                <select id="distributor_id" name="distributor_id" required class="input @error('distributor_id') input-invalid @enderror">
                    <option value="">Pilih distributor</option>
                    @foreach ($distributors as $distributor)
                        <option value="{{ $distributor->id }}" @selected(old('distributor_id', $item->distributor_id) == $distributor->id)>
                            {{ $distributor->name }}{{ ! $distributor->is_active ? ' (Nonaktif)' : '' }}
                        </option>
                    @endforeach
                </select>
                @if ($distributors->isEmpty())
                    <p class="hint">Belum ada distributor aktif. <a href="{{ route('distributors.create') }}" class="font-medium text-red-700 underline">Tambah distributor</a> terlebih dahulu.</p>
                @endif
            </x-field>
        @endif

        <label class="flex min-h-11 items-center gap-3 text-sm">
            <input type="checkbox" name="allow_decimal" value="1" class="size-5 accent-red-700" @checked(old('allow_decimal', $item->allow_decimal))>
            <span>Izinkan jumlah desimal (mis. 2,5 kg)</span>
        </label>

        <div class="flex flex-col-reverse gap-2 sm:flex-row">
            <a href="{{ route('items.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">Simpan</button>
        </div>
    </form>

    @if ($item->exists)
        <form method="POST" action="{{ route('items.toggle', $item) }}" class="mt-6 max-w-xl" data-once>
            @csrf @method('PATCH')
            <p class="mb-2 text-sm text-gray-700">
                {{ $item->is_active ? 'Barang nonaktif tidak muncul di transaksi baru. Riwayat tetap tersimpan.' : 'Barang ini nonaktif dan tidak muncul di transaksi baru.' }}
            </p>
            <button type="submit" class="btn-secondary">{{ $item->is_active ? 'Nonaktifkan barang' : 'Aktifkan barang' }}</button>
        </form>
    @endif
</x-layouts.app>
