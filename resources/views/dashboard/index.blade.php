<x-layouts.app title="Dashboard">
    <x-page-header title="Dashboard" :subtitle="dt(now(), 'l, d F Y')">
        @can('record-transactions')
            <x-slot:actions>
                <a href="{{ route('transactions.create', 'in') }}" class="btn-primary"><x-icon name="arrow-in" /> Barang masuk</a>
                <a href="{{ route('transactions.create', 'out') }}" class="btn-secondary"><x-icon name="arrow-out" /> Barang keluar</a>
            </x-slot:actions>
        @endcan
    </x-page-header>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="card card-body">
            <p class="text-sm text-gray-600">Jenis barang aktif</p>
            <p class="mt-1 text-2xl font-semibold tabular-nums">{{ $itemCount }}</p>
        </div>
        <div class="card card-body">
            <p class="text-sm text-gray-600">Masuk hari ini</p>
            <p class="mt-1 text-2xl font-semibold tabular-nums text-green-700">{{ $today['countIn'] }}<span class="text-sm font-normal text-gray-600"> kali</span></p>
        </div>
        <div class="card card-body">
            <p class="text-sm text-gray-600">Keluar hari ini</p>
            <p class="mt-1 text-2xl font-semibold tabular-nums text-red-700">{{ $today['countOut'] }}<span class="text-sm font-normal text-gray-600"> kali</span></p>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        @include('dashboard.partials.low-stock')
        @include('dashboard.partials.stock-by-category')
        @include('dashboard.partials.today')
        @include('dashboard.partials.recent-transactions')

        @isset($defaultOpening)
            @include('dashboard.partials.default-opening')
        @endisset
        @isset($recentCorrections)
            @include('dashboard.partials.corrections')
        @endisset
        @isset($monthly)
            @include('dashboard.partials.monthly')
        @endisset
        @isset($accountsNeedingAttention)
            @include('dashboard.partials.accounts')
        @endisset
    </div>
</x-layouts.app>
