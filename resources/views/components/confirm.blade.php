{{-- Modal konfirmasi berbasis <dialog> bawaan browser; dibuka lewat data-dialog-open="{id}". --}}
@props(['id', 'title', 'action', 'method' => 'POST', 'confirm' => 'Ya, lanjutkan', 'reason' => false])
<dialog id="{{ $id }}" class="m-auto w-[calc(100%-2rem)] max-w-md rounded-lg border border-gray-300 p-0 backdrop:bg-black/50" aria-labelledby="{{ $id }}-title">
    <form method="POST" action="{{ $action }}" data-once class="p-5">
        @csrf
        @if (! in_array($method, ['GET', 'POST']))
            @method($method)
        @endif
        <h2 id="{{ $id }}-title" class="text-lg font-semibold">{{ $title }}</h2>
        <div class="mt-2 text-sm text-gray-700">{{ $slot }}</div>
        @if ($reason)
            <div class="mt-4">
                <label for="{{ $id }}-reason" class="label">Alasan</label>
                <textarea id="{{ $id }}-reason" name="reason" rows="3" required minlength="5" maxlength="500" class="input"></textarea>
            </div>
        @endif
        <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <button type="button" class="btn-secondary" data-dialog-close>Batal</button>
            <button type="submit" class="btn-primary">{{ $confirm }}</button>
        </div>
    </form>
</dialog>
