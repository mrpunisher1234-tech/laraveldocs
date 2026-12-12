<section class="landing-hero" aria-labelledby="landing-title">
    <h1 id="landing-title">سایت وردپرسی‌تان را به اپلیکیشن موبایل تبدیل کنید</h1>
<p class="landing-lead">با افزونه «وردپرس به فلاتر»، هر سایت وردپرسی یا فروشگاه ووکامرسی را در ۳ مرحله و بدون کدنویسی به اپلیکیشن اندروید و <bdi>iOS</bdi> تبدیل کنید؛ با دو حالت وب‌ویو (برای همه سایت‌های وردپرسی) و نیتیو (اختصاصی ووکامرس)، آماده انتشار در گوگل‌پلی، اپ‌استور، سیب‌اپ، کافه‌بازار و مایکت.</p>
  <div class="landing-actions">
        @if (filled($landingPurchaseUrl))
        <a class="landing-primary" href="{{ $landingPurchaseUrl }}" target="_blank" rel="noopener noreferrer">
            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h6"/><path d="m21 3-9 9"/><path d="M15 3h6v6"/></svg>
            خرید از مارکت راست‌چین
        </a>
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
<section class="landing-preview" id="app-preview" aria-label="فروشگاه نیتیو در عمل" data-landing-showcases>
    @php
        $slideOrder = array_flip(array_keys($landingSlides));
        $firstStageId = array_key_first($landingStageSlides);
        $firstSlide = $landingStageSlides[$firstStageId] ?? null;
        $hasActiveStage = $firstSlide !== null;
    @endphp
    <div class="landing-media" data-landing-gallery role="group" aria-roledescription="آلبوم" aria-labelledby="landing-showcase-title" @if ($landingStageSlides === []) hidden @endif>
        <div class="landing-media-grid">
            <button type="button" class="landing-media-arrow" data-gallery-step="-1" aria-label="رسانهٔ قبلی" hidden>
                <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 24h32M24 9l15 15-15 15"/></svg>
            </button>
            <div class="landing-showcase-card">
                <h2 class="landing-section-title" id="landing-showcase-title">مشاهده دموی افزونه</h2>
                <div class="landing-media-stage">
                    @foreach ($landingStageSlides as $id => $slide)
                        @include('landing.slide', ['isPortrait' => false, 'isCurrent' => $hasActiveStage && $loop->first])
                    @endforeach
                </div>
                <div class="landing-media-caption" data-gallery-link-label="باز کردن پیوند اسلاید">
                    <p data-gallery-caption aria-live="polite" aria-atomic="true" dir="auto">{{ $firstSlide['caption'] ?? '' }}</p>
                    @if (filled($firstSlide['link'] ?? null))
                        <a data-gallery-link href="{{ $firstSlide['link'] }}" target="_blank" rel="noopener noreferrer">باز کردن پیوند اسلاید</a>
                    @endif
                </div>
            </div>
            <button type="button" class="landing-media-arrow" data-gallery-step="1" aria-label="رسانهٔ بعدی" hidden>
                <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M41 24H9M24 9 9 24l15 15"/></svg>
            </button>
        </div>
    </div>
<div class="landing-media-spacer" data-landing-divider aria-hidden="true" @if (!$hasActiveStage) hidden @endif></div>

        @if (file_exists(public_path('videos/desktop-demo-1080p.mp4')))
            <div class="landing-desktop-demo">
                <div class="landing-showcase-card">
                    <h2 class="landing-section-title" id="landing-desktop-demo-title">برنامه دسکتاپ ساخت اپلیکیشن</h2>
                    <div class="landing-desktop-stage">
                        <video
                            data-video-src="{{ asset('videos/desktop-demo-1080p.mp4') }}"
                            autoplay
                            loop
                            muted
                            playsinline
                            preload="none"
                            aria-label="دموی برنامه دسکتاپی وردپرس به فلاتر"
                        ></video>
                    </div>
                </div>
            </div>
        @endif    <div class="landing-media landing-portraits" data-portrait-gallery role="group" aria-roledescription="آلبوم" aria-labelledby="landing-portraits-title" @if ($landingPortraitSlides === []) hidden @endif>
        <button type="button" class="landing-media-arrow" data-portrait-step="-1" aria-label="رسانهٔ عمودی قبلی" hidden>
            <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 24h32M24 9l15 15-15 15"/></svg>
        </button>
        <div class="landing-showcase-card">
            <h2 class="landing-section-title" id="landing-portraits-title">نمونه عکس‌های اپلیکیشن نیتیو</h2>
            <div class="landing-portrait-track" data-portrait-track>
                @foreach ($landingPortraitSlides as $id => $slide)
                    @include('landing.slide', ['isPortrait' => true, 'isCurrent' => $loop->first])
                @endforeach
            </div>
        </div>
        <button type="button" class="landing-media-arrow" data-portrait-step="1" aria-label="رسانهٔ عمودی بعدی" hidden>
            <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M41 24H9M24 9 9 24l15 15"/></svg>
        </button>
    </div>
</section>
@endif

<div class="landing-details">
    <section class="landing-info-panel" aria-labelledby="landing-modes-title">
        <h2 id="landing-modes-title">{{ $landingContent['modes_title'] }}</h2>

        <div class="landing-mode-grid">
            <div class="landing-info-rich">
                <h3>{{ $landingContent['webview_title'] }}</h3>
                {!! $landingContent['webview_body'] !!}
            </div>
            <div class="landing-info-rich">
                <h3>{{ $landingContent['native_title'] }}</h3>
                {!! $landingContent['native_body'] !!}
            </div>
        </div>
        @if (filled($landingContent['modes_note']))
        <div class="landing-info-rich landing-info-note">{!! $landingContent['modes_note'] !!}</div>
        @endif
    </section>

    <section class="landing-info-panel" aria-labelledby="landing-distribution-title">
        <h2 id="landing-distribution-title">{{ $landingContent['distribution_title'] }}</h2>
        <div class="landing-info-rich landing-distribution-intro">{!! $landingContent['distribution_intro'] !!}</div>
        <div class="landing-info-rich landing-stores">{!! $landingContent['distribution_stores'] !!}</div>
        @if (filled($landingContent['distribution_note']))
        <div class="landing-info-rich landing-info-note">{!! $landingContent['distribution_note'] !!}</div>
        @endif
    </section>

    @if ($landingContent['faq'] !== [])
    <section class="landing-info-panel" aria-labelledby="landing-faq-title">
        <h2 id="landing-faq-title">{{ $landingContent['faq_title'] }}</h2>
        <div class="landing-faq">
            @foreach ($landingContent['faq'] as $item)
            <div class="landing-faq-item">
                <h3>{{ $item['question'] }}</h3>
                {!! $item['answer_html'] !!}
            </div>
            @endforeach
        </div>
    </section>
    @endif
</div>
