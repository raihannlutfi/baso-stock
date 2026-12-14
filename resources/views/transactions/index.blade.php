<x-layouts.app title="Riwayat transaksi">
    <x-page-header title="Riwayat transaksi" subtitle="Seluruh barang masuk dan keluar, termasuk yang dibatalkan." />

    <form method="GET" class="card card-body mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <x-field label="Dari tanggal" name="from"><input id="from" type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="input"></x-field>
        <x-field label="Sampai tanggal" name="to"><input id="to" type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="input"></x-field>
        <x-field label="Jenis" name="type">
            <select id="type" name="type" class="input">
                <option value="">Semua</option>
                <option value="in" @selected(($filters['type'] ?? '') === 'in')>Masuk</option>
                <option value="out" @selected(($filters['type'] ?? '') === 'out')>Keluar</option>
            </select>
        </x-field>
        <x-field label="Status" name="status">
            <select id="status" name="status" class="input">
                <option value="">Semua</option>
                <option value="posted" @selected(($filters['status'] ?? '') === 'posted')>Tercatat</option>
                <option value="void" @selected(($filters['status'] ?? '') === 'void')>Dibatalkan</option>
            </select>
        </x-field>
        <x-field label="Barang" name="item_id">
            <select id="item_id" name="item_id" class="input">
                <option value="">Semua barang</option>
                @foreach ($items as $item)
                    <option value="{{ $item->id }}" @selected(($filters['item_id'] ?? null) == $item->id)>{{ $item->name }}</option>
                @endforeach
            </select>
        </x-field>
        <x-field label="Kategori" name="category_id">
            <select id="category_id" name="category_id" class="input">
                <option value="">Semua kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(($filters['category_id'] ?? null) == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </x-field>
        <x-field label="PIC penginput" name="pic_id">
            <select id="pic_id" name="pic_id" class="input">
                <option value="">Semua PIC</option>
                @foreach ($pics as $pic)
                    <option value="{{ $pic->id }}" @selected(($filters['pic_id'] ?? null) == $pic->id)>{{ $pic->name }}</option>
                @endforeach
            </select>
        </x-field>
        <div class="flex items-end gap-2">
            <button class="btn-primary flex-1"><x-icon name="search" /> Terapkan</button>
            <a href="{{ route('transactions.index') }}" class="btn-secondary">Reset</a>
        </div>
    </form>

    @if ($transactions->isEmpty())
        <x-empty title="Belum ada transaksi" text="Tidak ada transaksi yang cocok dengan filter." />
    @else
        <div class="table-wrap">
            <table class="rtable">
                <thead>
                    <tr><th>Transaksi</th><th>Waktu</th><th>Barang (stok sebelum → sesudah)</th><th>Penanggung jawab</th><th>PIC</th><th>Status</th></tr>
                </thead>
                <tbody>
                    @foreach ($transactions as $t)
                        <tr>
                            <td data-label="Transaksi">
                                <a href="{{ route('transactions.show', $t) }}" class="font-medium text-red-700 underline">{{ $t->transaction_no }}</a>
                                <span class="{{ $t->type === 'in' ? 'tag-in' : 'tag-out' }} ml-1">{{ $t->typeLabel() }}</span>
                            </td>
                            <td data-label="Waktu">{{ dt($t->transacted_at) }}<span class="block text-xs text-gray-600">Dicatat {{ dt($t->recorded_at, 'H:i') }}</span></td>
                            <td data-label="Barang" class="md:text-left">
                                @include('transactions.partials.lines', ['transaction' => $t])
                            </td>
                            <td data-label="Penanggung jawab">{{ $t->counterparty_name }} → {{ $t->receiver_name }}</td>
                            <td data-label="PIC">{{ $t->recorder->name }}</td>
                            <td data-label="Status"><span class="{{ $t->isVoid() ? 'tag-neutral' : 'tag-in' }}">{{ $t->isVoid() ? 'Dibatalkan' : 'Tercatat' }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $transactions->links() }}
    @endif
</x-layouts.app>
