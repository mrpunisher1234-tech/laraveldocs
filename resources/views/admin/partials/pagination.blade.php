@if ($paginator->hasPages())
<nav class="pagination" aria-label="صفحه‌بندی">
    @if ($paginator->onFirstPage())
    <span class="disabled">قبلی</span>
    @else
    <a href="{{ $paginator->previousPageUrl() }}" rel="prev">قبلی</a>
    @endif

    @foreach ($elements as $element)
        @if (is_string($element))
        <span class="disabled">{{ $element }}</span>
        @endif
        @if (is_array($element))
            @foreach ($element as $page => $url)
                @if ($page == $paginator->currentPage())
                <span class="current" aria-current="page">{{ \App\Support\Persian::digits($page) }}</span>
                @else
                <a href="{{ $url }}">{{ \App\Support\Persian::digits($page) }}</a>
                @endif
            @endforeach
        @endif
    @endforeach

    @if ($paginator->hasMorePages())
    <a href="{{ $paginator->nextPageUrl() }}" rel="next">بعدی</a>
    @else
    <span class="disabled">بعدی</span>
    @endif
</nav>
@endif
