@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <span class="btn btn-sm is-disabled" aria-disabled="true">&larr; Newer</span>
        @else
            <a class="btn btn-sm" href="{{ $paginator->previousPageUrl() }}" rel="prev">&larr; Newer</a>
        @endif
        <span class="small muted" aria-current="page">Page {{ $paginator->currentPage() }}</span>
        @if ($paginator->hasMorePages())
            <a class="btn btn-sm" href="{{ $paginator->nextPageUrl() }}" rel="next">Older &rarr;</a>
        @else
            <span class="btn btn-sm is-disabled" aria-disabled="true">Older &rarr;</span>
        @endif
    </nav>
@endif
