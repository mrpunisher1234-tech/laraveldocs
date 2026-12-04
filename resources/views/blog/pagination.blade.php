@if ($paginator->hasPages())
<nav class="blog-pagination-nav" role="navigation" aria-label="صفحه‌بندی مقالات">
    @if ($paginator->onFirstPage())
        <span class="blog-page is-disabled">قبلی</span>
    @else
        <a href="{{ $paginator->previousPageUrl() }}" class="blog-page" rel="prev">قبلی</a>
    @endif

    @foreach ($elements as $element)
        @if (is_string($element))
            <span class="blog-page is-ellipsis">{{ $element }}</span>
        @endif

        @if (is_array($element))
            @foreach ($element as $page => $url)
                @if ($page == $paginator->currentPage())
                    <span class="blog-page is-current" aria-current="page">{{ \App\Support\Persian::digits($page) }}</span>
                @else
                    <a href="{{ $url }}" class="blog-page">{{ \App\Support\Persian::digits($page) }}</a>
                @endif
            @endforeach
        @endif
    @endforeach

    @if ($paginator->hasMorePages())
        <a href="{{ $paginator->nextPageUrl() }}" class="blog-page" rel="next">بعدی</a>
    @else
        <span class="blog-page is-disabled">بعدی</span>
    @endif
</nav>
@endif
