@php
    $isOpening = $mode === 'opening';
    $title = $isOpening ? 'Stok awal hari ini' : 'Penyesuaian stok';
    $action = $isOpening ? route('stock.opening.store') : route('stock.adjustment.store');
@endphp
<x-layouts.app :title="$title">
    <x-page-header :title="$title" :subtitle="$isOpening ? 'Koreksi stok awal hari berjalan.' : 'Samakan stok sistem dengan hasil hitung fisik.'" />

    <x-alert type="info" class="mb-4 max-w-xl">
        @if ($isOpening)
            Hanya untuk barang yang belum bergerak hari ini. Jika sudah ada transaksi, gunakan
            <a href="{{ route('stock.adjustment.create') }}" class="font-medium underline">penyesuaian stok</a>.
        @else
            Hari yang sudah ditutup tidak dapat diubah. Kesalahan hari lampau dikoreksi di sini dan tercatat sebagai penyesuaian hari ini.
        @endif
    </x-alert>

    @if ($balances->isEmpty())
        <x-empty title="Belum ada barang aktif di cabang ini" />
    @else
        <form method="POST" action="{{ $action }}" class="card card-body max-w-xl space-y-4" data-once>
            @csrf
            <x-field label="Barang" name="item_id">
                <select id="item_id" name="item_id" required class="input @error('item_id') input-invalid @enderror">
                    <option value="">Pilih barang</option>
                    @foreach ($balances as $balance)
                        <option value="{{ $balance->item_id }}" @selected(old('item_id') == $balance->item_id)>
                            {{ $balance->item->name }} · stok {{ qty($balance->quantity) }} {{ $balance->item->unit->abbreviation }}
                        </option>
                    @endforeach
                </select>
            </x-field>
            <x-field :label="$isOpening ? 'Stok awal baru' : 'Hasil hitung fisik'" name="quantity" hint="Gunakan satuan barang. Barang tanpa izin desimal harus bilangan bulat.">
                <input id="quantity" name="quantity" type="number" min="0" step="0.001" required inputmode="decimal"
                       value="{{ old('quantity') }}" class="input @error('quantity') input-invalid @enderror">
            </x-field>
            <x-field label="Alasan" name="reason">
                <textarea id="reason" name="reason" rows="3" required minlength="5" maxlength="500" class="input @error('reason') input-invalid @enderror">{{ old('reason') }}</textarea>
            </x-field>
            <button type="submit" class="btn-primary">Simpan</button>
        </form>
    @endif
</x-layouts.app>
