<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">@include('reports.pdf.style')</head>
<body>
<h1>Laporan Mutasi Stok — BASO STOCK</h1>
<p class="meta">Periode {{ $filters['from'] }} s.d. {{ $filters['to'] }}</p>
<table>
    <thead>
        <tr>@if ($showBranch)<th>Cabang</th>@endif<th>Barang</th><th>Satuan</th><th class="num">Stok awal</th><th class="num">Masuk</th><th class="num">Keluar</th><th class="num">Penyesuaian</th><th class="num">Stok akhir</th></tr>
    </thead>
    <tbody>
    @foreach ($rows as $row)
        <tr>
            @if ($showBranch)<td>{{ $row['branch'] }}</td>@endif
            <td>{{ $row['item'] }}</td><td>{{ $row['unit'] }}</td>
            <td class="num">{{ qty($row['opening']) }}</td>
            <td class="num">{{ qty($row['total_in']) }} ({{ $row['count_in'] }}x)</td>
            <td class="num">{{ qty($row['total_out']) }} ({{ $row['count_out'] }}x)</td>
            <td class="num">{{ $row['adjustment'] === null ? '-' : qty($row['adjustment']).' ('.$row['count_adjustment'].'x)' }}</td>
            <td class="num">{{ qty($row['closing']) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
</body></html>
