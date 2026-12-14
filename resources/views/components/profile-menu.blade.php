@props(['user'])
@php
    $initials = collect(preg_split('/\s+/', trim($user->name)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp
<details class="relative" data-profile-menu>
    <summary class="flex min-h-11 cursor-pointer list-none items-center gap-2.5 rounded-md px-2 text-sm text-gray-800 hover:bg-gray-100 [&::-webkit-details-marker]:hidden">
        <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-red-700 text-xs font-semibold text-white" aria-hidden="true">
            {{ $initials ?: 'U' }}
        </span>
        <span class="hidden text-left leading-tight sm:block">
            <span class="block max-w-36 truncate font-medium text-gray-900">{{ $user->name }}</span>
            <span class="block text-xs text-gray-600">{{ $user->roleLabel() }}</span>
        </span>
        <x-icon name="chevron-down" class="size-4 text-gray-600" />
    </summary>

    <div class="absolute right-0 z-40 mt-2 w-60 rounded-lg border border-gray-200 bg-white py-1 shadow-sm">
        <div class="border-b border-gray-200 px-3 py-2.5">
            <p class="truncate text-sm font-semibold text-gray-900">{{ $user->name }}</p>
            <p class="truncate text-xs text-gray-600">{{ $user->roleLabel() }} · {{ $user->username }}</p>
        </div>

        <div class="p-1">
            <a href="{{ route('password.edit') }}" class="nav-link" @if (request()->routeIs('password.*')) aria-current="page" @endif>
                <x-icon name="lock" /> Ganti password
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="nav-link w-full text-red-700 hover:bg-red-50">
                    <x-icon name="log-out" /> Keluar
                </button>
            </form>
        </div>
    </div>
</details>
