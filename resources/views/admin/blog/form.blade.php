@extends('layouts.admin')

@section('title', isset($blogPost->id) ? 'ویرایش مقاله' : 'مقاله جدید')

@push('styles')
<style>
    .jalali-picker-wrap { position: relative; }
    .jalali-picker-field { position: relative; display: flex; align-items: center; }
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
    .jalali-picker-btn:hover { color: #09090b; }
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
    .jalali-popover[hidden] { display: none; }
    .jalali-head { display: flex; align-items: center; justify-content: space-between; gap: 6px; margin-bottom: 10px; }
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
    .jalali-nav-btn:hover { background: #f4f4f5; }
    .jalali-selectors { display: flex; align-items: center; gap: 6px; flex: 1; justify-content: center; }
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
    .jalali-weekdays, .jalali-days { display: grid; grid-template-columns: repeat(7, 1fr); gap: 2px; text-align: center; }
    .jalali-weekdays { margin-bottom: 4px; font-size: 11.5px; font-weight: 600; color: #71717a; }
    .jalali-weekdays span { padding: 4px 0; }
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
    .jalali-day:hover { background: #f4f4f5; }
    .jalali-day.is-today { border-color: #d4d4d8; font-weight: 600; }
    .jalali-day.is-selected, .jalali-day.is-selected:hover {
        background: #09090b;
        color: #ffffff;
        border-color: #09090b;
        font-weight: 600;
    }
    .jalali-foot { display: flex; align-items: center; justify-content: space-between; margin-top: 10px; padding-top: 8px; border-top: 1px solid #f4f4f5; }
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
    .jalali-foot-btn:hover { background: #f4f4f5; }
    .jalali-foot-btn.is-close { color: #71717a; }
</style>
@endpush

@section('content')
<div class="admin-head">
    <h1 class="admin-title">{{ isset($blogPost->id) ? 'ویرایش مقاله' : 'مقاله جدید' }}</h1>
    @if (isset($blogPost->id) && $blogPost->is_published)
    <a href="{{ route('blog.show', ['post' => $blogPost->slug]) }}" target="_blank" rel="noopener" class="btn">مشاهده در سایت</a>
    @endif
</div>

<form action="{{ isset($blogPost->id) ? route('admin.blog.update', $blogPost) : route('admin.blog.store') }}"
      method="post" class="form-panel" id="changelogForm">
    @csrf
    @if (isset($blogPost->id))
    @method('PUT')
    @endif

    <div class="field-row">
        <div class="field">
            <label for="title">عنوان مقاله</label>
            <input type="text" id="title" name="title" value="{{ old('title', $blogPost->title) }}" required>
        </div>
        <div class="field">
            <label for="slug">اسلاگ <span class="hint" style="display:inline;">(اختیاری)</span></label>
            <input type="text" id="slug" name="slug" value="{{ old('slug', $blogPost->slug) }}" dir="ltr">
            <p class="hint">اگر خالی باشد از عنوان ساخته می‌شود</p>
        </div>
    </div>

    <div class="field-row">
        <div class="field">
            <label for="category">دسته‌بندی</label>
            <input type="text" id="category" name="category" value="{{ old('category', $blogPost->category) }}" maxlength="100">
        </div>
        <div class="field">
            <label for="published_at_jalali">تاریخ انتشار (شمسی)</label>
            <div class="jalali-picker-wrap" id="jalaliPickerWrap">
                <input type="hidden" id="released_at" name="published_at" value="{{ old('published_at', $blogPost->published_at?->toDateString()) }}">
                <div class="jalali-picker-field">
                    <input type="text" id="released_at_jalali" class="jalali-picker-input" value="" placeholder="انتخاب تاریخ شمسی..." readonly autocomplete="off">
                    <button type="button" class="jalali-picker-btn" id="jalaliPickerToggle" aria-label="باز کردن تقویم شمسی">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/></svg>
                    </button>
                </div>
                <div class="jalali-popover" id="jalaliPopover" hidden></div>
            </div>
            <p class="hint">خالی بگذارید تا در صورت انتشار، زمان فعلی ثبت شود.</p>
        </div>
    </div>

    <div class="field">
        <label for="summary">خلاصه</label>
        <input type="text" id="summary" name="summary" value="{{ old('summary', $blogPost->summary) }}" maxlength="300">
    </div>

    <div class="field">
        <label for="cover_image">تصویر کاور (آدرس یا آپلود)</label>
        <input type="text" id="cover_image" name="cover_image" value="{{ old('cover_image', $blogPost->cover_image) }}" dir="ltr" placeholder="/images/... یا https://...">
        <input type="file" id="cover_image_file" accept="image/*" style="margin-top:8px;">
        <p class="hint" id="cover_image_status"></p>
    </div>

    <div class="field">
        <label for="content">محتوا</label>
        <textarea id="content" name="content" data-media-upload-url="{{ route('admin.media.upload') }}" required>{{ old('content', $blogPost->content) }}</textarea>
        <p class="hint editor-required-error" role="alert" hidden>محتوا را وارد کنید.</p>
        <p class="hint editor-upload-status" role="status" hidden></p>
        <p class="hint">
            با ویرایشگر متن غنی می‌توانید تیتر، لیست، لینک، جدول، تصویر، ویدیو، نقل‌قول و کد اضافه کنید.
            محتوا همچنان Markdown ذخیره می‌شود.
        </p>
    </div>

    <div class="field checkbox-row">
        <input type="checkbox" id="is_published" name="is_published" value="1" @checked(old('is_published', $blogPost->is_published ?? true))>
        <label for="is_published" style="margin:0;">انتشار در سایت</label>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">ذخیره</button>
        <a href="{{ route('admin.blog.index') }}" class="btn">بازگشت</a>
    </div>
</form>
@endsection

@push('scripts')
    @vite('resources/js/admin-editor.js')
    <script src="{{ asset('js/jalali-datepicker.js') }}?v={{ filemtime(public_path('js/jalali-datepicker.js')) }}"></script>
    <script>
    (function () {
        var fileInput = document.getElementById('cover_image_file');
        var target = document.getElementById('cover_image');
        var status = document.getElementById('cover_image_status');
        if (!fileInput || !target) return;

        fileInput.addEventListener('change', function () {
            var file = fileInput.files && fileInput.files[0];
            if (!file) return;

            var data = new FormData();
            data.append('file', file);
            data.append('storage', 'local');
            status.textContent = 'در حال آپلود تصویر...';

            fetch(@json(route('admin.media.upload')), {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': @json(csrf_token()),
                    'Accept': 'application/json'
                },
                body: data
            })
            .then(function (response) {
                return response.json().then(function (payload) {
                    return { ok: response.ok, payload: payload };
                });
            })
            .then(function (result) {
                if (!result.ok || !result.payload.url) {
                    throw new Error((result.payload && result.payload.message) || 'آپلود تصویر انجام نشد.');
                }
                target.value = result.payload.url;
                status.textContent = 'تصویر آپلود شد.';
            })
            .catch(function (error) {
                status.textContent = error.message;
            });
        });
    })();
    </script>
@endpush
