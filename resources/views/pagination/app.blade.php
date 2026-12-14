@if ($paginator->hasPages())
    <nav class="mt-4 flex items-center justify-between gap-3 text-sm" aria-label="Halaman">
        @if ($paginator->onFirstPage())
            <span class="btn-secondary btn-sm opacity-50" aria-disabled="true"><x-icon name="chevron-left" class="size-4" /> Sebelumnya</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn-secondary btn-sm"><x-icon name="chevron-left" class="size-4" /> Sebelumnya</a>
        @endif

        <span class="text-gray-700">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn-secondary btn-sm">Berikutnya <x-icon name="chevron-right" class="size-4" /></a>
        @else
            <span class="btn-secondary btn-sm opacity-50" aria-disabled="true">Berikutnya <x-icon name="chevron-right" class="size-4" /></span>
        @endif
    </nav>
@endif
