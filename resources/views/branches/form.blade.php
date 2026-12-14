<x-layouts.app :title="$branch->exists ? 'Ubah cabang' : 'Tambah cabang'">
    <x-page-header :title="$branch->exists ? 'Ubah cabang' : 'Tambah cabang'" />

    <form method="POST" action="{{ $branch->exists ? route('branches.update', $branch) : route('branches.store') }}" class="card card-body max-w-xl space-y-4" data-once>
        @csrf
        @if ($branch->exists) @method('PUT') @endif

        <x-field label="Kode" name="code" :hint="$codeLocked ? 'Terkunci karena sudah ada transaksi.' : 'Huruf/angka, maksimal 10, mis. PST.'">
            <input id="code" name="code" type="text" required maxlength="10" value="{{ old('code', $branch->code) }}" @disabled($codeLocked) class="input uppercase @error('code') input-invalid @enderror">
        </x-field>
        <x-field label="Nama" name="name">
            <input id="name" name="name" type="text" required maxlength="100" value="{{ old('name', $branch->name) }}" class="input @error('name') input-invalid @enderror">
        </x-field>
        <x-field label="Alamat (opsional)" name="address">
            <input id="address" name="address" type="text" maxlength="255" value="{{ old('address', $branch->address) }}" class="input">
        </x-field>
        <label class="flex min-h-11 items-center gap-3 text-sm">
            <input type="checkbox" name="is_active" value="1" class="size-5 accent-red-700" @checked(old('is_active', $branch->is_active))>
            <span>Cabang aktif</span>
        </label>
        <div class="flex flex-col-reverse gap-2 sm:flex-row">
            <a href="{{ route('branches.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">Simpan</button>
        </div>
    </form>
</x-layouts.app>
