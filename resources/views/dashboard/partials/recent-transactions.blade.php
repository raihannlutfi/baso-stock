<section class="card">
    <div class="flex items-center justify-between border-b border-gray-200 px-4 py-3">
        <h2 class="font-semibold">Aktivitas terbaru</h2>
        <a href="{{ route('transactions.index') }}" class="text-sm font-medium text-red-700 underline">Lihat semua</a>
    </div>
    @forelse ($recentTransactions as $t)
        <a href="{{ route('transactions.show', $t) }}" class="flex items-center justify-between gap-3 border-t border-gray-100 px-4 py-3 text-sm first:border-t-0 hover:bg-gray-50">
            <span class="min-w-0">
                <span class="block truncate font-medium">{{ $t->transaction_no }}</span>
                <span class="text-gray-600">{{ $t->recorder->name }} · {{ dt($t->recorded_at, 'd M, H:i') }}</span>
            </span>
            <span class="shrink-0">
                <span class="{{ $t->type === 'in' ? 'tag-in' : 'tag-out' }}">{{ $t->typeLabel() }}</span>
                @if ($t->isVoid()) <span class="tag-neutral">Dibatalkan</span> @endif
            </span>
        </a>
    @empty
        <p class="px-4 py-6 text-sm text-gray-600">Belum ada transaksi.</p>
    @endforelse
</section>
