@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Halaman" class="mt-6 flex flex-wrap items-center justify-center gap-2">
        @if ($paginator->onFirstPage())
            <span class="inline-flex min-h-[44px] items-center rounded-full bg-white px-4 text-sm font-bold text-ink-400">Sebelumnya</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex min-h-[44px] items-center rounded-full bg-white px-4 text-sm font-bold hover:bg-mint-100">Sebelumnya</a>
        @endif
        <span class="px-2 text-sm text-ink-600">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex min-h-[44px] items-center rounded-full bg-forest-700 px-4 text-sm font-bold text-white hover:bg-forest-600">Berikutnya</a>
        @else
            <span class="inline-flex min-h-[44px] items-center rounded-full bg-white px-4 text-sm font-bold text-ink-400">Berikutnya</span>
        @endif
    </nav>
@endif
