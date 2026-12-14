<x-layouts.app title="Laporan harian stok">
    <x-page-header title="Laporan harian stok" :subtitle="$branch ? $branch->name : 'Semua Cabang'">
        @if ($canExport)
            <x-slot:actions>
                <a href="{{ route('reports.daily.download', ['date' => $date->toDateString()]) }}" class="btn-secondary"><x-icon name="download" /> Unduh PDF</a>
            </x-slot:actions>
        @endif
    </x-page-header>

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-2">
        <x-field label="Tanggal" name="date">
            <input id="date" type="date" name="date" value="{{ $date->toDateString() }}" max="{{ \App\Support\BusinessDay::today()->toDateString() }}" class="input">
        </x-field>
        <button class="btn-secondary">Tampilkan</button>
        <span class="{{ $report['closed'] ? 'tag-neutral' : 'tag-in' }} mb-3">{{ $report['closed'] ? 'Ditutup' : 'Berjalan' }}</span>
    </form>

    @if ($report['rows']->isEmpty())
        <x-empty title="Tidak ada data pada tanggal ini" text="Belum ada barang aktif atau tanggal ini sebelum barang diaktifkan." />
    @else
        <div class="space-y-4">
            @foreach ($report['rows'] as $row)
                @include('reports.partials.daily-item', ['summary' => $row['summary'], 'lines' => $row['lines'], 'adjustments' => $row['adjustments'], 'showBranch' => $showBranch])
            @endforeach
        </div>
    @endif

    @unless ($canExport)
        <p class="mt-6 text-xs text-gray-600">
            Laporan ini hanya untuk dilihat. Tangkapan layar atau cetak dari browser tidak dapat dicegah oleh aplikasi.
        </p>
    @endunless
</x-layouts.app>
