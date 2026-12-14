<x-layouts.app title="Pengguna">
    <x-page-header title="Pengguna" subtitle="Akun Admin dan PIC.">
        <x-slot:actions>
            <a href="{{ route('users.create') }}" class="btn-primary"><x-icon name="plus" /> Tambah akun</a>
        </x-slot:actions>
    </x-page-header>

    <form method="GET" class="mb-4 grid gap-3 sm:grid-cols-[1fr_9rem_10rem_auto]">
        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama atau username" aria-label="Cari" class="input">
        <select name="role" class="input" aria-label="Peran">
            <option value="">Semua peran</option>
            @if (auth()->user()->isOwner()) <option value="admin" @selected(($filters['role'] ?? '') === 'admin')>Admin</option> @endif
            <option value="pic" @selected(($filters['role'] ?? '') === 'pic')>PIC</option>
        </select>
        <select name="status" class="input" aria-label="Status">
            <option value="">Semua status</option>
            <option value="active" @selected(($filters['status'] ?? '') === 'active')>Aktif</option>
            <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Nonaktif</option>
            <option value="locked" @selected(($filters['status'] ?? '') === 'locked')>Terkunci</option>
        </select>
        <button class="btn-secondary"><x-icon name="search" /> Cari</button>
    </form>

    @if ($users->isEmpty())
        <x-empty title="Belum ada akun" text="Tambahkan akun PIC untuk mulai mencatat transaksi." />
    @else
        <div class="table-wrap">
            <table class="rtable">
                <thead><tr><th>Nama</th><th>Username</th><th>Peran</th><th>Cabang</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @foreach ($users as $u)
                        <tr>
                            <td data-label="Nama" class="font-medium">{{ $u->name }}</td>
                            <td data-label="Username">{{ $u->username }}</td>
                            <td data-label="Peran">{{ $u->roleLabel() }}</td>
                            <td data-label="Cabang">{{ $u->branch?->name ?? 'Semua cabang' }}</td>
                            <td data-label="Status">
                                @if (! $u->is_active) <span class="tag-neutral">Nonaktif</span>
                                @elseif ($u->isLocked()) <span class="tag-warn">Terkunci</span>
                                @elseif ($u->must_change_password) <span class="tag-warn">Password sementara</span>
                                @else <span class="tag-in">Aktif</span> @endif
                            </td>
                            <td data-label="" class="md:text-right">
                                <a href="{{ route('users.edit', $u) }}" class="btn-secondary btn-sm"><x-icon name="pencil" class="size-4" /> Kelola</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $users->links() }}
    @endif
</x-layouts.app>
