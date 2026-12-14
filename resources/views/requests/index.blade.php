@php($isOwner = auth()->user()->isOwner())
<x-layouts.app :title="$isOwner ? 'Persetujuan transaksi' : 'Permintaan saya'">
    <x-page-header
        :title="$isOwner ? 'Persetujuan transaksi' : 'Permintaan saya'"
        :subtitle="$isOwner ? 'Permintaan edit atau hapus transaksi dari pegawai.' : 'Status pengajuan edit atau hapus transaksi ke Owner.'"
    />

    <form method="GET" class="mb-4 flex flex-wrap items-center gap-2">
        @foreach (['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'all' => 'Semua'] as $key => $label)
            <a href="{{ route('requests.index', ['status' => $key]) }}"
               class="{{ $status === $key ? 'btn-primary btn-sm' : 'btn-secondary btn-sm' }}">
                {{ $label }}
            </a>
        @endforeach
    </form>

    @if ($requests->isEmpty())
        <x-empty title="Tidak ada permintaan" text="Belum ada permintaan izin pada status ini." />
    @else
        <div class="table-wrap">
            <table class="rtable">
                <thead>
                    <tr>
                        <th>Waktu</th><th>Transaksi</th><th>Aksi</th>
                        @if ($isOwner)<th>Pemohon</th><th>Cabang</th>@endif
                        <th>Alasan</th><th>Status</th><th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($requests as $req)
                        <tr>
                            <td data-label="Waktu" class="whitespace-nowrap">{{ dt($req->created_at) }}</td>
                            <td data-label="Transaksi" class="font-medium">{{ $req->transaction_no }}</td>
                            <td data-label="Aksi">
                                <span class="{{ $req->action === 'delete' ? 'tag-out' : 'tag-warn' }}">{{ $req->actionLabel() }}</span>
                            </td>
                            @if ($isOwner)
                                <td data-label="Pemohon">{{ $req->requester->name }}</td>
                                <td data-label="Cabang">{{ $req->branch->name }}</td>
                            @endif
                            <td data-label="Alasan" class="max-w-xs truncate">{{ $req->reason }}</td>
                            <td data-label="Status">
                                <span class="{{ match ($req->status) { 'approved' => 'tag-in', 'rejected' => 'tag-out', default => 'tag-warn' } }}">
                                    {{ $req->statusLabel() }}
                                </span>
                            </td>
                            <td data-label="" class="md:text-right">
                                <a href="{{ route('requests.show', $req) }}" class="btn-secondary btn-sm">
                                    {{ $isOwner && $req->isPending() ? 'Tinjau' : 'Detail' }}
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $requests->links() }}
    @endif
</x-layouts.app>
