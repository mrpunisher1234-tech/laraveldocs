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
