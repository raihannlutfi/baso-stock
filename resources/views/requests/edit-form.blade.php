@php($isOut = $transaction->type === 'out')
<x-layouts.app :title="'Ajukan edit · '.$transaction->transaction_no">
    <x-page-header :title="'Ajukan edit '.$transaction->transaction_no" subtitle="Perubahan akan diterapkan setelah disetujui Owner." />

    <form method="POST" action="{{ route('requests.edit.store', $transaction) }}" class="space-y-5">
        @csrf

        <section class="card card-body grid gap-4 md:grid-cols-2">
            <x-field :label="$isOut ? 'Pengambil barang' : 'Pengantar barang'" name="counterparty_name">
                <input id="counterparty_name" name="counterparty_name" type="text" required maxlength="100"
                       value="{{ old('counterparty_name', $transaction->counterparty_name) }}" class="input @error('counterparty_name') input-invalid @enderror">
            </x-field>
            <x-field label="Penerima" name="receiver_name">
                <input id="receiver_name" name="receiver_name" type="text" required maxlength="100"
                       value="{{ old('receiver_name', $transaction->receiver_name) }}" class="input @error('receiver_name') input-invalid @enderror">
            </x-field>
            <x-field label="Keterangan (opsional)" name="notes">
                <textarea id="notes" name="notes" rows="2" maxlength="1000" class="input @error('notes') input-invalid @enderror">{{ old('notes', $transaction->notes) }}</textarea>
            </x-field>
            <x-field label="Alasan edit (wajib)" name="reason" hint="Jelaskan ke Owner mengapa transaksi ini perlu diubah.">
                <textarea id="reason" name="reason" rows="2" required minlength="5" maxlength="500" class="input @error('reason') input-invalid @enderror">{{ old('reason') }}</textarea>
            </x-field>
        </section>

        <section class="card" data-items-form data-type="edit"
                 data-options="{{ json_encode($options) }}" data-old="{{ json_encode(old('items', $initialLines)) }}">
            <div class="flex items-center justify-between border-b border-gray-200 px-4 py-3">
                <h2 class="font-semibold">Barang</h2>
                <button type="button" class="btn-secondary btn-sm" data-add-row><x-icon name="plus" class="size-4" /> Tambah barang</button>
            </div>

            <div class="divide-y divide-gray-200" data-items-list></div>
            <p class="px-4 py-6 text-sm text-gray-600" data-items-empty hidden>Belum ada barang. Tekan "Tambah barang".</p>

            @error('items') <p class="field-error px-4 pb-3">{{ $message }}</p> @enderror
            @foreach ($errors->get('items.*') as $messages)
                <p class="field-error px-4 pb-3">{{ $messages[0] }}</p>
            @endforeach

            <template>
                <div class="grid gap-3 p-4 sm:grid-cols-[1fr_11rem_auto] sm:items-end" data-item-row>
                    <div class="min-w-0">
                        <label class="label">Barang</label>
                        <select name="items[__INDEX__][item_id]" required class="input"><option value="">Pilih barang</option></select>
                        <p class="hint" data-item-meta></p>
                    </div>
                    <div>
                        <label class="label">Jumlah <span data-item-unit class="text-gray-600"></span></label>
                        <input name="items[__INDEX__][quantity]" type="number" required min="0.001" step="1" inputmode="decimal" class="input">
                    </div>
                    <button type="button" class="btn-secondary" data-remove-row aria-label="Hapus baris"><x-icon name="trash" /></button>
                </div>
            </template>
        </section>

        <div class="flex flex-col-reverse gap-2 sm:flex-row">
            <a href="{{ route('transactions.show', $transaction) }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">Kirim permintaan ke Owner</button>
        </div>
    </form>
</x-layouts.app>
