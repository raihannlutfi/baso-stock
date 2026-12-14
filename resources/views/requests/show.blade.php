<x-layouts.app :title="$req->actionLabel().' · '.$req->transaction_no">
    <x-page-header :title="$req->actionLabel()" :subtitle="$req->transaction_no.' · '.$req->branch->name">
        <x-slot:actions>
            <a href="{{ route('requests.index') }}" class="btn-secondary">Kembali</a>
            @can('review-transaction-requests')
                @if ($req->isPending())
                    <button type="button" class="btn-danger" data-dialog-open="reject-dialog">Tolak</button>
                    <button type="button" class="btn-primary" data-dialog-open="approve-dialog">Setujui</button>
                @endif
            @endcan
        </x-slot:actions>
    </x-page-header>

    @if ($req->status === 'approved')
        <x-alert type="success" class="mb-4">
            Disetujui oleh {{ $req->reviewer?->name }} pada {{ dt($req->reviewed_at) }}.
            @if ($req->review_notes) Catatan: {{ $req->review_notes }} @endif
        </x-alert>
    @elseif ($req->status === 'rejected')
        <x-alert type="error" class="mb-4">
            Ditolak oleh {{ $req->reviewer?->name }} pada {{ dt($req->reviewed_at) }}. Alasan: {{ $req->review_notes }}
        </x-alert>
    @else
        <x-alert type="warning" class="mb-4">
            Menunggu persetujuan Owner. Jika disetujui, data transaksi akan {{ $req->action === 'delete' ? 'dihapus langsung' : 'diubah langsung' }} dan saldo stok dihitung ulang otomatis.
        </x-alert>
    @endif

    <dl class="card card-body grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
        <div><dt class="text-gray-600">Pemohon (PIC)</dt><dd class="font-medium">{{ $req->requester->name }}</dd></div>
        <div><dt class="text-gray-600">Diajukan</dt><dd class="font-medium">{{ dt($req->created_at) }}</dd></div>
        <div><dt class="text-gray-600">Status</dt><dd class="font-medium">{{ $req->statusLabel() }}</dd></div>
        <div>
            <dt class="text-gray-600">Transaksi</dt>
            <dd class="font-medium">
                @if ($req->transaction)
                    <a href="{{ route('transactions.show', $req->transaction) }}" class="text-red-700 underline">{{ $req->transaction_no }}</a>
                @else
                    {{ $req->transaction_no }} <span class="text-gray-600">(sudah dihapus)</span>
                @endif
            </dd>
        </div>
        <div class="sm:col-span-2 lg:col-span-4"><dt class="text-gray-600">Alasan pegawai</dt><dd class="mt-0.5 font-medium">{{ $req->reason }}</dd></div>
    </dl>

    @if ($req->transaction)
        <section class="mt-6">
            <h2 class="mb-2 text-base font-semibold">{{ $req->action === 'edit' && $req->isPending() ? 'Data transaksi saat ini' : 'Data transaksi' }}</h2>
            <div class="card card-body mb-3 grid gap-3 text-sm sm:grid-cols-3">
                <div><span class="text-gray-600">Pengantar/Pengambil:</span> <strong>{{ $req->transaction->counterparty_name }}</strong></div>
                <div><span class="text-gray-600">Penerima:</span> <strong>{{ $req->transaction->receiver_name }}</strong></div>
                <div><span class="text-gray-600">Keterangan:</span> <strong>{{ $req->transaction->notes ?: '-' }}</strong></div>
            </div>
            <div class="table-wrap">
                <table class="rtable">
                    <thead><tr><th>Barang</th><th class="num">Jumlah</th></tr></thead>
                    <tbody>
                        @foreach ($req->transaction->items as $line)
                            <tr>
                                <td data-label="Barang" class="font-medium">{{ $line->item->name }}</td>
                                <td data-label="Jumlah" class="num">{{ qty($line->quantity) }} {{ $line->unit_abbreviation }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if ($req->action === 'edit' && $req->payload)
        <section class="mt-6">
            <h2 class="mb-2 text-base font-semibold">Usulan perubahan</h2>
            <div class="card card-body mb-3 grid gap-3 text-sm sm:grid-cols-3">
                <div><span class="text-gray-600">Pengantar/Pengambil:</span> <strong>{{ $req->payload['counterparty_name'] ?? '-' }}</strong></div>
                <div><span class="text-gray-600">Penerima:</span> <strong>{{ $req->payload['receiver_name'] ?? '-' }}</strong></div>
                <div><span class="text-gray-600">Keterangan:</span> <strong>{{ ($req->payload['notes'] ?? '') !== '' ? $req->payload['notes'] : '-' }}</strong></div>
            </div>
            <div class="table-wrap">
                <table class="rtable">
                    <thead><tr><th>Barang</th><th class="num">Jumlah baru</th></tr></thead>
                    <tbody>
                        @foreach ($proposedItems as $row)
                            <tr>
                                <td data-label="Barang" class="font-medium">{{ $row['item']?->name ?? 'Barang' }}</td>
                                <td data-label="Jumlah baru" class="num">{{ qty($row['quantity']) }} {{ $row['item']?->unit?->abbreviation }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @can('review-transaction-requests')
        @if ($req->isPending())
            <dialog id="approve-dialog" class="m-auto w-[calc(100%-2rem)] max-w-md rounded-lg border border-gray-300 p-0 backdrop:bg-black/50" aria-labelledby="approve-dialog-title">
                <form method="POST" action="{{ route('requests.approve', $req) }}" data-once class="p-5">
                    @csrf
                    <h2 id="approve-dialog-title" class="text-lg font-semibold">Setujui {{ strtolower($req->actionLabel()) }}?</h2>
                    <p class="mt-2 text-sm text-gray-700">
                        Transaksi <strong>{{ $req->transaction_no }}</strong> akan langsung {{ $req->action === 'delete' ? 'dihapus' : 'diubah' }} dan saldo stok dihitung ulang. Persetujuan ditolak otomatis bila membuat stok minus.
                    </p>
                    <div class="mt-4">
                        <label for="approve-notes" class="label">Catatan (opsional)</label>
                        <textarea id="approve-notes" name="review_notes" rows="2" maxlength="500" class="input"></textarea>
                    </div>
                    <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <button type="button" class="btn-secondary" data-dialog-close>Batal</button>
                        <button type="submit" class="btn-primary">Ya, setujui</button>
                    </div>
                </form>
            </dialog>

            <x-confirm id="reject-dialog" title="Tolak permintaan ini?" :action="route('requests.reject', $req)" confirm="Tolak permintaan" :reason="true">
                Data transaksi tidak berubah dan pegawai akan melihat alasan penolakan Anda.
            </x-confirm>
        @endif
    @endcan
</x-layouts.app>
