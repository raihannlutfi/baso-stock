<section class="card">
    <h2 class="border-b border-gray-200 px-4 py-3 font-semibold">Akun terkunci atau perlu ganti password</h2>
    @forelse ($accountsNeedingAttention as $account)
        <a href="{{ route('users.edit', $account) }}" class="flex items-center justify-between gap-3 border-t border-gray-100 px-4 py-3 text-sm first:border-t-0 hover:bg-gray-50">
            <span class="min-w-0 truncate">{{ $account->name }} <span class="text-gray-600">({{ $account->roleLabel() }})</span></span>
            <span class="tag-warn shrink-0">{{ $account->isLocked() ? 'Terkunci' : 'Password sementara' }}</span>
        </a>
    @empty
        <p class="px-4 py-6 text-sm text-gray-600">Tidak ada akun yang perlu ditangani.</p>
    @endforelse
</section>
