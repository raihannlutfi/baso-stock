@php($unit = $summary->item->unit->abbreviation)
<section class="card">
    <div class="flex flex-wrap items-baseline justify-between gap-2 border-b border-gray-200 px-4 py-3">
        <h2 class="font-semibold">
            {{ $summary->item->name }}
            <span class="text-sm font-normal text-gray-600">· {{ $summary->item->category->name }}@if ($showBranch ?? false) · {{ $summary->branch->name }}@endif</span>
        </h2>
        <span class="text-sm text-gray-700">Stok akhir <strong class="tabular-nums">{{ qty($summary->closing_qty) }} {{ $unit }}</strong></span>
    </div>

    <dl class="grid grid-cols-2 gap-x-4 gap-y-3 p-4 text-sm md:grid-cols-4">
        <div>
            <dt class="text-gray-600">Stok awal ({{ $summary->openingSourceLabel() }})</dt>
            <dd class="font-medium tabular-nums">{{ qty($summary->opening_qty) }} {{ $unit }}</dd>
        </div>
        <div>
            <dt class="text-gray-600">Penambahan</dt>
            <dd class="font-medium tabular-nums text-green-800">+{{ qty($summary->total_in) }} {{ $unit }} <span class="font-normal text-gray-600">({{ $summary->count_in }} kali)</span></dd>
        </div>
        <div>
            <dt class="text-gray-600">Pengurangan</dt>
            <dd class="font-medium tabular-nums text-red-800">-{{ qty($summary->total_out) }} {{ $unit }} <span class="font-normal text-gray-600">({{ $summary->count_out }} kali)</span></dd>
        </div>
        <div>
            <dt class="text-gray-600">Penyesuaian</dt>
            <dd class="font-medium tabular-nums">{{ qty($summary->total_adjustment) }} {{ $unit }} <span class="font-normal text-gray-600">({{ $summary->count_adjustment }} kali)</span></dd>
        </div>
    </dl>

    @if ($summary->opening_source === 'manual')
        <p class="border-t border-gray-100 px-4 py-2 text-sm text-gray-700">
            Stok awal diset manual pada {{ dt($summary->opening_set_at) }}. Alasan: {{ $summary->opening_set_reason }}
        </p>
    @endif

    @if ($lines->isNotEmpty() || $adjustments->isNotEmpty())
        <details class="border-t border-gray-200" @if ($lines->count() + $adjustments->count() <= 3) open @endif>
            <summary class="flex min-h-11 cursor-pointer items-center px-4 text-sm font-medium text-red-700">Rincian transaksi ({{ $lines->count() + $adjustments->count() }})</summary>
            <div class="overflow-hidden">
                <table class="rtable">
                    <thead><tr><th>Waktu</th><th>Transaksi</th><th class="num">Jumlah</th><th class="num">Sebelum</th><th class="num">Sesudah</th><th>Penanggung jawab</th><th>PIC</th><th>Status</th></tr></thead>
                    <tbody>
                        @foreach ($lines as $line)
                            @php($t = $line->transaction)
                            @php($move = $line->movements->first())
                            <tr>
                                <td data-label="Waktu">{{ dt($t->transacted_at, 'H:i') }}</td>
                                <td data-label="Transaksi">
                                    <a href="{{ route('transactions.show', $t) }}" class="underline">{{ $t->transaction_no }}</a>
                                    <span class="{{ $t->type === 'in' ? 'tag-in' : 'tag-out' }} ml-1">{{ $t->typeLabel() }}</span>
                                    @if ($t->notes) <span class="block text-xs text-gray-600">{{ $t->notes }}</span> @endif
                                </td>
                                <td data-label="Jumlah" class="num">{{ qty($line->quantity) }} {{ $line->unit_abbreviation }}</td>
                                <td data-label="Sebelum" class="num">{{ $move ? qty($move->balance_before) : '-' }}</td>
                                <td data-label="Sesudah" class="num">{{ $move ? qty($move->balance_after) : '-' }}</td>
                                <td data-label="Penanggung jawab">{{ $t->counterparty_name }} → {{ $t->receiver_name }}</td>
                                <td data-label="PIC">{{ $t->recorder->name }}</td>
                                <td data-label="Status">{{ $t->isVoid() ? 'Dibatalkan' : 'Tercatat' }}</td>
                            </tr>
                        @endforeach
                        @foreach ($adjustments as $adj)
                            <tr>
                                <td data-label="Waktu">{{ dt($adj->adjusted_at, 'H:i') }}</td>
                                <td data-label="Transaksi">{{ $adj->kind === 'opening_correction' ? 'Koreksi stok awal' : 'Penyesuaian stok' }}
                                    <span class="block text-xs text-gray-600">{{ $adj->reason }}</span></td>
                                <td data-label="Jumlah" class="num">{{ $adj->difference > 0 ? '+' : '' }}{{ qty($adj->difference) }} {{ $unit }}</td>
                                <td data-label="Sebelum" class="num">{{ qty($adj->system_quantity) }}</td>
                                <td data-label="Sesudah" class="num">{{ qty($adj->counted_quantity) }}</td>
                                <td data-label="Penanggung jawab">-</td>
                                <td data-label="PIC">{{ $adj->actor->name }}</td>
                                <td data-label="Status">Tercatat</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    @endif
</section>
