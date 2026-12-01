@if ($paginator->hasPages())
    <nav class="flex items-center justify-between gap-3 mt-4" role="navigation" aria-label="Halaman">
        @if ($paginator->onFirstPage())
            <span class="btn btn-o opacity-40 pointer-events-none"><i class="bi bi-chevron-left"></i> Sebelumnya</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="btn btn-o"><i class="bi bi-chevron-left"></i> Sebelumnya</a>
        @endif

        <span class="mut">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="btn btn-o">Berikutnya <i class="bi bi-chevron-right"></i></a>
        @else
            <span class="btn btn-o opacity-40 pointer-events-none">Berikutnya <i class="bi bi-chevron-right"></i></span>
        @endif
    </nav>
@endif
