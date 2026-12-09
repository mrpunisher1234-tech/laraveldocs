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
                <div class="landing-media-caption">
                    <p data-gallery-caption aria-live="polite" aria-atomic="true" dir="auto">{{ $firstSlide['caption'] ?? '' }}</p>
                    <a data-gallery-link target="_blank" rel="noopener noreferrer" @if ($firstSlide['link'] ?? null) href="{{ $firstSlide['link'] }}" @else hidden @endif>باز کردن پیوند اسلاید</a>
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
                            src="{{ asset('videos/desktop-demo-1080p.mp4') }}"
                            autoplay
                            loop
                            muted
                            playsinline
                            preload="metadata"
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
<h2 id="landing-modes-title">۲ راه برای ساخت اپلیکیشن وردپرس</h2>

        <div class="landing-mode-grid">
            <div>
                <h3>وب‌ویو برای همهٔ سایت‌های وردپرسی</h3>
                <p>وب‌ویو (WebView) همان نسخهٔ موبایل سایت را با قالب، محتوا و امکانات افزونه‌هایش در اپ نمایش می‌دهد. برای سایت شرکتی، خبری و مجله‌ای، آموزشی و LMS، وبلاگ، رزرو و خدمات، نمونه‌کار یا فروشگاه ووکامرسی با افزونه‌های سفارشی مناسب است.</p>
            </div>
            <div>
                <h3>نیتیو اختصاصی برای ووکامرس</h3>
                <p>نیتیو (Native) رابط خرید سریع و مستقل از قالب سایت را با فلاتر می‌سازد. محصولات و سفارش‌ها به ووکامرس متصل‌اند؛ ۳۰ کارت تنظیمات، از چیدمان خانه و نمایش محصول تا پرداخت و ورود با رمز یک‌بارمصرف پیامکی (OTP)، در پیشخوان در دسترس‌اند.</p>
            </div>
        </div>
        <p class="landing-info-note">نیتیو از چهار درگاه بانکی ایرانی (زرین‌پال، سداد، زیبال و ایران‌درگاه) و پرداخت درون‌برنامه‌ای کافه‌بازار در نسخهٔ اندروید پشتیبانی می‌کند؛ در مجموع پنج روش پرداخت قابل تنظیم است.</p>
    </section>

    <section class="landing-info-panel" aria-labelledby="landing-distribution-title">
        <h2 id="landing-distribution-title">انتشار اپ اندروید و iOS بدون قفل به یک استور</h2>
        <p class="landing-distribution-intro">اندروید را در قالب <bdi>APK</bdi> و <bdi>AAB</bdi> دریافت می‌کنید؛ هر دو با کلید اختصاصی سایت شما (<bdi>Android keystore</bdi>) امضا می‌شوند. مسیر انتشار به فرمت و شرایط هر فروشگاه بستگی دارد.</p>
        <ul class="landing-stores">
            <li><strong>گوگل‌پلی (Google Play):</strong> ارسال <bdi>AAB</bdi> با حساب توسعه‌دهندهٔ خودتان.</li>
            <li><strong>کافه‌بازار (Cafe Bazaar):</strong> انتشار نسخهٔ اندروید و امکان فعال‌سازی پرداخت درون‌برنامه‌ای بازار برای محصولات دیجیتال.</li>
            <li><strong>مایکت (Myket):</strong> انتشار نسخهٔ اندروید با حساب توسعه‌دهندهٔ خودتان.</li>
            <li><strong>دانلود مستقیم:</strong> عرضهٔ فایل <bdi>APK</bdi> در وب‌سایت خودتان، بدون نیاز به فروشگاه.</li>
            <li><strong>سیب‌اپ (SibApp):</strong> ارسال <bdi>IPA</bdi> بدون امضای اپل برای امضا و انتشار از طریق سیب‌اپ.</li>
            <li><strong>اپ‌استور اپل (Apple App Store):</strong> نیازمند بیلد توزیع با امضای اپل و حساب توسعه‌دهندهٔ خودتان است؛ فایل سیب‌اپ آمادهٔ ارسال به اپ‌استور اپل نیست.</li>
        </ul>
        <p class="landing-info-note">افزونه در وردپرس نصب می‌شود و برنامهٔ ساخت دسکتاپ برای ویندوز، مک (اپل سیلیکون و اینتل) و لینوکس، ساخت را در سرویس ابری مدیریت می‌کند.</p>
    </section>

    <section class="landing-info-panel" aria-labelledby="landing-faq-title">
        <h2 id="landing-faq-title">سوالات متداول</h2>
        <div class="landing-faq">
            @foreach ($landingFaq as $item)
            <div class="landing-faq-item">
                <h3>{{ $item['question'] }}</h3>
                <p>{{ $item['answer'] }}</p>
            </div>
            @endforeach
        </div>
    </section>
</div>
