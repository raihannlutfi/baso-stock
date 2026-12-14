<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($title) ? $title.' · ' : '' }}BASO STOCK</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo.jpg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
@php($user = auth()->user())

<div class="min-h-screen lg:flex">
    <aside id="main-nav" data-nav class="fixed inset-x-0 top-14 z-20 hidden max-h-[calc(100vh-3.5rem)] overflow-y-auto border-b border-gray-200 bg-white shadow-sm lg:sticky lg:top-0 lg:z-auto lg:flex lg:h-screen lg:max-h-none lg:w-64 lg:shrink-0 lg:flex-col lg:border-b-0 lg:border-r lg:shadow-none">
        <div class="hidden h-14 items-center gap-2.5 border-b border-gray-200 px-5 lg:flex">
            <img src="{{ asset('images/logo.jpg') }}" alt="Logo Baso Solo Swalayan" class="size-8 shrink-0 rounded-full object-contain">
            <span class="text-lg font-bold text-red-700">BASO STOCK</span>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-3" aria-label="Menu utama">
            @include('layouts.nav')
        </nav>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-30 flex h-14 items-center gap-3 border-b border-gray-200 bg-white px-4 md:px-8">
            <button type="button" class="btn-secondary btn-sm !px-2 lg:hidden" data-nav-toggle aria-expanded="false" aria-controls="main-nav" aria-label="Menu">
                <x-icon name="menu" />
            </button>
            <span class="flex items-center gap-2 lg:hidden">
                <img src="{{ asset('images/logo.jpg') }}" alt="Logo Baso Solo Swalayan" class="size-7 shrink-0 rounded-full object-contain">
                <span class="font-semibold text-red-700">BASO STOCK</span>
            </span>

            @if ($activeBranch)
                <span class="hidden truncate text-sm font-medium text-gray-700 lg:inline">{{ $activeBranch->name }}</span>
            @endif

            <div class="ml-auto flex items-center gap-1">
                @can('review-transaction-requests')
                    <a href="{{ route('requests.index') }}" class="relative flex size-11 items-center justify-center rounded-md text-gray-700 hover:bg-gray-100" aria-label="Notifikasi permintaan izin ({{ $pendingRequestCount }})">
                        <x-icon name="bell" />
                        @if ($pendingRequestCount > 0)
                            <span class="absolute right-1.5 top-1.5 flex min-w-5 items-center justify-center rounded-full bg-red-700 px-1 text-[11px] font-semibold leading-5 text-white tabular-nums">
                                {{ $pendingRequestCount > 99 ? '99+' : $pendingRequestCount }}
                            </span>
                        @endif
                    </a>
                @endcan
                <x-profile-menu :user="$user" />
            </div>
        </header>

        <main class="min-w-0 flex-1 px-4 py-5 md:px-8 md:py-8">
            <div class="mx-auto max-w-6xl">
                @if ($branchOptions->isNotEmpty())
                    <form method="POST" action="{{ route('branch.switch') }}" class="mb-5 flex flex-wrap items-center gap-2">
                        @csrf
                        <label for="branch-switch" class="text-sm font-medium text-gray-800">Cabang</label>
                        <select id="branch-switch" name="branch" class="input !w-auto min-w-48" data-autosubmit>
                            <option value="all" @selected(! $activeBranch)>Semua Cabang</option>
                            @foreach ($branchOptions as $branch)
                                <option value="{{ $branch->id }}" @selected($activeBranch?->id === $branch->id)>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                        <noscript><button class="btn-secondary btn-sm">Pilih</button></noscript>
                    </form>
                @endif

                <div class="mb-4 space-y-3 empty:hidden">
                    @if (session('success')) <x-alert type="success">{{ session('success') }}</x-alert> @endif
                    @if (session('error')) <x-alert type="error">{{ session('error') }}</x-alert> @endif
                    @if (session('temp_password'))
                        <x-alert type="warning">
                            Password sementara (hanya tampil sekali, catat sekarang):
                            <code class="ml-1 select-all rounded border border-amber-700 bg-white px-2 py-0.5 font-mono text-base font-semibold text-gray-900">{{ session('temp_password') }}</code>
                        </x-alert>
                    @endif
                </div>

                {{ $slot }}
            </div>
        </main>
    </div>
</div>
</body>
</html>
