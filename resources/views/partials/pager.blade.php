<div class="pager">
    <div>
        @if ($paginator->total() > 0)
            Showing <strong>{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</strong> of <strong>{{ number_format($paginator->total()) }}</strong> {{ $label ?? 'devices' }}
            @if ($paginator->hasPages())
                <span style="margin-left:6px">(Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }})</span>
            @endif
        @else
            0 {{ $label ?? 'devices' }}
        @endif
    </div>

    @if ($paginator->hasPages())
        @php
            $current = $paginator->currentPage();
            $last = $paginator->lastPage();
            $start = max(1, $current - 2);
            $end = min($last, $current + 2);
        @endphp
        <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
            <nav class="pager-links" aria-label="Pagination">
                <a class="page-btn {{ $paginator->onFirstPage() ? 'disabled' : '' }}" href="{{ $paginator->url(1) }}" title="First page">&laquo;</a>
                <a class="page-btn {{ $paginator->onFirstPage() ? 'disabled' : '' }}" href="{{ $paginator->previousPageUrl() ?? '#' }}">Prev</a>

                @if ($start > 1)
                    <a class="page-btn" href="{{ $paginator->url(1) }}">1</a>
                    @if ($start > 2) <span class="page-dots">…</span> @endif
                @endif

                @for ($page = $start; $page <= $end; $page++)
                    <a class="page-btn {{ $page === $current ? 'active' : '' }}" href="{{ $paginator->url($page) }}">{{ $page }}</a>
                @endfor

                @if ($end < $last)
                    @if ($end < $last - 1) <span class="page-dots">…</span> @endif
                    <a class="page-btn" href="{{ $paginator->url($last) }}">{{ $last }}</a>
                @endif

                <a class="page-btn {{ $paginator->hasMorePages() ? '' : 'disabled' }}" href="{{ $paginator->nextPageUrl() ?? '#' }}">Next</a>
                <a class="page-btn {{ $paginator->hasMorePages() ? '' : 'disabled' }}" href="{{ $paginator->url($last) }}" title="Last page">&raquo;</a>
            </nav>

            <form method="GET" style="display:flex;align-items:center;gap:5px;margin:0">
                @foreach (request()->except('page') as $key => $val)
                    @if (is_scalar($val))
                        <input type="hidden" name="{{ $key }}" value="{{ $val }}">
                    @endif
                @endforeach
                <label for="jump-page" style="margin:0;font-size:.8rem;color:var(--adm-muted)">Go to</label>
                <input
                    id="jump-page"
                    type="number"
                    name="page"
                    min="1"
                    max="{{ $last }}"
                    value="{{ $current }}"
                    style="width:58px !important;padding:5px 8px;border:1px solid var(--adm-border);border-radius:8px;font-size:.82rem;text-align:center"
                >
                <button type="submit" class="a-btn a-btn-ghost a-btn-sm">Go</button>
            </form>
        </div>
    @endif
</div>
