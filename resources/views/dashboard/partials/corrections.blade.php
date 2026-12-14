<section class="card">
    <h2 class="border-b border-gray-200 px-4 py-3 font-semibold">Penyesuaian dan pembatalan terbaru</h2>
    @forelse ($recentCorrections as $row)
        <div class="border-t border-gray-100 px-4 py-3 text-sm first:border-t-0">
            <div class="flex justify-between gap-3"><span class="font-medium">{{ $row['text'] }}</span><span class="shrink-0 text-gray-600">{{ dt($row['at'], 'd M, H:i') }}</span></div>
            <p class="text-gray-600">{{ $row['reason'] }}</p>
        </div>
    @empty
        <p class="px-4 py-6 text-sm text-gray-600">Belum ada koreksi.</p>
    @endforelse
</section>
