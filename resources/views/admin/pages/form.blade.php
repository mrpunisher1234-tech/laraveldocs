@extends('layouts.admin')

@section('title', isset($page->id) ? 'ویرایش صفحه' : 'صفحه جدید')

@section('content')
<div class="admin-head">
    <h1 class="admin-title">{{ isset($page->id) ? 'ویرایش صفحه' : 'صفحه جدید' }}</h1>
    @if (isset($page->id) && $page->is_published)
    <a href="{{ $page->url() }}" target="_blank" rel="noopener" class="btn">مشاهده در سایت</a>
    @endif
</div>

<form action="{{ isset($page->id) ? route('admin.pages.update', $page) : route('admin.pages.store') }}"
      method="post" class="form-panel">
    @csrf
    @if (isset($page->id))
    @method('PUT')
    @endif

    <div class="field-row">
        <div class="field">
            <label for="title">عنوان صفحه</label>
            <input type="text" id="title" name="title" value="{{ old('title', $page->title) }}" required>
        </div>
        <div class="field">
            <label for="group_id">بخش</label>
            <select id="group_id" name="group_id" required>
                @foreach ($groups as $group)
                <option value="{{ $group->id }}" @selected(old('group_id', $page->group_id) == $group->id)>{{ $group->title }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="field-row">
        <div class="field">
            <label for="slug">اسلاگ <span class="hint" style="display:inline;">(اختیاری)</span></label>
            <input type="text" id="slug" name="slug" value="{{ old('slug', $page->slug) }}" dir="ltr">
            <p class="hint">نشانی صفحه می‌شود، اگر خالی باشد از عنوان ساخته می‌شود</p>
        </div>
        <div class="field">
            <label for="sort_order">ترتیب در بخش</label>
            <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $page->sort_order ?? 0) }}" min="0" max="9999" style="max-width:140px;">
        </div>
    </div>

    <div class="field">
        <label for="summary">خلاصه <span class="hint" style="display:inline;">(اختیاری)</span></label>
        <input type="text" id="summary" name="summary" value="{{ old('summary', $page->summary) }}" maxlength="300">
        <p class="hint">یک خط توضیح که زیر عنوان صفحه نمایش داده می‌شود</p>
    </div>

    <div class="field">
        <label for="content">محتوا</label>
        <textarea id="content" name="content" data-media-upload-url="{{ route('admin.media.upload') }}" data-media-local-only="{{ $page->usesLocalMedia() ? 'true' : 'false' }}" required>{{ old('content', $page->content) }}</textarea>
        <p class="hint editor-required-error" role="alert" hidden>محتوا را وارد کنید.</p>
        <p class="hint editor-upload-status" role="status" hidden></p>
        <p class="hint">برای تغییر یا حذف پیوند عکس‌ها و ویدیوهای این صفحهٔ مستندات، آن‌ها را در همین محتوا ویرایش کنید.</p>
        <p class="hint">
            با ویرایشگر متن غنی می‌توانید تیتر، لیست، لینک، جدول، تصویر، ویدیو، نقل‌قول و کد اضافه کنید.
            تصاویر و ویدیوهای آپلودشده مستقیم در فضای ابری آروان ذخیره می‌شوند.
            دکمه <code>&lt;/&gt;</code> برای مشاهده و ویرایش HTML همان محتوا است.
            محتوا همچنان Markdown ذخیره می‌شود.
            اگر JavaScript غیرفعال باشد، ویرایش با Markdown در همین کادر ادامه پیدا می‌کند.
        </p>
    </div>

    <div class="field checkbox-row">
        <input type="checkbox" id="is_published" name="is_published" value="1" @checked(old('is_published', $page->is_published))>
        <label for="is_published" style="margin:0;">انتشار در سایت</label>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">ذخیره</button>
        <a href="{{ route('admin.pages.index') }}" class="btn">بازگشت</a>
    </div>
</form>
@endsection

@push('scripts')
    @vite('resources/js/admin-editor.js')
@endpush
