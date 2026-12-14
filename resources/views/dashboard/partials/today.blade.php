<section class="card">
    <h2 class="border-b border-gray-200 px-4 py-3 font-semibold">Ringkasan hari ini</h2>
    @forelse ($today['byUnit'] as $row)
        <div class="grid grid-cols-3 gap-2 border-t border-gray-100 px-4 py-3 text-sm first:border-t-0">
            <span class="font-medium">{{ $row->unit }}</span>
            <span class="text-green-700">Masuk {{ qty($row->total_in) }}</span>
            <span class="text-red-700">Keluar {{ qty($row->total_out) }}</span>
        </div>
    @empty
        <p class="px-4 py-6 text-sm text-gray-600">Belum ada pergerakan stok hari ini.</p>
    @endforelse
</section>
