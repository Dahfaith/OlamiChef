@if ($paginator->hasPages())
    <nav aria-label="Pages" class="flex flex-wrap items-center justify-between gap-3">
        @if ($paginator->onFirstPage())
            <span class="btn-secondary btn-sm opacity-40" aria-disabled="true">Previous</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn-secondary btn-sm">Previous</a>
        @endif
        <span class="text-sm text-muted">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn-secondary btn-sm">Next</a>
        @else
            <span class="btn-secondary btn-sm opacity-40" aria-disabled="true">Next</span>
        @endif
    </nav>
@endif
