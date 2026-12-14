@props(['title', 'subtitle' => null])
<div class="mb-4 flex flex-wrap items-start justify-between gap-3 md:mb-6">
    <div class="min-w-0">
        <h1 class="text-xl font-semibold text-gray-900 md:text-2xl">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-1 text-sm text-gray-600">{{ $subtitle }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap gap-2">{{ $actions }}</div>
    @endisset
</div>
