@extends('layouts.admin')

@section('title', 'رسانه‌های صفحهٔ اصلی')

@section('content')
<div class="admin-head">
    <h1 class="admin-title">رسانه‌های صفحهٔ اصلی</h1>
    <a href="{{ route('home') }}" target="_blank" rel="noopener" class="btn">مشاهده صفحهٔ اصلی</a>
</div>
<p class="hint">این بخش برای تصاویر و ویدیوهای گالری صفحهٔ اصلی است. برای ویرایش یا حذف رسانه‌های مستندات، صفحهٔ مربوط را از <a href="{{ route('admin.pages.index') }}">فهرست صفحه‌های مستندات</a> باز کنید.</p>

@if (session('error'))
<div class="errors-box" role="alert">{{ session('error') }}</div>
@endif

<section class="form-panel admin-landing-add" id="samandehi-logo-settings" aria-labelledby="samandehi-logo-heading">
    <h2 class="admin-section-title" id="samandehi-logo-heading">لوگوی ساماندهی</h2>
    <p class="hint">لوگو فقط در صفحهٔ اصلی، در اندازهٔ ۱۰۰ × ۱۰۰، سمت چپ بالای فوتر و در پنجره‌های ۱۱۰۰ پیکسل و بزرگ‌تر نمایش داده می‌شود.</p>
    @if ($samandehiLogoUrl !== null)
    <img src="{{ $samandehiLogoUrl }}" alt="پیش‌نمایش لوگوی ساماندهی" width="96" height="96" style="object-fit:contain;">
    @endif

    <form action="{{ route('admin.settings.samandehi-logo.update') }}" method="post" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @php
            $logoSvgInput = old('samandehi_logo_svg');
            $logoLinkInput = old('samandehi_logo_link', $samandehiLogoLink);
        @endphp
        <div class="field">
            <label for="samandehi-logo-file">فایل لوگو</label>
            <input type="file" id="samandehi-logo-file" name="samandehi_logo" accept="image/png,image/jpeg,image/webp">
            <p class="hint">PNG، JPEG یا WebP تا ۲ مگابایت.</p>
        </div>
        <div class="field">
            <label for="samandehi-logo-svg">کد SVG لوگو</label>
            <textarea id="samandehi-logo-svg" name="samandehi_logo_svg" dir="ltr" rows="4" maxlength="65536" spellcheck="false" style="direction:ltr;min-height:0;">{{ is_string($logoSvgInput) ? $logoSvgInput : '' }}</textarea>
            <p class="hint">برای جایگزینی لوگو، یک فایل انتخاب کنید یا کد کامل SVG را وارد کنید. برای نگه‌داشتن لوگوی فعلی، هر دو را خالی بگذارید.</p>
        </div>
        <div class="field">
            <label for="samandehi-logo-link">نشانی پیوند لوگو (اختیاری)</label>
            <input type="url" id="samandehi-logo-link" name="samandehi_logo_link" value="{{ is_string($logoLinkInput) ? $logoLinkInput : '' }}" dir="ltr" maxlength="2048">
            <p class="hint">نشانی با https:// یا http:// شروع شود. اگر خالی باشد، لوگو بدون پیوند نمایش داده می‌شود.</p>
        </div>
        <button type="submit" class="btn btn-primary">ذخیره تنظیمات لوگو</button>
    </form>

    @if ($samandehiLogoUrl !== null)
    <form action="{{ route('admin.settings.samandehi-logo.destroy') }}" method="post">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-danger">حذف لوگو</button>
    </form>
    @endif
</section>

<section class="form-panel admin-landing-add" id="landing-media-add" aria-labelledby="landing-add-heading">
    <h2 class="admin-section-title" id="landing-add-heading">افزودن رسانه به گالری صفحهٔ اصلی</h2>
    <p class="hint">فایل را انتخاب کنید یا نشانی مستقیم آن را وارد کنید. سقف آپلود: {{ $maxUploadLabel }}.</p>
    @include('admin.settings-gallery-add', ['kind' => 'image', 'mediaLabel' => 'تصویر'])
    @include('admin.settings-gallery-add', ['kind' => 'video', 'mediaLabel' => 'ویدیو'])
</section>

@include('admin.settings-landing-order')
@endsection

@push('scripts')
<script src="{{ asset('js/landing-admin.js') }}?v={{ filemtime(public_path('js/landing-admin.js')) }}" defer></script>
@endpush
