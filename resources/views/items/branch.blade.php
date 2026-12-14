<x-layouts.app :title="$item->name">
    <x-page-header :title="$item->name" :subtitle="'Pengaturan di '.$branch->name" />

    @if (! $item->is_active)
        <x-alert type="warning" class="mb-4 max-w-xl">Barang ini nonaktif secara global. Aktifkan dulu di halaman ubah barang.</x-alert>
    @endif

    <form method="POST" action="{{ route($balance ? 'items.branch.update' : 'items.branch.store', $item) }}" class="card card-body max-w-xl space-y-4" data-once>
        @csrf
        @if ($balance) @method('PUT') @endif

        @unless ($balance)
            @if ($canSetOpening)
                <x-field label="Stok awal ({{ $item->unit->abbreviation }})" name="opening_quantity"
                         :hint="'Isi hasil hitung fisik. Bila dikosongkan, sistem memakai angka bawaan '.qty($defaultOpening).' dan menandainya belum dikonfirmasi.'">
                    <input id="opening_quantity" name="opening_quantity" type="number" min="0" step="{{ $item->allow_decimal ? '0.001' : '1' }}"
                           inputmode="decimal" value="{{ old('opening_quantity') }}" class="input @error('opening_quantity') input-invalid @enderror">
                </x-field>
            @else
                <x-alert type="info">Anda tidak berizin mengisi stok awal. Sistem memakai angka bawaan {{ qty($defaultOpening) }} {{ $item->unit->abbreviation }}, ditandai belum dikonfirmasi sampai Owner/Admin berizin menggantinya.</x-alert>
            @endif
        @endunless

        <x-field label="Stok minimum ({{ $item->unit->abbreviation }})" name="min_stock">
            <input id="min_stock" name="min_stock" type="number" min="0" step="{{ $item->allow_decimal ? '0.001' : '1' }}" required
                   inputmode="decimal" value="{{ old('min_stock', $balance?->min_stock ?? 0) }}" class="input @error('min_stock') input-invalid @enderror">
        </x-field>

        @if ($balance)
            <label class="flex min-h-11 items-center gap-3 text-sm">
                <input type="checkbox" name="is_active" value="1" class="size-5 accent-red-700" @checked(old('is_active', $balance->is_active))>
                <span>Aktif di cabang ini</span>
            </label>
        @endif

        <div class="flex flex-col-reverse gap-2 sm:flex-row">
            <a href="{{ route('items.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">{{ $balance ? 'Simpan' : 'Aktifkan di cabang' }}</button>
        </div>
    </form>
</x-layouts.app>
