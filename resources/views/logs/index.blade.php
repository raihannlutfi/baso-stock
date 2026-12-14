<x-layouts.app title="Log aktivitas">
    <x-page-header title="Log aktivitas" subtitle="Catatan tetap; tidak dapat diubah atau dihapus." />

    <form method="GET" class="mb-4 grid gap-3 sm:grid-cols-[1fr_9rem_9rem_auto]">
        <input type="search" name="action" value="{{ $filters['action'] ?? '' }}" placeholder="Aksi, mis. transaction atau login" aria-label="Aksi" class="input">
        <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" aria-label="Dari tanggal" class="input">
        <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" aria-label="Sampai tanggal" class="input">
        <button class="btn-secondary"><x-icon name="search" /> Cari</button>
    </form>

    @if ($logs->isEmpty())
        <x-empty title="Tidak ada log" />
    @else
        <div class="table-wrap">
            <table class="rtable">
                <thead><tr><th>Waktu</th><th>Pelaku</th><th>Aksi</th><th>Keterangan</th><th>IP</th></tr></thead>
                <tbody>
                    @foreach ($logs as $log)
                        <tr>
                            <td data-label="Waktu" class="whitespace-nowrap">{{ dt($log->created_at, 'd M Y, H:i:s') }}</td>
                            <td data-label="Pelaku">{{ $log->user?->name ?? '-' }}</td>
                            <td data-label="Aksi"><span class="tag-neutral">{{ $log->action }}</span></td>
                            <td data-label="Keterangan">{{ $log->description }}</td>
                            <td data-label="IP">{{ $log->ip_address }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $logs->links() }}
    @endif
</x-layouts.app>
