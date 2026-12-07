@extends('layouts.admin')

@section('title', 'رسانه‌های صفحهٔ اصلی')

@section('content')
<div class="admin-head">
    <h1 class="admin-title">رسانه‌های صفحهٔ اصلی</h1>
    <a href="{{ route('home') }}" target="_blank" rel="noopener" class="btn">مشاهده صفحهٔ اصلی</a>
</div>

@if (session('error'))
<div class="errors-box" role="alert">{{ session('error') }}</div>
@endif

@include('admin.settings-landing-order')

<form id="landing-media-settings" class="form-panel" action="{{ route('admin.settings.landing-media.update') }}" method="post" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    <h2 class="admin-section-title">اسلایدهای پیش‌فرض</h2>
    <p class="hint">برای استفاده از فایل موجود، نشانی مستقیم آن را وارد کنید و فایلی برای آپلود انتخاب نکنید. سقف آپلود: {{ $maxUploadLabel }}.</p>
    <p class="hint">متن و نشانی مقصد زیر هر اسلاید دیده می‌شوند و بدون تغییر فایل هم قابل ذخیره‌اند.</p>
    @foreach ($landingMedia as $slot => $media)
    @php($source = old('landing_source.'.$slot))
    @php($caption = old('landing_caption.'.$slot, $media['caption_override']))
    @php($link = old('landing_link.'.$slot, $media['link']))
    <fieldset class="admin-gallery-row">
        <legend>{{ $media['label'] }}</legend>
        <div class="field-row">
            <div class="field">
                <label for="landing-source-{{ $slot }}">نشانی مستقیم فایل (به‌جای آپلود)</label>
                <input type="text" inputmode="url" id="landing-source-{{ $slot }}" name="landing_source[{{ $slot }}]"
                       value="{{ is_string($source) ? $source : '' }}" dir="ltr" maxlength="2048"
                       placeholder="{{ $media['kind'] === 'video' ? '/videos/example.mp4' : '/images/docs/example.webp' }}">
            </div>
            <div class="field">
                <label for="landing-media-{{ $slot }}">بارگذاری فایل جدید</label>
                <input type="file" id="landing-media-{{ $slot }}" name="landing_media[{{ $slot }}]"
                       accept="{{ \App\Support\LandingMedia::MIME_TYPES[$media['kind']] }}">
                <div class="admin-gallery-actions">
                    <a class="hint" href="{{ asset($media['url']) }}" target="_blank" rel="noopener noreferrer">{{ $media['custom'] ? 'مشاهده فایل فعلی' : 'مشاهده نمونهٔ پیش‌فرض' }}</a>
                    @unless ($media['hidden'])
                    <button class="btn btn-sm btn-danger" type="submit" form="landing-media-delete-slot-{{ $slot }}" aria-label="حذف {{ $media['label'] }}">حذف</button>
                    @endunless
                </div>
                @if ($media['custom'] || $media['hidden'])
                <label class="hint"><input type="checkbox" name="landing_reset[{{ $slot }}]" value="1" @checked(old('landing_reset.'.$slot))> {{ $media['hidden'] ? 'نمایش دوبارهٔ فایل پیش‌فرض' : 'بازگشت به فایل پیش‌فرض' }}</label>
                @endif
            </div>
        </div>
        <div class="field-row">
            <div class="field">
                <label for="landing-caption-{{ $slot }}">متن زیر اسلاید</label>
                <input type="text" id="landing-caption-{{ $slot }}" name="landing_caption[{{ $slot }}]"
                       value="{{ is_string($caption) ? $caption : '' }}" placeholder="{{ $media['caption_default'] }}" maxlength="160" dir="auto">
            </div>
            <div class="field">
                <label for="landing-link-{{ $slot }}">نشانی مقصد زیر اسلاید (اختیاری)</label>
                <input type="url" id="landing-link-{{ $slot }}" name="landing_link[{{ $slot }}]"
                       value="{{ is_string($link) ? $link : '' }}" placeholder="https://example.com/page" dir="ltr" maxlength="2048">
            </div>
        </div>
        <div class="field">
            <label for="landing-alt-{{ $slot }}">توضیح رسانه برای صفحه‌خوان (برای فایل سفارشی)</label>
            <input type="text" id="landing-alt-{{ $slot }}" name="landing_alt[{{ $slot }}]"
                   value="{{ old('landing_alt.'.$slot, $media['alt_override']) }}" maxlength="160" dir="auto">
        </div>
    </fieldset>
    @endforeach
    <div class="form-actions">
        <button type="submit" class="btn btn-primary">ذخیره اسلایدهای پیش‌فرض</button>
    </div>
</form>

@foreach ($landingMedia as $slot => $media)
    @unless ($media['hidden'])
    <form id="landing-media-delete-slot-{{ $slot }}" action="{{ route('admin.settings.landing-media.slot.destroy', ['slot' => $slot]) }}" method="post" data-landing-media-delete hidden>
        @csrf
        @method('DELETE')
    </form>
    @endunless
@endforeach

@include('admin.settings-gallery-section', ['kind' => 'image', 'heading' => 'تصاویر گالری', 'mediaLabel' => 'تصویر'])
@include('admin.settings-gallery-section', ['kind' => 'video', 'heading' => 'ویدیوهای گالری', 'mediaLabel' => 'ویدیو'])
@endsection

@push('scripts')
<script src="{{ asset('js/landing-admin.js') }}?v={{ filemtime(public_path('js/landing-admin.js')) }}" defer></script>
@endpush
