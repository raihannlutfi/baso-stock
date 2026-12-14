<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">@include('reports.pdf.style')</head>
<body>
<h1>Laporan Harian Stok — BASO STOCK</h1>
<p class="meta">
    {{ $branch ? $branch->name : 'Semua Cabang' }} · {{ dt($date, 'l, d F Y') }} · Status hari: {{ $report['closed'] ? 'Ditutup' : 'Berjalan' }}
    @if ($picOnly ?? false) · Khusus barang yang terlibat transaksi hari ini @endif
</p>
@if ($report['rows']->isEmpty())
    <p>Tidak ada transaksi pada tanggal ini.</p>
@else
<table>
    <thead>
        <tr>
            @if ($showBranch ?? false)<th>Cabang</th>@endif
            <th>Barang</th>
            <th class="num">Stok awal</th>
            @unless ($picOnly ?? false)<th>Sumber</th>@endunless
            <th class="num">Penambahan</th>
            <th class="num">Pengurangan</th>
            @unless ($picOnly ?? false)<th class="num">Penyesuaian</th>@endunless
            <th class="num">Stok akhir</th>
        </tr>
    </thead>
    <tbody>
    @foreach ($report['rows'] as $row)
        @php($s = $row['summary'])
        <tr>
            @if ($showBranch ?? false)<td>{{ $s->branch->name }}</td>@endif
            <td>{{ $s->item->name }} ({{ $s->item->unit->abbreviation }})</td>
            <td class="num">{{ qty($s->opening_qty) }}</td>
            @unless ($picOnly ?? false)<td>{{ $s->openingSourceLabel() }}</td>@endunless
            <td class="num">{{ qty($s->total_in) }} ({{ $s->count_in }}x)</td>
            <td class="num">{{ qty($s->total_out) }} ({{ $s->count_out }}x)</td>
            @unless ($picOnly ?? false)<td class="num">{{ qty($s->total_adjustment) }} ({{ $s->count_adjustment }}x)</td>@endunless
            <td class="num">{{ qty($s->closing_qty) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

@foreach ($report['rows'] as $row)
    @if ($row['lines']->isNotEmpty() || $row['adjustments']->isNotEmpty())
        <h2>{{ $row['summary']->item->name }}@if ($showBranch ?? false) — {{ $row['summary']->branch->name }}@endif</h2>
        <table>
            <thead><tr><th>Waktu</th><th>Transaksi</th><th class="num">Jumlah</th><th class="num">Sebelum</th><th class="num">Sesudah</th><th>Penanggung jawab</th><th>PIC</th><th>Status</th></tr></thead>
            <tbody>
            @foreach ($row['lines'] as $line)
                @php($t = $line->transaction)
                @php($move = $line->movements->first())
                <tr>
                    <td>{{ dt($t->transacted_at, 'H:i') }}</td><td>{{ $t->transaction_no }}</td>
                    <td class="num">{{ qty($line->quantity) }} {{ $line->unit_abbreviation }}</td>
                    <td class="num">{{ $move ? qty($move->balance_before) : '-' }}</td><td class="num">{{ $move ? qty($move->balance_after) : '-' }}</td>
                    <td>{{ $t->counterparty_name }} → {{ $t->receiver_name }}</td><td>{{ $t->recorder->name }}</td>
                    <td>{{ $t->isVoid() ? 'Dibatalkan' : 'Tercatat' }}</td>
                </tr>
            @endforeach
            @foreach ($row['adjustments'] as $adj)
                <tr>
                    <td>{{ dt($adj->adjusted_at, 'H:i') }}</td>
                    <td>{{ $adj->kind === 'opening_correction' ? 'Koreksi stok awal' : 'Penyesuaian' }}: {{ $adj->reason }}</td>
                    <td class="num">{{ qty($adj->difference) }}</td><td class="num">{{ qty($adj->system_quantity) }}</td><td class="num">{{ qty($adj->counted_quantity) }}</td>
                    <td>-</td><td>{{ $adj->actor->name }}</td><td>Tercatat</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
@endforeach
@endif
</body></html>
