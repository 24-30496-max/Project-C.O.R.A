@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <span class="btn btn-sm is-disabled" aria-disabled="true">Newer</span>
        @else
            <a class="btn btn-sm" href="{{ $paginator->previousPageUrl() }}" rel="prev">Newer</a>
        @endif
        @if ($paginator->hasMorePages())
            <a class="btn btn-sm" href="{{ $paginator->nextPageUrl() }}" rel="next">Older</a>
        @else
            <span class="btn btn-sm is-disabled" aria-disabled="true">Older</span>
        @endif
    </nav>
@endif
