@extends('layouts.admin')

@section('title', 'تنظیمات دانلود')

@section('content')
<div class="admin-head">
    <h1 class="admin-title">تنظیمات دانلود</h1>
    <a href="{{ route('docs.index') }}" target="_blank" rel="noopener" class="btn">مشاهده هدر سایت</a>
</div>

<form action="{{ route('admin.settings.update') }}" method="post" enctype="multipart/form-data">
    @csrf
    @method('PUT')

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
    </div>

    <div class="form-actions" style="max-width:860px;">
        <button type="submit" class="btn btn-primary">ذخیره</button>
        <a href="{{ route('admin.dashboard') }}" class="btn">بازگشت</a>
    </div>
</form>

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