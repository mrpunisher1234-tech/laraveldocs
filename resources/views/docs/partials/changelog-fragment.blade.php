@php
    $promoBannerUrl = \App\Models\Setting::get('promo_banner_url');
@endphp
<div class="changelog-page">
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

    <header class="changelog-page-head">
        <h1 class="changelog-page-title">تغییرات نسخه</h1>
        <p class="changelog-page-sub">هر نسخهٔ منتشرشده، با فهرست قابلیت‌های تازه و باگ‌های رفع‌شده.</p>
    </header>

    <div class="changelog-feed"
         id="changelogFeed"
         data-changelog-url="{{ route('changelog.index') }}"
         data-next-page="{{ (int) ($nextPage ?? 0) }}"
         data-has-more="{{ $hasMore ? '1' : '0' }}">
        @include('docs.partials.changelog-entries', ['entries' => $entries])
    </div>

    <div class="changelog-sentinel" id="changelogSentinel" aria-hidden="true"></div>

    <div class="changelog-status" id="changelogStatus" role="status" aria-live="polite">
        @if (! $hasMore)
        <span class="changelog-end">همه نسخه‌ها نمایش داده شد</span>
        @endif
    </div>
</div>