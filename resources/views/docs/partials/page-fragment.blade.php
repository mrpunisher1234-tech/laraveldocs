@php
    // نشانی بنر از پنل ادمین (تنظیمات دانلود) خوانده می‌شود. مستقیم اینجا صدا زده
    // شده چون داده‌های View Composer مربوط به layouts.docs در ویو فرزند دیده نمی‌شود.
    $promoBannerUrl = \App\Models\Setting::get('promo_banner_url');
    $toc = $page->tableOfContents();
@endphp
<aside class="toc" aria-label="در این صفحه">
    <div class="mobile-doc-back-wrap">
        <a href="{{ route('docs.index') }}" class="mobile-doc-back-btn" onclick="if (!event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey && window.history.length > 1 && (window.navigation?.canGoBack ?? (document.referrer && new URL(document.referrer).origin === window.location.origin))) { event.preventDefault(); window.history.back(); }">
            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
            <span>بازگشت</span>
        </a>
    </div>
    <span class="toc-title">در این صفحه</span>
    <ul>
        @if (count($toc) > 0)
            @foreach ($toc as $item)
            <li><a href="#{{ $item['id'] }}" class="toc-link" data-target="{{ $item['id'] }}">{{ $item['text'] }}</a></li>
            @endforeach
        @else
            <li><a href="#doc-title" class="toc-link" data-target="doc-title">{{ $page->title }}</a></li>
        @endif
    </ul>
    <a href="#top" class="toc-top">بازگشت به بالا</a>
</aside>

<article class="doc-article">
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

    <div class="doc-meta-row">
        <span class="doc-breadcrumb">{{ $group->title }}</span>
    </div>

    <h1 class="doc-h1" id="doc-title">{{ $page->title }}</h1>

    @if ($page->summary)
    <p class="doc-summary">{{ $page->summary }}</p>
    @endif

    <div class="doc-body">
        {!! $page->renderedContent() !!}
    </div>

    <nav class="doc-pager" aria-label="صفحه‌های قبل و بعد">
        @if ($prev)
        <a href="{{ $prev->url() }}" class="pager-card pager-prev" rel="prev">
            <span class="pager-label">قبلی</span>
            <span class="pager-title">{{ $prev->title }}</span>
        </a>
        @else
        <span></span>
        @endif
        @if ($next)
        <a href="{{ $next->url() }}" class="pager-card pager-next" rel="next">
            <span class="pager-label">بعدی</span>
            <span class="pager-title">{{ $next->title }}</span>
        </a>
        @endif
    </nav>
</article>
