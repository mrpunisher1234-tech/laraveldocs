<section class="landing-hero" aria-labelledby="landing-title">
    <h1 id="landing-title">سایت یا فروشگاه وردپرسی‌ تان را به اپلیکیشن موبایل تبدیل کنید</h1>
<p class="landing-lead">با افزونه «وردپرس به فلاتر»، وب‌سایت وردپرسی خود را تنها در ۳ مرحله ساده و بدون نیاز به دانش برنامه‌نویسی، به اپلیکیشن موبایل اندروید یا iOS تبدیل کنید. می‌توانید متناسب با نیاز خود، اپلیکیشن را به روش وب‌ویو (WebView) یا نیتیو (Native) بسازید و از امکانات هر دو روش بهره‌مند شوید. اگر فروشگاه ووکامرسی دارید، می‌توانید از امکانات اختصاصی فروشگاهی مانند صفحات محصولات، سبد خرید، حساب کاربری، ۵ نوع درگاه بانکی آماده، سیستم پیامک (SMS) و سایر قابلیت‌های موردنیاز فروشگاه خود استفاده کنید.</p>    <div class="landing-actions">
        @if (filled($landingPurchaseUrl))
        <a class="landing-primary" href="{{ $landingPurchaseUrl }}" target="_blank" rel="noopener noreferrer">خرید از مارکت راست‌چین</a>
        <a class="landing-secondary" href="{{ route('docs.index') }}">مشاهده مستندات و آموزش</a>
        @else
        <a class="landing-primary" href="{{ route('docs.index') }}">از اینجا شروع کنید</a>
        @if ($landingSlides !== [])
        <a class="landing-secondary" href="#app-preview">دیدن نمونهٔ اپ</a>
        @endif
        @endif
    </div>
</section>

@if ($landingSlides !== [])
<section class="landing-preview" id="app-preview" aria-labelledby="preview-title">
    @php($firstSlide = $landingSlides[array_key_first($landingSlides)])
    <h2 class="landing-preview-title" id="preview-title">فروشگاه نیتیو در عمل</h2>
    <div class="landing-media" data-landing-gallery role="group" aria-roledescription="آلبوم" aria-labelledby="preview-title">
        <div class="landing-media-grid">
            <button type="button" class="landing-media-arrow" data-gallery-step="-1" aria-label="رسانهٔ قبلی" hidden>
                <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 24h32M24 9l15 15-15 15"/></svg>
            </button>
            <div class="landing-media-stage">
                @foreach ($landingSlides as $slide)
                @php($active = $loop->first)
                <figure class="landing-slide" data-gallery-position="{{ $active ? 'current' : 'offstage' }}" data-caption="{{ $slide['caption'] }}" data-link="{{ $slide['link'] ?? '' }}" tabindex="-1">
                    <div class="landing-frame" data-media-frame>
                        @if ($slide['kind'] === 'video')
                        <video src="{{ asset($slide['url']) }}" controls playsinline preload="{{ $active ? 'metadata' : 'none' }}" aria-label="{{ $slide['alt'] }}"
                               @if ($slide['poster']) poster="{{ asset($slide['poster']) }}" @endif>
                            <a href="{{ asset($slide['url']) }}">دریافت ویدیوی نمونه</a>
                        </video>
                        <button type="button" class="landing-video-play" data-gallery-play aria-label="پخش ویدیو" hidden>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5.6 6c0-1.05 1.14-1.7 2.05-1.16l10.1 6c.88.52.88 1.8 0 2.32l-10.1 6c-.91.54-2.05-.11-2.05-1.16V6z"/></svg>
                        </button>
                        @else
                        <a href="{{ asset($slide['url']) }}" data-image-lightbox aria-haspopup="dialog" aria-label="بزرگ‌نمایی: {{ $slide['alt'] }}" draggable="false">
                            <img src="{{ asset($slide['url']) }}" alt="{{ $slide['alt'] }}" loading="{{ $active ? 'eager' : 'lazy' }}" decoding="async" draggable="false">
                        </a>
                        @endif
                    </div>
                    @if (filled($slide['caption']) || filled($slide['link'] ?? null))
                    <figcaption class="landing-media-caption landing-slide-caption">
                        <p dir="auto">{{ $slide['caption'] }}</p>
                        @if (filled($slide['link'] ?? null))
                        <a href="{{ $slide['link'] }}" target="_blank" rel="noopener noreferrer">باز کردن پیوند اسلاید</a>
                        @endif
                    </figcaption>
                    @endif
                </figure>
                @endforeach
            </div>
            <button type="button" class="landing-media-arrow" data-gallery-step="1" aria-label="رسانهٔ بعدی" hidden>
                <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M41 24H9M24 9 9 24l15 15"/></svg>
            </button>
        </div>
        <div class="landing-media-caption">
            <p data-gallery-caption aria-live="polite" aria-atomic="true" dir="auto">{{ $firstSlide['caption'] }}</p>
            <a data-gallery-link target="_blank" rel="noopener noreferrer" @if ($firstSlide['link'] ?? null) href="{{ $firstSlide['link'] }}" @else hidden @endif>باز کردن پیوند اسلاید</a>
        </div>
    </div>
</section>
@endif
