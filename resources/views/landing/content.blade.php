<section class="landing-hero" aria-labelledby="landing-title">
    <h1 id="landing-title">فروشگاه وردپرسی‌تان را به اپلیکیشن تبدیل کنید</h1>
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
    <h2 class="landing-preview-title" id="preview-title">فروشگاه نیتیو در عمل</h2>
    <div class="landing-media" data-landing-gallery>
        <div class="landing-media-stage">
        <div class="landing-media-grid">
        <button type="button" class="landing-media-arrow landing-media-prev" data-gallery-step="-1" aria-label="رسانهٔ قبلی" hidden>
            <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 24h32M24 9l15 15-15 15"/></svg>
        </button>
        @foreach ($landingSlides as $slide)
        @php($position = ['before', 'current', 'after'][$loop->index] ?? 'offstage')
        <figure class="landing-slide" data-gallery-position="{{ $position }}" data-caption="{{ $slide['caption'] }}" data-link="{{ $slide['link'] ?? '' }}" tabindex="-1" @if ($position === 'offstage') hidden @endif>
            <div class="landing-frame" @if ($position !== 'current') inert @endif>
                @if ($slide['kind'] === 'video')
                <video controls playsinline preload="none" aria-label="{{ $slide['alt'] }}"
                       @if ($slide['poster']) poster="{{ asset($slide['poster']) }}" @endif>
                    <source src="{{ asset($slide['url']) }}">
                    <a href="{{ asset($slide['url']) }}">دریافت ویدیوی نمونه</a>
                </video>
                @else
                <a href="{{ asset($slide['url']) }}" data-image-lightbox aria-haspopup="dialog" aria-label="بزرگ‌نمایی: {{ $slide['alt'] }}">
                    <img src="{{ asset($slide['url']) }}" alt="{{ $slide['alt'] }}" loading="lazy" decoding="async">
                </a>
                @endif
            </div>
            <button type="button" class="landing-media-select" data-gallery-select="{{ $loop->index }}" aria-label="نمایش {{ $slide['alt'] }}" hidden>
                @if ($slide['kind'] === 'video')
                <svg viewBox="0 0 24 24" fill="currentColor" width="28" height="28" aria-hidden="true"><path d="M8 4v16l12-8z"/></svg>
                @endif
            </button>
        </figure>
        @endforeach
        <button type="button" class="landing-media-arrow landing-media-next" data-gallery-step="1" aria-label="رسانهٔ بعدی" hidden>
            <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M41 24H9M24 9 9 24l15 15"/></svg>
        </button>
        </div>
        </div>
        <div class="landing-media-caption">
            <p data-gallery-caption aria-live="polite" aria-atomic="true" dir="auto">{{ $landingSlides[1]['caption'] }}</p>
            <a data-gallery-link hidden>باز کردن پیوند تصویر</a>
        </div>
    </div>
</section>
