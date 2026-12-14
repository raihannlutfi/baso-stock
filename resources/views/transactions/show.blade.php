<x-layouts.app :title="$transaction->transaction_no">
    <x-page-header :title="$transaction->transaction_no" :subtitle="'Barang '.strtolower($transaction->typeLabel()).' · '.$transaction->branch->name">
        <x-slot:actions>
            <a href="{{ route('transactions.index') }}" class="btn-secondary">Kembali</a>
            @can('manage-stock')
                @if (! $transaction->isVoid() && \App\Support\BusinessDay::isToday($transaction->transacted_at))
                    <button type="button" class="btn-danger" data-dialog-open="void-dialog">Batalkan transaksi</button>
                @endif
            @endcan
            @can('request-transaction-change')
                @if (! $transaction->isVoid() && \App\Support\BusinessDay::isToday($transaction->transacted_at) && ! $pendingRequest)
                    <a href="{{ route('requests.edit.create', $transaction) }}" class="btn-secondary"><x-icon name="pencil" class="size-4" /> Ajukan edit</a>
                    <button type="button" class="btn-danger" data-dialog-open="delete-request-dialog"><x-icon name="trash" class="size-4" /> Ajukan hapus</button>
                @endif
            @endcan
        </x-slot:actions>
    </x-page-header>

    @if ($pendingRequest)
        <x-alert type="warning" class="mb-4">
            Permintaan <strong>{{ strtolower($pendingRequest->actionLabel()) }}</strong> untuk transaksi ini sedang menunggu persetujuan Owner.
            @can('view-transaction-requests')
                <a href="{{ route('requests.show', $pendingRequest) }}" class="ml-1 font-medium underline">Lihat permintaan</a>
            @endcan
        </x-alert>
    @endif

    @if ($transaction->isVoid())
        <x-alert type="warning" class="mb-4">
            Dibatalkan oleh {{ $transaction->voider?->name }} pada {{ dt($transaction->voided_at) }}. Alasan: {{ $transaction->void_reason }}
        </x-alert>
    @elseif (! \App\Support\BusinessDay::isToday($transaction->transacted_at))
        <x-alert type="info" class="mb-4">Hari transaksi ini sudah ditutup dan tidak dapat dibatalkan. Koreksi dengan penyesuaian stok hari ini.</x-alert>
    @endif

    <dl class="card card-body grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
        <div><dt class="text-gray-600">Waktu transaksi</dt><dd class="font-medium">{{ dt($transaction->transacted_at) }}</dd></div>
        <div><dt class="text-gray-600">Waktu pencatatan</dt><dd class="font-medium">{{ dt($transaction->recorded_at) }}</dd></div>
        <div><dt class="text-gray-600">PIC penginput</dt><dd class="font-medium">{{ $transaction->recorder->name }}</dd></div>
        <div><dt class="text-gray-600">{{ $transaction->type === 'in' ? 'Pengantar' : 'Pengambil' }}</dt><dd class="font-medium">{{ $transaction->counterparty_name }}</dd></div>
        <div><dt class="text-gray-600">Penerima</dt><dd class="font-medium">{{ $transaction->receiver_name }}</dd></div>
        <div><dt class="text-gray-600">Keterangan</dt><dd class="font-medium">{{ $transaction->notes ?: '-' }}</dd></div>
    </dl>

    <div class="table-wrap mt-6">
        <table class="rtable">
            <thead><tr><th>Barang</th><th class="num">Jumlah</th><th class="num">Stok sebelum</th><th class="num">Stok sesudah</th></tr></thead>
            <tbody>
                @foreach ($transaction->items as $line)
                    @php($move = $line->movements->firstWhere('movement_type', $transaction->type))
                    <tr>
                        <td data-label="Barang" class="font-medium">{{ $line->item->name }}</td>
                        <td data-label="Jumlah" class="num">{{ qty($line->quantity) }} {{ $line->unit_abbreviation }}</td>
                        <td data-label="Stok sebelum" class="num">{{ $move ? qty($move->balance_before) : '-' }}</td>
                        <td data-label="Stok sesudah" class="num">{{ $move ? qty($move->balance_after) : '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @can('manage-stock')
        <x-confirm id="void-dialog" title="Batalkan transaksi ini?" :action="route('transactions.void', $transaction)" confirm="Batalkan transaksi" :reason="true">
            Stok akan dikembalikan dan total harian dikurangi. Pembatalan ditolak bila membuat stok minus. Tindakan ini tercatat di log.
        </x-confirm>
    @endcan

    @can('request-transaction-change')
        <x-confirm id="delete-request-dialog" title="Ajukan hapus transaksi?" :action="route('requests.delete.store', $transaction)" confirm="Kirim ke Owner" :reason="true">
            Permintaan akan dikirim ke Owner. Jika disetujui, transaksi dihapus dan saldo stok dihitung ulang otomatis.
        </x-confirm>
    @endcan
</x-layouts.app>
