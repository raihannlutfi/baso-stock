<x-layouts.app :title="$distributor->exists ? 'Ubah distributor' : 'Tambah distributor'">
    <x-page-header :title="$distributor->exists ? 'Ubah distributor' : 'Tambah distributor'" />

    <form method="POST" action="{{ $distributor->exists ? route('distributors.update', $distributor) : route('distributors.store') }}" class="card card-body max-w-xl space-y-4" data-once>
        @csrf
        @if ($distributor->exists) @method('PUT') @endif

        <x-field label="Nama distributor" name="name">
            <input id="name" name="name" type="text" required maxlength="150" value="{{ old('name', $distributor->name) }}" class="input @error('name') input-invalid @enderror">
        </x-field>

        <x-field label="Lokasi" name="location">
            <input id="location" name="location" type="text" maxlength="255" value="{{ old('location', $distributor->location) }}" class="input @error('location') input-invalid @enderror">
        </x-field>

        <x-field label="Kontak" name="contact" hint="Nomor telepon, WhatsApp, atau email.">
            <input id="contact" name="contact" type="text" maxlength="100" value="{{ old('contact', $distributor->contact) }}" class="input @error('contact') input-invalid @enderror">
        </x-field>

        @if ($distributor->exists)
            <label class="flex min-h-11 items-center gap-3 text-sm">
                <input type="checkbox" name="is_active" value="1" class="size-5 accent-red-700" @checked(old('is_active', $distributor->is_active))>
                <span>Distributor aktif</span>
            </label>
        @endif

        <div class="flex flex-col-reverse gap-2 sm:flex-row">
            <a href="{{ route('distributors.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">Simpan</button>
        </div>
    </form>
</x-layouts.app>
