@extends('layouts.admin')

@section('title', isset($changelog->id) ? 'ویرایش نسخه' : 'نسخه جدید')

@section('content')
<div class="admin-head">
    <h1 class="admin-title">{{ isset($changelog->id) ? 'ویرایش نسخه' : 'نسخه جدید' }}</h1>
    @if (isset($changelog->id) && $changelog->is_published)
    <a href="{{ route('changelog.index') }}" target="_blank" rel="noopener" class="btn">مشاهده در سایت</a>
    @endif
</div>

<form action="{{ isset($changelog->id) ? route('admin.changelogs.update', $changelog) : route('admin.changelogs.store') }}"
      method="post" class="form-panel">
    @csrf
    @if (isset($changelog->id))
    @method('PUT')
    @endif

    <div class="field-row">
        <div class="field">
            <label for="version">شمارهٔ نسخه</label>
            <input type="text" id="version" name="version" value="{{ old('version', $changelog->version) }}" dir="ltr" required>
            <p class="hint">مثل ۴.۱.۲ — با نقطه و بدون فاصله</p>
        </div>
        <div class="field">
            <label for="title">عنوان نسخه</label>
            <input type="text" id="title" name="title" value="{{ old('title', $changelog->title) }}" required>
        </div>
    </div>

    <div class="field-row">
        <div class="field">
            <label for="released_at">تاریخ انتشار</label>
            <input type="date" id="released_at" name="released_at" value="{{ old('released_at', $changelog->released_at?->toDateString()) }}" dir="ltr" required>
        </div>
        <div class="field">
            <label for="download_url">نشانی دانلود <span class="hint" style="display:inline;">(اختیاری)</span></label>
            <input type="url" id="download_url" name="download_url" value="{{ old('download_url', $changelog->download_url) }}" dir="ltr" placeholder="https://">
            <p class="hint">اگر پر شود، دکمهٔ «دانلود» کنار نسخه نمایش داده می‌شود</p>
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
        <input type="checkbox" id="is_published" name="is_published" value="1" @checked(old('is_published', $changelog->is_published))>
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
@endpush
