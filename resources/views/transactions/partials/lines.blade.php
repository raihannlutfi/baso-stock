{{-- Stok sebelum/sesudah diambil dari ledger (pergerakan awal in/out), bukan dihitung ulang. --}}
<ul class="space-y-1 text-sm">
    @foreach ($transaction->items as $line)
        @php($move = $line->movements->firstWhere('movement_type', $transaction->type))
        <li>
            <span class="font-medium">{{ $line->item->name }}</span>
            <span class="{{ $transaction->type === 'in' ? 'text-green-800' : 'text-red-800' }}">
                {{ $transaction->type === 'in' ? '+' : '-' }}{{ qty($line->quantity) }} {{ $line->unit_abbreviation }}
            </span>
            @if ($move)
                <span class="text-gray-600">({{ qty($move->balance_before) }} → {{ qty($move->balance_after) }})</span>
            @endif
        </li>
    @endforeach
</ul>
