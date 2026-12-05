@extends('layouts.admin')

@section('title', 'تنظیمات دانلود')

@section('content')
<div class="admin-head">
    <h1 class="admin-title">تنظیمات دانلود</h1>
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
        <a href="{{ route('admin.settings.edit', ['scan_cloud' => 1]) }}#arvan-bucket-files" class="btn">
            خواندن فایل‌های باکت آروان
        </a>
        <a href="{{ route('docs.index') }}" target="_blank" rel="noopener" class="btn">مشاهده هدر سایت</a>
    </div>
</div>

<form id="landing-media-settings" class="form-panel" action="{{ route('admin.settings.landing-media.update') }}" method="post" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    <h2 class="admin-section-title">رسانه‌های صفحهٔ اصلی</h2>
    <p class="hint">تصاویر در <code dir="ltr">public/images/docs</code> و ویدیو در <code dir="ltr">public/videos</code> ذخیره می‌شوند. سقف فعلی آپلود: {{ $maxUploadLabel }}.</p>
    <p class="hint">متن هر اسلاید هنگام انتخاب آن، وسط و زیر گالری دیده می‌شود. برای استفاده از متن پیش‌فرض، کادر را خالی بگذارید.</p>
    @foreach ($landingMedia as $slot => $media)
    <fieldset class="admin-gallery-row">
        <legend>{{ $media['label'] }}</legend>
        <div class="field-row">
            <div class="field">
                <label for="landing-media-{{ $slot }}">{{ $media['kind'] === 'video' ? 'فایل ویدیو' : 'فایل تصویر' }}</label>
                <input type="file" id="landing-media-{{ $slot }}" name="landing_media[{{ $slot }}]"
                       accept="{{ $media['kind'] === 'video' ? 'video/mp4,video/webm' : 'image/jpeg,image/png,image/webp,image/gif' }}">
                @error('landing_media.'.$slot)
                <p class="hint" role="alert">{{ $message }}</p>
                @enderror
                <p class="hint"><a href="{{ asset($media['url']) }}" target="_blank" rel="noopener noreferrer">{{ $media['custom'] ? 'مشاهده فایل فعلی' : 'مشاهده نمونهٔ پیش‌فرض' }}</a></p>
                @if ($media['custom'])
                <label class="hint"><input type="checkbox" name="landing_reset[{{ $slot }}]" value="1"> بازگشت به فایل پیش‌فرض</label>
                @endif
            </div>
            @php($caption = old('landing_caption.'.$slot, $media['caption_override']))
            <div class="field">
                <label for="landing-caption-{{ $slot }}">متن زیر اسلاید</label>
                <input type="text" id="landing-caption-{{ $slot }}" name="landing_caption[{{ $slot }}]"
                       value="{{ is_string($caption) ? $caption : '' }}"
                       placeholder="{{ $media['caption_default'] }}" maxlength="160" dir="auto">
            </div>
        </div>
    </fieldset>
    @endforeach
    <div class="form-actions">
        <button type="submit" class="btn btn-primary">ذخیره اسلایدهای پیش‌فرض</button>
    </div>
</form>

@include('admin.settings-gallery-section', ['kind' => 'image', 'heading' => 'تصاویر گالری', 'mediaLabel' => 'تصویر'])
@include('admin.settings-gallery-section', ['kind' => 'video', 'heading' => 'ویدیوهای گالری', 'mediaLabel' => 'ویدیو'])

<form action="{{ route('admin.settings.update') }}" method="post" enctype="multipart/form-data">
    @csrf
    @method('PUT')

    @if (session('success'))
    <div class="form-panel" style="border-color:#16a34a;">
        <p class="hint" style="color:#16a34a; margin:0;">{{ session('success') }}</p>
    </div>
    @endif

    @if (session('error'))
    <div class="form-panel" style="border-color:#dc2626;">
        <p class="hint" style="color:#dc2626; margin:0;">{{ session('error') }}</p>
    </div>
    @endif

    <div class="form-panel">
        <h2 class="admin-section-title">فضای ابری آروان برای دانلودها</h2>
        <p class="hint" style="margin:6px 0 12px;">
            اگر فعال باشد، فایل‌های نصبی به فضای ابری آروان آپلود می‌شوند و کاربر مستقیم از باکت آروان دانلود می‌کند؛
            ترافیک هاست اصلی فقط برای خود صفحه‌های مستندات مصرف می‌شود.
        </p>

        <div class="field">
            <label style="display:flex; align-items:center; gap:8px;">
                <input type="checkbox" name="downloads_cloud_enabled" value="1"
                       {{ old('downloads_cloud_enabled', $cloudEnabled) ? 'checked' : '' }}>
                استفاده از فضای ابری آروان برای فایل‌های نصبی
            </label>
            <p class="hint">
                وضعیت اعتبارنامه: {{ $cloudConfigured ? 'کامل است ✓' : 'ناقص است — کلید دسترسی، کلید مخفی، نام باکت و نشانی عمومی را پر کنید وگرنه آپلود ابری با خطا متوقف می‌شود' }}
            </p>
        </div>

        <div class="field">
            <label for="arvan_access_key">کلید دسترسی (Access Key)</label>
            <input type="text" id="arvan_access_key" name="arvan_access_key" dir="ltr"
                   value="{{ old('arvan_access_key', $cloud['arvan_access_key']) }}" autocomplete="off">
        </div>

        <div class="field">
            <label for="arvan_secret_key">کلید مخفی (Secret Key)</label>
            <input type="password" id="arvan_secret_key" name="arvan_secret_key" dir="ltr" autocomplete="new-password"
                   value="" placeholder="...">
            <p class="hint">
                {{ $cloud['arvan_secret_key'] === 'stored'
                    ? 'ذخیره شده و رمزنگاری شده ✓ — خالی بگذارید تا بدون تغییر بماند؛ فقط برای تعویض کلید، مقدار جدید را وارد کنید.'
                    : 'از پنل آروان (فضای ابری ← کلیدهای دسترسی) بگیرید. ذخیره‌شدن با رمزنگاری انجام می‌شود.' }}
            </p>
        </div>

        <div class="field">
            <label for="arvan_bucket">نام باکت (صندوقچه)</label>
            <input type="text" id="arvan_bucket" name="arvan_bucket" dir="ltr"
                   value="{{ old('arvan_bucket', $cloud['arvan_bucket']) }}" placeholder="wpextention">
        </div>

        <div class="field">
            <label for="arvan_region">منطقه</label>
            <input type="text" id="arvan_region" name="arvan_region" dir="ltr"
                   value="{{ old('arvan_region', $cloud['arvan_region']) }}" placeholder="ir-central1">
            <p class="hint">خالی بگذارید تا «ir-central1» استفاده شود (مقدار پیش‌فرض).</p>
        </div>

        <div class="field">
            <label for="arvan_endpoint">اندپوینت</label>
            <input type="text" id="arvan_endpoint" name="arvan_endpoint" dir="ltr"
                   value="{{ old('arvan_endpoint', $cloud['arvan_endpoint']) }}"
                   placeholder="https://s3.ir-central1.arvanstorage.ir">
            <p class="hint">خالی بگذارید تا با همین قالب از روی منطقه ساخته شود.</p>
        </div>

        <div class="field">
            <label for="arvan_public_url">نشانی عمومی باکت</label>
            <input type="text" id="arvan_public_url" name="arvan_public_url" dir="ltr"
                   value="{{ old('arvan_public_url', $cloud['arvan_public_url']) }}"
                   placeholder="https://wpextention.s3.ir-central1.arvanstorage.ir">
            <p class="hint">خالی بگذارید تا از روی نام باکت و اندپوینت ساخته شود. این نشانی همان چیزی است که دکمه‌های دانلود به آن اشاره می‌کنند.</p>
        </div>

        <div class="field">
            <label style="display:flex; align-items:center; gap:8px;">
                <input type="checkbox" name="arvan_path_style" value="1"
                       {{ old('arvan_path_style', $cloud['arvan_path_style'] === '1') ? 'checked' : '' }}>
                استفاده از مسیر به‌جای زیردامنه (path-style)
            </label>
            <p class="hint">برای آروان معمولاً لازم نیست؛ خالی بماند.</p>
        </div>
    </div>

    <div class="form-panel">
        <h2 class="admin-section-title">بنر بالای مستندات</h2>
        <p class="hint" style="margin:6px 0 18px;">بنری که بالای همهٔ صفحه‌های مستندات، پیش از عنوان صفحه نمایش داده می‌شود.</p>

        <div class="field">
            <label for="promo_banner_url">نشانی لینک بنر</label>
            <input type="text" id="promo_banner_url" name="promo_banner_url" dir="ltr"
                   value="{{ old('promo_banner_url', $promoBannerUrl) }}"
                   placeholder="https://raschin.ir/product/...">
            <p class="hint">
                با کلیک روی بنر، این نشانی در تب تازه باز می‌شود.
                تا وقتی خالی باشد بنر نمایش داده می‌شود ولی کلیک‌شدنی نیست.
            </p>
        </div>

        <p class="hint">
            تصویر پس‌زمینهٔ بنر از مسیر <code dir="ltr">public/{{ $promoBannerImage }}</code> خوانده می‌شود.
            برای عوض کردن تصویر، همین فایل را جایگزین کنید (نامش باید <code dir="ltr">bg.png</code> بماند).
        </p>

    </div>

    <div class="form-panel" style="margin-top:20px;">
        <h2 class="admin-section-title">دانلود برنامه دسکتاپ (ویندوز)</h2>
        <p class="hint" style="margin:6px 0 18px;">این دکمه در کنار «نسخه» در هدر مستندات نمایش داده می‌شود.</p>

        <div class="field">
            <label for="download_windows_url">نشانی دانلود</label>
            <input type="text" id="download_windows_url" name="download_windows_url" dir="ltr"
                   value="{{ old('download_windows_url', $downloads['download_windows_url']['url']) }}"
                   placeholder="https://example.com/app-setup.exe یا /downloads/app-setup.exe">
            <p class="hint">نشانی کامل با http/https یا مسیر نسبی داخل سایت. خالی بگذارید تا دکمه نمایش داده نشود.</p>
        </div>

        <div class="field">
            <label for="download_windows_file">یا فایل نصبی را آپلود کنید</label>
            <input type="file" id="download_windows_file" name="download_windows_file" accept=".exe,.msi,.zip,.7z,.rar">
            <p class="hint">اگر فایل انتخاب کنید، فایل قبلی همین بخش حذف و نشانی بالا خودکار به فایل جدید تغییر می‌کند.</p>
        </div>

        @include('admin.settings-current', ['current' => $downloads['download_windows_url']])

        @if ($downloads['download_windows_url']['url'])
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <button type="submit" form="unlink-download_windows_url"
                    class="btn" style="color:#b45309; border-color:#fcd34d; background:#fffbeb;"
                    onclick="return confirm('فایل از پوشه هاست (public/downloads) پاک و دکمه از سایت برداشته شود؟ به آروان دست زده نمی‌شود.');">
                حذف از سایت (هاست)
            </button>
            @if ($cloudConfigured && str_starts_with($downloads['download_windows_url']['url'], $cloudPublicUrl.'/'))
            <button type="submit" form="file-delete-download_windows_url"
                    class="btn" style="color:#dc2626; border-color:#fca5a5; background:#fef2f2;"
                    onclick="return confirm('فایل از فضای ابری آروان حذف شود؟ این عمل برگشت‌پذیر نیست.');">
                حذف از آروان
            </button>
            @endif
        </div>
        @endif
    </div>

    <div class="form-panel" style="margin-top:20px;">
        <h2 class="admin-section-title">نسخه پرتابل</h2>
        <p class="hint" style="margin:6px 0 18px;">دکمه دوم هدر؛ معمولاً فایل زیپ نسخه بدون نصب.</p>

        <div class="field">
            <label for="download_portable_url">نشانی دانلود</label>
            <input type="text" id="download_portable_url" name="download_portable_url" dir="ltr"
                   value="{{ old('download_portable_url', $downloads['download_portable_url']['url']) }}"
                   placeholder="https://example.com/app-portable.zip یا /downloads/app-portable.zip">
            <p class="hint">نشانی کامل با http/https یا مسیر نسبی داخل سایت. خالی بگذارید تا دکمه نمایش داده نشود.</p>
        </div>

        <div class="field">
            <label for="download_portable_file">یا فایل پرتابل را آپلود کنید</label>
            <input type="file" id="download_portable_file" name="download_portable_file" accept=".zip,.7z,.rar,.exe,.msi">
            <p class="hint">اگر فایل انتخاب کنید، فایل قبلی همین بخش حذف و نشانی بالا خودکار به فایل جدید تغییر می‌کند.</p>
        </div>

        @include('admin.settings-current', ['current' => $downloads['download_portable_url']])

        @if ($downloads['download_portable_url']['url'])
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <button type="submit" form="unlink-download_portable_url"
                    class="btn" style="color:#b45309; border-color:#fcd34d; background:#fffbeb;"
                    onclick="return confirm('فایل از پوشه هاست (public/downloads) پاک و دکمه از سایت برداشته شود؟ به آروان دست زده نمی‌شود.');">
                حذف از سایت (هاست)
            </button>
            @if ($cloudConfigured && str_starts_with($downloads['download_portable_url']['url'], $cloudPublicUrl.'/'))
            <button type="submit" form="file-delete-download_portable_url"
                    class="btn" style="color:#dc2626; border-color:#fca5a5; background:#fef2f2;"
                    onclick="return confirm('فایل از فضای ابری آروان حذف شود؟ این عمل برگشت‌پذیر نیست.');">
                حذف از آروان
            </button>
            @endif
        </div>
        @endif
    </div>

    <div class="form-panel" style="margin-top:20px;">
        <h2 class="admin-section-title">دانلود برنامه دسکتاپ (مک Apple Silicon)</h2>
        <p class="hint" style="margin:6px 0 18px;">فایل DMG نسخهٔ arm64 برای مک‌های M1 به بعد (دکمهٔ سوم هدر). نسخه‌های مک فعلاً با امضای ad-hoc هستند.</p>

        <div class="field">
            <label for="download_macos_url">نشانی دانلود</label>
            <input type="text" id="download_macos_url" name="download_macos_url" dir="ltr"
                   value="{{ old('download_macos_url', $downloads['download_macos_url']['url']) }}"
                   placeholder="https://example.com/app-macos.dmg یا /downloads/app-macos.dmg">
            <p class="hint">نشانی کامل با http/https یا مسیر نسبی داخل سایت. خالی بگذارید تا دکمه نمایش داده نشود.</p>
        </div>

        <div class="field">
            <label for="download_macos_file">یا فایل مک را آپلود کنید</label>
            <input type="file" id="download_macos_file" name="download_macos_file" accept=".dmg,.pkg,.zip">
            <p class="hint">اگر فایل انتخاب کنید، فایل قبلی همین بخش حذف و نشانی بالا خودکار به فایل جدید تغییر می‌کند.</p>
        </div>

        @include('admin.settings-current', ['current' => $downloads['download_macos_url']])

        @if ($downloads['download_macos_url']['url'])
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <button type="submit" form="unlink-download_macos_url"
                    class="btn" style="color:#b45309; border-color:#fcd34d; background:#fffbeb;"
                    onclick="return confirm('فایل از پوشه هاست (public/downloads) پاک و دکمه از سایت برداشته شود؟ به آروان دست زده نمی‌شود.');">
                حذف از سایت (هاست)
            </button>
            @if ($cloudConfigured && str_starts_with($downloads['download_macos_url']['url'], $cloudPublicUrl.'/'))
            <button type="submit" form="file-delete-download_macos_url"
                    class="btn" style="color:#dc2626; border-color:#fca5a5; background:#fef2f2;"
                    onclick="return confirm('فایل از فضای ابری آروان حذف شود؟ این عمل برگشت‌پذیر نیست.');">
                حذف از آروان
            </button>
            @endif
        </div>
        @endif
    </div>

    <div class="form-panel" style="margin-top:20px;">
        <h2 class="admin-section-title">دانلود برنامه دسکتاپ (مک Intel)</h2>
        <p class="hint" style="margin:6px 0 18px;">فایل DMG نسخهٔ x64 برای مک‌های اینتل قدیمی‌تر (دکمهٔ چهارم هدر).</p>

        <div class="field">
            <label for="download_macos_intel_url">نشانی دانلود</label>
            <input type="text" id="download_macos_intel_url" name="download_macos_intel_url" dir="ltr"
                   value="{{ old('download_macos_intel_url', $downloads['download_macos_intel_url']['url']) }}"
                   placeholder="https://example.com/app-macos-intel.dmg یا /downloads/app-macos-intel.dmg">
            <p class="hint">نشانی کامل با http/https یا مسیر نسبی داخل سایت. خالی بگذارید تا دکمه نمایش داده نشود.</p>
        </div>

        <div class="field">
            <label for="download_macos_intel_file">یا فایل مک Intel را آپلود کنید</label>
            <input type="file" id="download_macos_intel_file" name="download_macos_intel_file" accept=".dmg,.pkg,.zip">
            <p class="hint">اگر فایل انتخاب کنید، فایل قبلی همین بخش حذف و نشانی بالا خودکار به فایل جدید تغییر می‌کند.</p>
        </div>

        @include('admin.settings-current', ['current' => $downloads['download_macos_intel_url']])

        @if ($downloads['download_macos_intel_url']['url'])
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <button type="submit" form="unlink-download_macos_intel_url"
                    class="btn" style="color:#b45309; border-color:#fcd34d; background:#fffbeb;"
                    onclick="return confirm('فایل از پوشه هاست (public/downloads) پاک و دکمه از سایت برداشته شود؟ به آروان دست زده نمی‌شود.');">
                حذف از سایت (هاست)
            </button>
            @if ($cloudConfigured && str_starts_with($downloads['download_macos_intel_url']['url'], $cloudPublicUrl.'/'))
            <button type="submit" form="file-delete-download_macos_intel_url"
                    class="btn" style="color:#dc2626; border-color:#fca5a5; background:#fef2f2;"
                    onclick="return confirm('فایل از فضای ابری آروان حذف شود؟ این عمل برگشت‌پذیر نیست.');">
                حذف از آروان
            </button>
            @endif
        </div>
        @endif
    </div>

    <div class="form-panel" style="margin-top:20px;">
        <h2 class="admin-section-title">دانلود برنامه دسکتاپ (لینوکس)</h2>
        <p class="hint" style="margin:6px 0 18px;">دکمه چهارم هدر؛ فایل AppImage بدون نیاز به نصب.</p>

        <div class="field">
            <label for="download_linux_url">نشانی دانلود</label>
            <input type="text" id="download_linux_url" name="download_linux_url" dir="ltr"
                   value="{{ old('download_linux_url', $downloads['download_linux_url']['url']) }}"
                   placeholder="https://example.com/app-linux.AppImage یا /downloads/app-linux.AppImage">
            <p class="hint">نشانی کامل با http/https یا مسیر نسبی داخل سایت. خالی بگذارید تا دکمه نمایش داده نشود.</p>
        </div>

        <div class="field">
            <label for="download_linux_file">یا فایل لینوکس را آپلود کنید</label>
            <input type="file" id="download_linux_file" name="download_linux_file" accept=".AppImage,.deb,.tar.gz,.zip">
            <p class="hint">اگر فایل انتخاب کنید، فایل قبلی همین بخش حذف و نشانی بالا خودکار به فایل جدید تغییر می‌کند.</p>
        </div>

        @include('admin.settings-current', ['current' => $downloads['download_linux_url']])

        @if ($downloads['download_linux_url']['url'])
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <button type="submit" form="unlink-download_linux_url"
                    class="btn" style="color:#b45309; border-color:#fcd34d; background:#fffbeb;"
                    onclick="return confirm('فایل از پوشه هاست (public/downloads) پاک و دکمه از سایت برداشته شود؟ به آروان دست زده نمی‌شود.');">
                حذف از سایت (هاست)
            </button>
            @if ($cloudConfigured && str_starts_with($downloads['download_linux_url']['url'], $cloudPublicUrl.'/'))
            <button type="submit" form="file-delete-download_linux_url"
                    class="btn" style="color:#dc2626; border-color:#fca5a5; background:#fef2f2;"
                    onclick="return confirm('فایل از فضای ابری آروان حذف شود؟ این عمل برگشت‌پذیر نیست.');">
                حذف از آروان
            </button>
            @endif
        </div>
        @endif
    </div>

    <div class="form-panel" style="margin-top:20px;">
        <h2 class="admin-section-title">گوگل آنالیتیکس و بنر رضایت کوکی</h2>
        <p class="hint" style="margin:6px 0 12px;">
            در صورت فعال بودن بنر کوکی همراه با گوگل آنالیتیکس، تا پیش از کلیک کاربر روی «پذیرفتن»، کوکی آمار ثبت نمی‌شود (مطابق با Google Consent Mode v2).
        </p>

        <div class="field">
            <label style="display:flex; align-items:center; gap:8px;">
                <input type="checkbox" name="cookie_banner_enabled" value="1"
                       {{ old('cookie_banner_enabled', $cookieBannerEnabled) ? 'checked' : '' }}>
                نمایش بنر رضایت کوکی (Cookie Consent) در پایین سایت
            </label>
        </div>

        <div class="field" style="margin-top:14px;">
            <label style="display:flex; align-items:center; gap:8px;">
                <input type="checkbox" name="ga_enabled" value="1"
                       {{ old('ga_enabled', $gaEnabled) ? 'checked' : '' }}>
                گوگل آنالیتیکس (GA4) فعال شود
            </label>
        </div>

        <div class="field">
            <label for="ga_measurement_id">شناسه اندازه‌گیری گوگل آنالیتیکس (Measurement ID)</label>
            <input type="text" id="ga_measurement_id" name="ga_measurement_id" dir="ltr"
                   value="{{ old('ga_measurement_id', $gaMeasurementId) }}"
                   placeholder="G-XXXXXXXXXX">
            <p class="hint">
                این شناسه از پنل Google Analytics ← Admin ← Data Streams کپی می‌شود و با <code>G-</code> شروع می‌شود.
            </p>
            @error('ga_measurement_id')
            <p class="hint" style="color:#dc2626; margin:6px 0 0;">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="form-actions" style="max-width:860px;">
        <button type="submit" class="btn btn-primary">ذخیره</button>
        <a href="{{ route('admin.dashboard') }}" class="btn">بازگشت</a>
    </div>
</form>

@foreach (['download_windows_url', 'download_portable_url', 'download_macos_url', 'download_macos_intel_url', 'download_linux_url'] as $downloadKey)
    @if ($downloads[$downloadKey]['url'])
        <form id="unlink-{{ $downloadKey }}" method="post" action="{{ route('admin.downloads.unlink', ['download' => $downloadKey]) }}" style="display:none;">
            @csrf
        </form>
        <form id="file-delete-{{ $downloadKey }}" method="post" action="{{ route('admin.downloads.file-delete', ['download' => $downloadKey]) }}" style="display:none;">
            @csrf
        </form>
    @endif
@endforeach

<div id="arvan-bucket-files" class="form-panel" style="margin-top:20px;">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap;">
        <h2 class="admin-section-title" style="margin:0;">فایل‌های داخل باکت آروان ({{ $cloud['arvan_bucket'] ?: 'تنظیم‌نشده' }})</h2>
        <a href="{{ route('admin.settings.edit', ['scan_cloud' => 1]) }}#arvan-bucket-files" class="btn">
            {{ $cloudScan['scanned'] ? 'به‌روزرسانی لیست آروان' : 'خواندن فایل‌های باکت آروان' }}
        </a>
    </div>

    @if (! $cloudScan['scanned'])
        <p class="hint" style="margin:10px 0 0;">
            برای اینکه در هر رفرش صفحه درخواست اضافه به آروان ارسال نشود، لیست فایل‌ها فقط با زدن دکمه بالا خوانده می‌شود.
        </p>
    @elseif ($cloudScan['error'])
        <p class="hint" style="color:#dc2626; margin:10px 0 0;">{{ $cloudScan['error'] }}</p>
    @elseif (count($cloudScan['items']) === 0)
        <p class="hint" style="margin:10px 0 0;">باکت آروان خالی است (۰ فایل).</p>
    @else
        <div style="margin-top:14px; display:flex; flex-direction:column; gap:10px;">
            @foreach ($cloudScan['items'] as $item)
                <div style="border:1px solid #e5e7eb; border-radius:8px; padding:12px; display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap;">
                    <div>
                        <div>
                            <a href="{{ $item['url'] }}" target="_blank" rel="noopener" dir="ltr" style="font-weight:600;">{{ $item['path'] }}</a>
                            <span class="hint" style="margin-right:8px;">({{ $item['sizeLabel'] }})</span>
                        </div>
                        <p class="hint" style="margin:4px 0 0;">
                            @if (count($item['linkedTo']) > 0)
                                متصل به سایت: <strong style="color:#16a34a;">{{ implode('، ', $item['linkedTo']) }}</strong>
                            @else
                                به دکمه‌ای در سایت متصل نیست
                            @endif
                        </p>
                    </div>

                    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                        <form method="post" action="{{ route('admin.settings.update') }}" style="display:flex; gap:6px; align-items:center; margin:0;">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="cloud_action" value="attach">
                            <input type="hidden" name="cloud_file" value="{{ $item['path'] }}">
                            <select name="target_download" style="padding:6px 8px; border:1px solid #d1d5db; border-radius:6px;">
                                @foreach ($downloadTitles as $key => $title)
                                    <option value="{{ $key }}" {{ $item['suggestedKey'] === $key ? 'selected' : '' }}>{{ $title }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn">اتصال به سایت</button>
                        </form>

                        <form method="post" action="{{ route('admin.settings.update') }}" style="margin:0;"
                              onsubmit="return confirm('فایل «{{ $item['path'] }}» برای همیشه از باکت آروان حذف شود؟');">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="cloud_action" value="delete">
                            <input type="hidden" name="cloud_file" value="{{ $item['path'] }}">
                            <button type="submit" class="btn" style="color:#dc2626; border-color:#fca5a5; background:#fef2f2;">
                                حذف از آروان
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

<div class="form-panel" style="margin-top:20px;">
    <h2 class="admin-section-title">فایل‌ها کجا ذخیره می‌شوند؟</h2>
    <p class="hint" style="margin-top:10px;">
        آپلودها مستقیم در پوشه <code dir="ltr">public/downloads</code> ذخیره می‌شوند و نشانی‌شان به شکل
        <code dir="ltr">/downloads/windows-20261126-204500.exe</code> است. نیازی به <code dir="ltr">storage:link</code> نیست.
    </p>
    <p class="hint">
        اگر فایل از سقف آپلود بزرگ‌تر است، خودتان آن را در همان پوشه <code dir="ltr">public/downloads</code> بگذارید
        و نشانی‌اش را در فیلد بالا وارد کنید؛ آپلود لازم نیست.
    </p>
    <p class="hint">
        سقف فعلی آپلود: <strong>{{ $maxUploadLabel }}</strong>
        (php.ini: <code dir="ltr">upload_max_filesize={{ $phpUploadLabel }}</code>،
        <code dir="ltr">post_max_size={{ $phpPostLabel }}</code>).
        برای فایل بزرگ‌تر این دو مقدار را در php.ini بالا ببرید.
    </p>
    <p class="hint">
        اگر سقف روی «نامحدود» باشد، تنها محدودیت باقی‌مانده حجم فایل موقت روی دیسک است؛
        پس فضای خالی درایو <code dir="ltr">C:</code> را هم در نظر بگیرید.
    </p>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/landing-admin.js') }}?v={{ filemtime(public_path('js/landing-admin.js')) }}" defer></script>
@endpush
