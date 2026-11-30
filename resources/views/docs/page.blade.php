@extends('layouts.docs')

@section('title', $page->title)
@section('description', $page->summary ?: $page->title . ' | راهنمای ' . config('docs.name'))

@push('jsonld')
<script type="application/ld+json">
@json($techArticle)
</script>
<script type="application/ld+json">
@json($breadcrumb)
</script>
@endpush

@section('content')
@php
    // نشانی بنر از پنل ادمین (تنظیمات دانلود) خوانده می‌شود. مستقیم اینجا صدا زده
    // شده چون داده‌های View Composer مربوط به layouts.docs در ویو فرزند دیده نمی‌شود.
    $promoBannerUrl = \App\Models\Setting::get('promo_banner_url');
@endphp
<article class="doc-article">
    <a @if (! empty($promoBannerUrl)) href="{{ $promoBannerUrl }}" target="_blank" rel="noopener noreferrer" @else aria-disabled="true" @endif
       class="promo-banner"
       aria-label="خرید افزونه وردپرس به اپلیکیشن موبایل از سایت راست‌چین">
        <img src="{{ asset('images/bg.png') }}" alt="" class="promo-banner-bg" aria-hidden="true">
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
@endsection

@section('toc')
@php($toc = $page->tableOfContents())
<aside class="toc" aria-label="در این صفحه">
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
@endsection
