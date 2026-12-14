@php($exists = $target->exists)
<x-layouts.app :title="$exists ? 'Kelola akun' : 'Tambah akun'">
    <x-page-header :title="$exists ? $target->name : 'Tambah akun'" :subtitle="$exists ? $target->roleLabel().' · '.$target->username : null" />

    <form method="POST" action="{{ $exists ? route('users.update', $target) : route('users.store') }}" class="card card-body max-w-xl space-y-4" data-once>
        @csrf
        @if ($exists) @method('PUT') @endif

        @unless ($exists)
            <x-field label="Peran" name="role">
                <select id="role" name="role" required class="input">
                    <option value="pic" @selected(old('role', 'pic') === 'pic')>PIC</option>
                    @if ($canCreateAdmin) <option value="admin" @selected(old('role') === 'admin')>Admin</option> @endif
                </select>
            </x-field>
            <x-field label="Username" name="username" hint="Huruf, angka, strip, garis bawah. Dipakai untuk masuk.">
                <input id="username" name="username" type="text" required minlength="3" maxlength="50" autocapitalize="none" value="{{ old('username') }}" class="input @error('username') input-invalid @enderror">
            </x-field>
        @endunless

        <x-field label="Nama lengkap" name="name">
            <input id="name" name="name" type="text" required maxlength="100" value="{{ old('name', $target->name) }}" class="input @error('name') input-invalid @enderror">
        </x-field>
        <x-field label="Email (opsional)" name="email">
            <input id="email" name="email" type="email" maxlength="150" value="{{ old('email', $target->email) }}" class="input @error('email') input-invalid @enderror">
        </x-field>

        @if ($fixedBranch)
            <p class="text-sm text-gray-700">Cabang: {{ $branches->firstWhere('id', $fixedBranch)?->name }}</p>
        @else
            <x-field label="Cabang" name="branch_id" hint="Wajib untuk PIC. Kosongkan pada Admin untuk akses semua cabang.">
                <select id="branch_id" name="branch_id" class="input">
                    <option value="">Semua cabang (hanya Admin)</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected(old('branch_id', $target->branch_id) == $branch->id)>{{ $branch->name }}</option>
                    @endforeach
                </select>
            </x-field>
        @endif

        <div class="flex flex-col-reverse gap-2 sm:flex-row">
            <a href="{{ route('users.index') }}" class="btn-secondary">Kembali</a>
            <button type="submit" class="btn-primary">{{ $exists ? 'Simpan' : 'Buat akun' }}</button>
        </div>
    </form>

    @if ($exists)
        @can('setPermissions', $target)
            <form method="POST" action="{{ route('users.permissions', $target) }}" class="card card-body mt-6 max-w-xl space-y-2" data-once>
                @csrf @method('PUT')
                <h2 class="font-semibold">Izin Admin</h2>
                @foreach ($permissionLabels as $code => $label)
                    <label class="flex min-h-11 items-center gap-3 text-sm">
                        <input type="checkbox" name="permissions[]" value="{{ $code }}" class="size-5 accent-red-700" @checked(in_array($code, $target->permissions ?? []))>
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
                <p class="hint">Unduh laporan hanya berlaku bila "Lihat laporan" juga dipilih.</p>
                <button type="submit" class="btn-primary self-start">Simpan izin</button>
            </form>
        @endcan

        <section class="card card-body mt-6 max-w-xl">
            <h2 class="mb-3 font-semibold">Tindakan akun</h2>
            <div class="flex flex-wrap gap-2">
                @if ($target->isLocked())
                    <form method="POST" action="{{ route('users.unlock', $target) }}">@csrf<button class="btn-secondary">Buka kunci</button></form>
                @endif
                <button type="button" class="btn-secondary" data-dialog-open="reset-dialog">Reset password</button>
                <button type="button" class="btn-secondary" data-dialog-open="logout-dialog">Paksa keluar</button>
                <button type="button" class="btn-danger" data-dialog-open="toggle-dialog">{{ $target->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
            </div>
        </section>

        <x-confirm id="reset-dialog" title="Reset password?" :action="route('users.reset', $target)" confirm="Reset password">
            Password sementara baru dibuat dan ditampilkan sekali. Semua sesi pengguna diakhiri.
        </x-confirm>
        <x-confirm id="logout-dialog" title="Paksa keluar?" :action="route('users.force-logout', $target)" confirm="Paksa keluar">
            Semua sesi aktif {{ $target->name }} diakhiri.
        </x-confirm>
        <x-confirm id="toggle-dialog" :title="$target->is_active ? 'Nonaktifkan akun?' : 'Aktifkan akun?'" :action="route('users.toggle', $target)" method="PATCH" :confirm="$target->is_active ? 'Nonaktifkan' : 'Aktifkan'">
            Akun tidak dihapus; riwayat tetap tersimpan.
        </x-confirm>
    @endif
</x-layouts.app>
