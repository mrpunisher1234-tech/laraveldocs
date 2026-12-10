@extends('layouts.admin')

@section('title', 'تنظیمات لندینگ پیج')

@push('styles')
<style>
    #landing-content-form :is(textarea, .ck-editor__editable) { min-height: 88px; }
    #landing-content-form [hidden] { display: none; }
    .admin-landing-content-group + .admin-landing-content-group {
        margin-block-start: 24px;
        padding-block-start: 24px;
        border-block-start: 1px solid var(--border);
    }
    .admin-landing-faq-row {
        min-inline-size: 0;
        margin: 0 0 12px;
        padding: 14px;
        border: 1px solid var(--border);
        border-radius: var(--radius);
    }
</style>
@endpush

@section('content')
@php
    $sections = [
        'روش‌های ساخت اپلیکیشن' => [
            'modes_title' => 'عنوان بخش روش‌های ساخت',
            'webview_title' => 'عنوان وب‌ویو',
            'webview_body' => 'توضیحات وب‌ویو',
            'native_title' => 'عنوان نیتیو',
            'native_body' => 'توضیحات نیتیو',
            'modes_note' => 'یادداشت روش‌های ساخت (اختیاری)',
        ],
        'انتشار اپلیکیشن' => [
            'distribution_title' => 'عنوان بخش انتشار',
            'distribution_intro' => 'مقدمهٔ انتشار',
            'distribution_stores' => 'فروشگاه‌ها و روش‌های انتشار',
            'distribution_note' => 'یادداشت انتشار (اختیاری)',
        ],
    ];
    $faqTitle = old('faq_title', $landingContent['faq_title']);
    $faq = old('faq', $landingContent['faq']);
    $faq = is_array($faq) ? array_values($faq) : $landingContent['faq'];
@endphp

<div class="admin-head">
    <h1 class="admin-title">تنظیمات لندینگ پیج</h1>
    <a href="{{ route('home') }}" target="_blank" rel="noopener" class="btn">مشاهده صفحهٔ اصلی</a>
</div>
<p class="hint">متن بخش‌های اطلاعاتی و سوالات متداول را ویرایش کنید. تغییرات پس از ذخیره در صفحهٔ اصلی نمایش داده می‌شوند.</p>

<form id="landing-content-form" class="form-panel" action="{{ route('admin.settings.landing-content.update') }}" method="post">
    @csrf
    @method('PUT')

    @foreach ($sections as $heading => $fields)
    <section class="admin-landing-content-group" aria-labelledby="landing-settings-section-{{ $loop->index }}">
        <h2 class="admin-section-title" id="landing-settings-section-{{ $loop->index }}">{{ $heading }}</h2>
        @foreach ($fields as $name => $label)
        @php($value = old($name, $landingContent[$name]))
        <div class="field">
            <label for="{{ $name }}">{{ $label }}</label>
            @if (str_ends_with($name, '_title'))
            <input type="text" id="{{ $name }}" name="{{ $name }}" value="{{ is_string($value) ? $value : '' }}" maxlength="160" required>
            @else
            <textarea id="{{ $name }}" name="{{ $name }}" rows="3" maxlength="3000" data-landing-editor @required(! str_ends_with($name, '_note'))>{{ is_string($value) ? $value : '' }}</textarea>
            @endif
        </div>
        @endforeach
    </section>
    @endforeach

    <section class="admin-landing-content-group" aria-labelledby="landing-settings-faq">
        <h2 class="admin-section-title" id="landing-settings-faq">سوالات متداول</h2>
        <div class="field">
            <label for="faq_title">عنوان بخش سوالات متداول</label>
            <input type="text" id="faq_title" name="faq_title" value="{{ is_string($faqTitle) ? $faqTitle : '' }}" maxlength="160" required>
        </div>
        <div data-landing-faq-list data-max-items="{{ $faqLimit }}">
            @foreach ($faq as $index => $item)
            @include('admin.settings-landing-faq-row', ['index' => $index, 'item' => (array) $item])
            @endforeach
        </div>
        <template data-landing-faq-template>
            @include('admin.settings-landing-faq-row', ['index' => '__index__', 'item' => []])
        </template>
        <button type="button" class="btn" data-landing-faq-add hidden>افزودن سوال</button>
    </section>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">ذخیره تغییرات</button>
    </div>
</form>
@endsection

@push('scripts')
    @vite('resources/js/admin-editor.js')
@endpush
