<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">@include('reports.pdf.style')</head>
<body>
<h1>{{ ($picOnly ?? false) ? 'Laporan Transaksi & Barang Terlibat Hari Ini' : 'Laporan Stok Akhir' }} — BASO STOCK</h1>
<p class="meta">Dicetak {{ dt($generatedAt) }} WIB</p>

@if ($balances->isEmpty())
    <p>{{ ($picOnly ?? false) ? 'Belum ada transaksi hari ini.' : 'Tidak ada data stok.' }}</p>
@else
    @if ($picOnly ?? false)<h2>Barang yang terlibat hari ini</h2>@endif
    <table>
        <thead><tr>@if ($showBranch)<th>Cabang</th>@endif<th>Barang</th><th>Kategori</th><th>Satuan</th><th class="num">Stok akhir</th><th class="num">Minimum</th><th>Status</th></tr></thead>
        <tbody>
        @foreach ($balances as $b)
            <tr>
                @if ($showBranch)<td>{{ $b->branch->name }}</td>@endif
                <td>{{ $b->item->name }}</td><td>{{ $b->item->category->name }}</td><td>{{ $b->item->unit->abbreviation }}</td>
                <td class="num">{{ qty($b->quantity) }}</td><td class="num">{{ qty($b->min_stock) }}</td>
                <td>{{ ! $b->is_active ? 'Nonaktif' : ($b->isLow() ? 'Di bawah minimum' : 'Aman') }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif

@if (($picOnly ?? false) && ($todayTransactions ?? collect())->isNotEmpty())
    <h2>Hasil transaksi hari ini</h2>
    <table>
        <thead><tr><th>Waktu</th><th>Transaksi</th><th>Jenis</th><th>Barang</th><th class="num">Jumlah</th><th>Penanggung jawab</th><th>PIC</th><th>Status</th></tr></thead>
        <tbody>
        @foreach ($todayTransactions as $t)
            @foreach ($t->items as $line)
                <tr>
                    <td>{{ dt($t->transacted_at, 'H:i') }}</td>
                    <td>{{ $t->transaction_no }}</td>
                    <td>{{ $t->typeLabel() }}</td>
                    <td>{{ $line->item->name }}</td>
                    <td class="num">{{ qty($line->quantity) }} {{ $line->unit_abbreviation }}</td>
                    <td>{{ $t->counterparty_name }} → {{ $t->receiver_name }}</td>
                    <td>{{ $t->recorder->name }}</td>
                    <td>{{ $t->isVoid() ? 'Dibatalkan' : 'Tercatat' }}</td>
                </tr>
            @endforeach
        @endforeach
        </tbody>
    </table>
@endif
</body></html>
