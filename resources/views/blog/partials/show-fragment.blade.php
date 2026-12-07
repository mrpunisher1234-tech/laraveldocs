<article class="blog-article-wrap">
    <a @if (! empty($promoBannerUrl)) href="{{ $promoBannerUrl }}" target="_blank" rel="noopener noreferrer" @else aria-disabled="true" @endif
       class="promo-banner"
       aria-label="خرید افزونه وردپرس به اپلیکیشن موبایل از سایت راست‌چین">
        <img src="{{ asset('images/bg.png') }}" alt="" width="940" height="340" class="promo-banner-bg" aria-hidden="true">
        <span class="promo-banner-overlay" aria-hidden="true"></span>
        <span class="promo-banner-inner">
            <span class="promo-banner-text">خرید افزونه وردپرس به اپلیکیشن موبایل از سایت راست‌چین</span>
            <span class="promo-banner-btn">مشاهده و خرید</span>
        </span>
    </a>

    <header class="blog-post-head">
        <div class="blog-post-topbar">
            <nav class="blog-breadcrumb" aria-label="مسیر صفحه">
                <a href="{{ route('blog.index') }}">وبلاگ</a>
                @if (! empty($post->category))
                    <span aria-hidden="true">/</span>
                    <a href="{{ route('blog.index', ['category' => $post->category]) }}">{{ $post->category }}</a>
                @endif
            </nav>

            <a href="{{ route('blog.index') }}" class="download-btn blog-post-back">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                <span>بازگشت به وبلاگ</span>
            </a>

            @if (! empty($post->category))
                <span class="blog-card-badge">{{ $post->category }}</span>
            @endif

            <span class="blog-post-date">منتشر شده در {{ \App\Support\Persian::date($post->published_at ?? $post->created_at) }}</span>

            <span class="blog-post-readtime">{{ \App\Support\Persian::digits($post->readingMinutes()) }} دقیقه مطالعه</span>
        </div>

        <h1 class="blog-post-title">{{ $post->title }}</h1>

        @if (! empty($post->summary))
            <p class="blog-post-summary">{{ $post->summary }}</p>
        @endif

        @if ($coverImage)
            <div class="blog-post-cover" data-media-frame>
                <img src="{{ $coverImage }}" alt="{{ $post->title }}" decoding="async">
            </div>
        @endif
    </header>

    <div class="doc-body blog-post-body">
        {!! $post->renderedContent() !!}
    </div>

    <footer class="blog-post-footer">
        <a href="{{ route('blog.index') }}" class="download-btn">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
            <span>بازگشت به همه مقالات وبلاگ</span>
        </a>
    </footer>

    @if ($prevPost || $nextPost)
    <nav class="doc-pager" aria-label="مقاله‌های قبل و بعد">
        @if ($prevPost)
            <a href="{{ route('blog.show', ['post' => $prevPost->slug]) }}" class="pager-card pager-prev" rel="prev">
                <span class="pager-label">مقاله قبلی</span>
                <span class="pager-title">{{ $prevPost->title }}</span>
            </a>
        @endif
        @if ($nextPost)
            <a href="{{ route('blog.show', ['post' => $nextPost->slug]) }}" class="pager-card pager-next" rel="next">
                <span class="pager-label">مقاله بعدی</span>
                <span class="pager-title">{{ $nextPost->title }}</span>
            </a>
        @endif
    </nav>
    @endif
</article>
