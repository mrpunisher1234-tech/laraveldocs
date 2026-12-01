@extends('layouts.admin')

@section('title', isset($changelog->id) ? 'ویرایش نسخه' : 'نسخه جدید')

@push('styles')
<style>
    .jalali-picker-wrap {
        position: relative;
    }

    .jalali-picker-field {
        position: relative;
        display: flex;
        align-items: center;
    }

    .jalali-picker-input {
        width: 100%;
        padding-inline-end: 36px;
        cursor: pointer;
        background: #ffffff;
    }

    .jalali-picker-btn {
        position: absolute;
        inset-inline-end: 8px;
        top: 50%;
        transform: translateY(-50%);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 24px;
        height: 24px;
        padding: 0;
        border: 0;
        background: transparent;
        color: #71717a;
        cursor: pointer;
    }

    .jalali-picker-btn:hover {
        color: #09090b;
    }

    .jalali-popover {
        position: absolute;
        top: calc(100% + 6px);
        inset-inline-start: 0;
        z-index: 250;
        width: 280px;
        padding: 12px;
        border: 1px solid #e4e4e7;
        border-radius: 10px;
        background: #ffffff;
        box-shadow: 0 12px 32px -8px rgba(0, 0, 0, 0.16);
        direction: rtl;
    }

    .jalali-popover[hidden] {
        display: none;
    }

    .jalali-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        margin-bottom: 10px;
    }

    .jalali-nav-btn {
        width: 28px;
        height: 28px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #e4e4e7;
        border-radius: 6px;
        background: #ffffff;
        color: #09090b;
        cursor: pointer;
        font-family: inherit;
    }

    .jalali-nav-btn:hover {
        background: #f4f4f5;
    }

    .jalali-selectors {
        display: flex;
        align-items: center;
        gap: 6px;
        flex: 1;
        justify-content: center;
    }

    .jalali-selectors select {
        height: 28px;
        padding: 0 6px;
        border: 1px solid #e4e4e7;
        border-radius: 6px;
        background: #ffffff;
        color: #09090b;
        font-family: inherit;
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
    }

    .jalali-weekdays,
    .jalali-days {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 2px;
        text-align: center;
    }

    .jalali-weekdays {
        margin-bottom: 4px;
        font-size: 11.5px;
        font-weight: 600;
        color: #71717a;
    }

    .jalali-weekdays span {
        padding: 4px 0;
    }

    .jalali-day {
        height: 32px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid transparent;
        border-radius: 6px;
        background: transparent;
        color: #09090b;
        font-family: inherit;
        font-size: 12.5px;
        cursor: pointer;
    }

    .jalali-day:hover {
        background: #f4f4f5;
    }

    .jalali-day.is-today {
        border-color: #d4d4d8;
        font-weight: 600;
    }

    .jalali-day.is-selected,
    .jalali-day.is-selected:hover {
        background: #09090b;
        color: #ffffff;
        border-color: #09090b;
        font-weight: 600;
    }

    .jalali-foot {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-top: 10px;
        padding-top: 8px;
        border-top: 1px solid #f4f4f5;
    }

    .jalali-foot-btn {
        border: 0;
        background: transparent;
        color: #0284c7;
        font-family: inherit;
        font-size: 12.5px;
        font-weight: 500;
        cursor: pointer;
        padding: 4px 6px;
        border-radius: 6px;
    }

    .jalali-foot-btn:hover {
        background: #f4f4f5;
    }

    .jalali-foot-btn.is-close {
        color: #71717a;
    }
</style>
@endpush

@section('content')
<div class="admin-head">
    <h1 class="admin-title">{{ isset($changelog->id) ? 'ویرایش نسخه' : 'نسخه جدید' }}</h1>
    @if (isset($changelog->id) && $changelog->is_published)
    <a href="{{ route('changelog.index') }}" target="_blank" rel="noopener" class="btn">مشاهده در سایت</a>
    @endif
</div>

<form action="{{ isset($changelog->id) ? route('admin.changelogs.update', $changelog) : route('admin.changelogs.store') }}"
      method="post" class="form-panel" id="changelogForm">
    @csrf
    @if (isset($changelog->id))
    @method('PUT')
    @endif

    <div class="field-row">
        <div class="field">
            <label for="version">شمارهٔ نسخه</label>
            <input type="text" id="version" name="version" value="{{ old('version', $changelog->version) }}" dir="ltr" required>
            <p class="hint">مثل 1.0.0 — با ارقام انگلیسی و نقطه (در سایت فارسی نمایش داده می‌شود)</p>
        </div>
        <div class="field">
            <label for="title">عنوان نسخه</label>
            <input type="text" id="title" name="title" value="{{ old('title', $changelog->title) }}" required>
        </div>
    </div>

    <div class="field-row">
        <div class="field">
            <label for="released_at_jalali">تاریخ انتشار (شمسی)</label>
            <div class="jalali-picker-wrap" id="jalaliPickerWrap">
                <input type="hidden" id="released_at" name="released_at" value="{{ old('released_at', $changelog->released_at?->toDateString()) }}">
                <div class="jalali-picker-field">
                    <input type="text" id="released_at_jalali" class="jalali-picker-input" value="" placeholder="انتخاب تاریخ شمسی..." readonly required autocomplete="off">
                    <button type="button" class="jalali-picker-btn" id="jalaliPickerToggle" aria-label="باز کردن تقویم شمسی">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/></svg>
                    </button>
                </div>
                <div class="jalali-popover" id="jalaliPopover" hidden></div>
            </div>
            <p class="hint">تاریخ به شمسی انتخاب می‌شود و خودکار در دیتابیس ذخیره می‌گردد</p>
        </div>
    </div>

    <div class="field">
        <label for="content">محتوا</label>
        <textarea id="content" name="content" data-media-upload-url="{{ route('admin.media.upload') }}" required>{{ old('content', $changelog->content) }}</textarea>
        <p class="hint editor-required-error" role="alert" hidden>محتوا را وارد کنید.</p>
        <p class="hint editor-upload-status" role="status" hidden></p>
        <p class="hint">
            با ویرایشگر متن غنی می‌توانید تیتر، لیست، لینک، جدول، تصویر، ویدیو، نقل‌قول و کد اضافه کنید.
            تصاویر و ویدیوهای آپلودشده مستقیم در فضای ابری آروان ذخیره می‌شوند.
            محتوا همچنان Markdown ذخیره می‌شود.
        </p>
    </div>

    <div class="field checkbox-row">
        <input type="checkbox" id="is_published" name="is_published" value="1" @checked(old('is_published', $changelog->is_published ?? true))>
        <label for="is_published" style="margin:0;">انتشار در سایت</label>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">ذخیره</button>
        <a href="{{ route('admin.changelogs.index') }}" class="btn">بازگشت</a>
    </div>
</form>
@endsection

@push('scripts')
    @vite('resources/js/admin-editor.js')
    <script src="{{ asset('js/jalali-datepicker.js') }}?v={{ filemtime(public_path('js/jalali-datepicker.js')) }}"></script>
@endpush
