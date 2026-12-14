<a href="{{ route('dashboard') }}" class="nav-link" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
    <x-icon name="dashboard" /> Dashboard
</a>

@can('record-transactions')
    <p class="px-3 pb-1 pt-4 text-xs font-semibold uppercase tracking-wide text-gray-600">Transaksi</p>
    <a href="{{ route('transactions.create', 'in') }}" class="nav-link" @if (request()->is('transaksi/in/baru')) aria-current="page" @endif>
        <x-icon name="arrow-in" /> Barang masuk
    </a>
    <a href="{{ route('transactions.create', 'out') }}" class="nav-link" @if (request()->is('transaksi/out/baru')) aria-current="page" @endif>
        <x-icon name="arrow-out" /> Barang keluar
    </a>
@endcan

<p class="px-3 pb-1 pt-4 text-xs font-semibold uppercase tracking-wide text-gray-600">Stok</p>
<a href="{{ route('items.index') }}" class="nav-link" @if (request()->routeIs('items.*')) aria-current="page" @endif>
    <x-icon name="package" /> Barang
</a>
<a href="{{ route('transactions.index') }}" class="nav-link" @if (request()->routeIs('transactions.index', 'transactions.show')) aria-current="page" @endif>
    <x-icon name="history" /> Riwayat transaksi
</a>
@can('request-transaction-change')
    <a href="{{ route('requests.index') }}" class="nav-link" @if (request()->routeIs('requests.*')) aria-current="page" @endif>
        <x-icon name="bell" /> Permintaan saya
    </a>
@endcan
@can('manage-stock')
    <a href="{{ route('stock.opening.create') }}" class="nav-link" @if (request()->routeIs('stock.opening.*')) aria-current="page" @endif>
        <x-icon name="clipboard" /> Stok awal hari ini
    </a>
    <a href="{{ route('stock.adjustment.create') }}" class="nav-link" @if (request()->routeIs('stock.adjustment.*')) aria-current="page" @endif>
        <x-icon name="sliders" /> Penyesuaian stok
    </a>
@endcan

<p class="px-3 pb-1 pt-4 text-xs font-semibold uppercase tracking-wide text-gray-600">Laporan</p>
<a href="{{ route('reports.daily') }}" class="nav-link" @if (request()->routeIs('reports.daily')) aria-current="page" @endif>
    <x-icon name="file-text" /> Laporan harian stok
</a>
@can('view-stock-report')
    <a href="{{ route('reports.stock') }}" class="nav-link" @if (request()->routeIs('reports.stock')) aria-current="page" @endif>
        <x-icon name="chart" /> Stok akhir
    </a>
@endcan
@can('view-mutation-report')
    <a href="{{ route('reports.mutation') }}" class="nav-link" @if (request()->routeIs('reports.mutation')) aria-current="page" @endif>
        <x-icon name="chart" /> Mutasi stok
    </a>
@endcan

@canany(['manage-users', 'view-logs', 'manage-branches', 'manage-distributors'])
    <p class="px-3 pb-1 pt-4 text-xs font-semibold uppercase tracking-wide text-gray-600">Pengelolaan</p>
@endcanany
@can('manage-users')
    <a href="{{ route('users.index') }}" class="nav-link" @if (request()->routeIs('users.*')) aria-current="page" @endif>
        <x-icon name="users" /> Pengguna
    </a>
@endcan
@can('view-logs')
    <a href="{{ route('logs.index') }}" class="nav-link" @if (request()->routeIs('logs.*')) aria-current="page" @endif>
        <x-icon name="activity" /> Log aktivitas
    </a>
@endcan
@can('manage-branches')
    <a href="{{ route('branches.index') }}" class="nav-link" @if (request()->routeIs('branches.*')) aria-current="page" @endif>
        <x-icon name="store" /> Cabang
    </a>
@endcan
@can('manage-distributors')
    <a href="{{ route('distributors.index') }}" class="nav-link" @if (request()->routeIs('distributors.*')) aria-current="page" @endif>
        <x-icon name="truck" /> Distributor
    </a>
@endcan
@can('review-transaction-requests')
    <a href="{{ route('requests.index') }}" class="nav-link" @if (request()->routeIs('requests.*')) aria-current="page" @endif>
        <x-icon name="bell" />
        <span class="flex-1">Persetujuan</span>
        @if (($pendingRequestCount ?? 0) > 0)
            <span class="rounded bg-red-700 px-1.5 py-0.5 text-xs font-semibold text-white tabular-nums">{{ $pendingRequestCount }}</span>
        @endif
    </a>
@endcan
