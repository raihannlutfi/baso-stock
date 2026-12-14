<x-layouts.app title="Ganti password">
    <x-page-header title="Ganti password" />

    @if ($forced)
        <x-alert type="warning" class="mb-4 max-w-md">Password Anda masih sementara. Ganti dengan password baru sebelum melanjutkan.</x-alert>
    @endif

    <form method="POST" action="{{ route('password.update') }}" class="card card-body max-w-md space-y-4" data-once>
        @csrf @method('PUT')
        <x-field label="Password saat ini" name="current_password">
            <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="input">
        </x-field>
        <x-field label="Password baru" name="password" hint="Minimal 8 karakter.">
            <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" class="input">
        </x-field>
        <x-field label="Ulangi password baru" name="password_confirmation">
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input">
        </x-field>
        <button type="submit" class="btn-primary">Simpan password</button>
    </form>
</x-layouts.app>
