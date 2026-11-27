@php
    $currentPage = $paginator->currentPage();
    $lastPage = $paginator->lastPage();
    $pageWindow = collect(range(1, $lastPage))
        ->filter(fn (int $page): bool => $page === 1 || $page === $lastPage || abs($page - $currentPage) <= 1)
        ->values();
@endphp

<div class="sa-pagination-bar">
    <div class="sa-pagination-meta">
        <span>
            Showing <strong>{{ $paginator->firstItem() ?? 0 }}</strong>–<strong>{{ $paginator->lastItem() ?? 0 }}</strong>
            of <strong>{{ $paginator->total() }}</strong> {{ $itemLabel }}
        </span>

        <form method="GET" action="{{ $route }}" class="sa-per-page-form">
            @foreach ($hiddenParams ?? [] as $param => $value)
                @if (filled($value))
                    <input type="hidden" name="{{ $param }}" value="{{ $value }}">
                @endif
            @endforeach
            <label for="{{ $perPageInputId }}" class="mb-0 text-muted small">Rows:</label>
            <select id="{{ $perPageInputId }}" name="per_page" class="sa-per-page-select" onchange="this.form.submit()">
                @foreach ([10, 15, 25, 50] as $size)
                    <option value="{{ $size }}" @selected(($perPage ?? 10) === $size)>{{ $size }}</option>
                @endforeach
            </select>
        </form>
    </div>

    @if ($paginator->total() > 0)
        <nav aria-label="{{ $ariaLabel }}">
            <ul class="sa-pagination">
                {{-- Previous --}}
                <li>
                    @if ($paginator->onFirstPage())
                        <span class="sa-page-link is-disabled" aria-disabled="true" aria-label="Previous page">
                            <i class="mdi mdi-chevron-left"></i>
                            <span>Prev</span>
                        </span>
                    @else
                        <a href="{{ $paginator->previousPageUrl() }}" class="sa-page-link" rel="prev" aria-label="Previous page">
                            <i class="mdi mdi-chevron-left"></i>
                            <span>Prev</span>
                        </a>
                    @endif
                </li>

                {{-- Page Numbers --}}
                @php $prevPrinted = null; @endphp
                @foreach ($pageWindow as $page)
                    @if ($prevPrinted !== null && $page - $prevPrinted > 1)
                        <li><span class="sa-page-ellipsis" aria-hidden="true">&hellip;</span></li>
                    @endif
                    <li>
                        @if ($page === $currentPage)
                            <span class="sa-page-link is-active" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $paginator->url($page) }}" class="sa-page-link">{{ $page }}</a>
                        @endif
                    </li>
                    @php $prevPrinted = $page; @endphp
                @endforeach

                {{-- Next --}}
                <li>
                    @if ($paginator->hasMorePages())
                        <a href="{{ $paginator->nextPageUrl() }}" class="sa-page-link" rel="next" aria-label="Next page">
                            <span>Next</span>
                            <i class="mdi mdi-chevron-right"></i>
                        </a>
                    @else
                        <span class="sa-page-link is-disabled" aria-disabled="true" aria-label="Next page">
                            <span>Next</span>
                            <i class="mdi mdi-chevron-right"></i>
                        </span>
                    @endif
                </li>
            </ul>
        </nav>
    @endif
</div>
