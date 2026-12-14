<div class="table-wrap">
    <table class="rtable">
        <thead>
            <tr>
                @if ($showBranch)<th>Cabang</th>@endif
                <th>Barang</th><th class="num">Stok awal</th><th class="num">Masuk</th><th class="num">Keluar</th><th class="num">Penyesuaian</th><th class="num">Stok akhir</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    @if ($showBranch)<td data-label="Cabang">{{ $row['branch'] }}</td>@endif
                    <td data-label="Barang"><span class="font-medium">{{ $row['item'] }}</span> <span class="text-gray-600">({{ $row['unit'] }})</span></td>
                    <td data-label="Stok awal" class="num">{{ qty($row['opening']) }}</td>
                    <td data-label="Masuk" class="num text-green-800">{{ qty($row['total_in']) }} <span class="text-gray-600">({{ $row['count_in'] }}x)</span></td>
                    <td data-label="Keluar" class="num text-red-800">{{ qty($row['total_out']) }} <span class="text-gray-600">({{ $row['count_out'] }}x)</span></td>
                    <td data-label="Penyesuaian" class="num">{{ $row['adjustment'] === null ? '-' : qty($row['adjustment']).' ('.$row['count_adjustment'].'x)' }}</td>
                    <td data-label="Stok akhir" class="num font-medium">{{ qty($row['closing']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
