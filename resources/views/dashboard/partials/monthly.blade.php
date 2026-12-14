@php($max = max(1, collect($monthly)->max(fn ($m) => max($m['in'], $m['out']))))
<section class="card">
    <h2 class="border-b border-gray-200 px-4 py-3 font-semibold">Transaksi per bulan</h2>
    <div class="space-y-3 p-4">
        @foreach ($monthly as $m)
            <div class="grid grid-cols-[3.5rem_1fr] items-center gap-3 text-sm">
                <span class="text-gray-700">{{ $m['label'] }}</span>
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        <div class="h-3 rounded-sm bg-green-700" style="width: {{ $m['in'] / $max * 100 }}%; min-width: {{ $m['in'] ? '2px' : '0' }}"></div>
                        <span class="tabular-nums text-green-800">{{ $m['in'] }}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <div class="h-3 rounded-sm bg-red-700" style="width: {{ $m['out'] / $max * 100 }}%; min-width: {{ $m['out'] ? '2px' : '0' }}"></div>
                        <span class="tabular-nums text-red-800">{{ $m['out'] }}</span>
                    </div>
                </div>
            </div>
        @endforeach
        <p class="text-xs text-gray-600">Jumlah transaksi masuk (hijau) dan keluar (merah), bukan jumlah barang, karena satuan berbeda.</p>
    </div>
</section>
