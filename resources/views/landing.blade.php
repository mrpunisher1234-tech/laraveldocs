@extends('layouts.docs')

@section('title', 'تبدیل فروشگاه وردپرس به اپلیکیشن موبایل')
@section('description', 'با افزونه وردپرس به فلاتر، سایت وردپرسی یا فروشگاه ووکامرس خود را به اپلیکیشن موبایل تبدیل کنید. نمونهٔ نسخه نیتیو را ببینید و از راهنمای ساخت شروع کنید.')
@section('ogType', 'website')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ filemtime(public_path('css/landing.css')) }}">
@endpush

@section('content')
    @php($bannerTag = $landingBannerUrl ? 'a' : 'div')
    <{{ $bannerTag }} class="landing-banner" @if ($landingBannerUrl) href="{{ $landingBannerUrl }}" target="_blank" rel="noopener noreferrer" @endif>
        <span>خرید افزونه وردپرس به اپلیکیشن موبایل از سایت راست‌چین</span>
        @if ($landingBannerUrl)
        <span class="landing-banner-action">
            مشاهده و خرید
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M19 12H5m6-6-6 6 6 6"/></svg>
        </span>
        @endif
    </{{ $bannerTag }}>

    <section class="landing-hero" aria-labelledby="landing-title">
        <p class="landing-eyebrow">افزونهٔ وردپرس و ووکامرس</p>
        <h1 id="landing-title">فروشگاه وردپرسی‌تان را<br><span>به اپلیکیشن تبدیل کنید</span></h1>
        <p class="landing-lead">سایت خودتان را داخل اپ نمایش دهید یا برای ووکامرس یک فروشگاه نیتیو با صفحه‌های اختصاصی محصول، سبد و حساب کاربری بسازید.</p>
        <div class="landing-actions">
            <a class="landing-primary" href="{{ route('docs.index') }}">
                از اینجا شروع کنید
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M19 12H5m6-6-6 6 6 6"/></svg>
            </a>
            <a class="landing-secondary" href="#app-preview">دیدن نمونهٔ اپ</a>
        </div>
    </section>

    <section class="landing-preview" id="app-preview" aria-labelledby="preview-title">
        <div class="landing-preview-heading">
            <h2 id="preview-title">فروشگاه نیتیو در عمل</h2>
            <span>نمونهٔ واقعی اپ</span>
        </div>
        <div class="landing-media">
            <figure class="landing-shot">
                <img src="{{ asset('landing/catalog.webp') }}" width="406" height="755" alt="فهرست محصولات و فیلتر دسته‌بندی در اپ" loading="lazy" decoding="async">
                <figcaption>دسته‌ها و فیلتر محصولات</figcaption>
            </figure>
            <figure class="landing-demo">
                <video controls playsinline preload="none" width="406" height="704" poster="{{ asset('landing/store-demo.webp') }}" aria-label="ویدیو نمونه مرور محصولات در اپ نیتیو">
                    <source src="{{ asset('landing/store-demo.mp4') }}" type="video/mp4">
                    <a href="{{ asset('landing/store-demo.mp4') }}">دریافت ویدیوی نمونه</a>
                </video>
                <figcaption>ویدیوی کوتاه مرور فروشگاه</figcaption>
            </figure>
            <figure class="landing-shot">
                <img src="{{ asset('landing/product.webp') }}" width="411" height="756" alt="جزئیات کالا و محصولات مرتبط در اپ" loading="lazy" decoding="async">
                <figcaption>جزئیات کالا و پیشنهادهای مرتبط</figcaption>
            </figure>
        </div>
    </section>

    <section class="landing-modes" aria-label="دو نوع خروجی">
        <div>
            <h2>وب‌ویو</h2>
            <p>برای نمایش همان صفحه‌ها، فرم‌ها و مسیر خریدی که روی سایت دارید.</p>
        </div>
        <div>
            <h2>نیتیو</h2>
            <p>رابط اختصاصی فروشگاه با محصولات، قیمت‌ها و موجودی ووکامرس.</p>
        </div>
    </section>

    <nav class="landing-explore" aria-label="بیشتر درباره وردپرس به فلاتر">
        <a href="{{ route('docs.index') }}">مستندات</a>
        <a href="{{ route('blog.index') }}">وبلاگ</a>
        <a href="{{ route('changelog.index') }}">تغییرات نسخه</a>
    </nav>
@endsection
