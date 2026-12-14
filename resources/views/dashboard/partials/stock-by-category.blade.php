<section class="card">
    <h2 class="border-b border-gray-200 px-4 py-3 font-semibold">Stok per kategori</h2>
    @forelse ($categories as $row)
        <div class="flex items-center justify-between gap-3 border-t border-gray-100 px-4 py-3 text-sm first:border-t-0">
            <span>{{ $row->category }} <span class="text-gray-600">· {{ $row->item_count }} barang</span></span>
            <span class="font-medium tabular-nums">{{ qty($row->total) }} {{ $row->unit }}</span>
        </div>
    @empty
        <p class="px-4 py-6 text-sm text-gray-600">Belum ada barang aktif di cabang ini.</p>
    @endforelse
    <p class="border-t border-gray-100 px-4 py-2 text-xs text-gray-600">Satuan berbeda tidak dijumlahkan.</p>
</section>
