@extends('layouts.admin')

@section('title', isset($group->id) ? 'ویرایش بخش' : 'بخش جدید')

@section('content')
<div class="admin-head">
    <h1 class="admin-title">{{ isset($group->id) ? 'ویرایش بخش' : 'بخش جدید' }}</h1>
</div>

<form action="{{ isset($group->id) ? route('admin.groups.update', $group) : route('admin.groups.store') }}"
      method="post" class="form-panel">
    @csrf
    @if (isset($group->id))
    @method('PUT')
    @endif

    <div class="field-row">
        <div class="field">
            <label for="title">عنوان بخش</label>
            <input type="text" id="title" name="title" value="{{ old('title', $group->title) }}" required>
            <p class="hint">نامی که در منوی کنار سایت دیده می‌شود، مثل «شروع» یا «پرداخت»</p>
        </div>
        <div class="field">
            <label for="slug">اسلاگ <span class="hint" style="display:inline;">(اختیاری)</span></label>
            <input type="text" id="slug" name="slug" value="{{ old('slug', $group->slug) }}" dir="ltr">
            <p class="hint">اگر خالی بماند از روی عنوان ساخته می‌شود</p>
        </div>
    </div>

    <div class="field">
        <label for="sort_order">ترتیب نمایش</label>
        <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $group->sort_order ?? 0) }}" min="0" max="9999" style="max-width:140px;">
        <p class="hint">عدد کمتر بالاتر در منو قرار می‌گیرد</p>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">ذخیره</button>
        <a href="{{ route('admin.groups.index') }}" class="btn">بازگشت</a>
    </div>
</form>
@endsection
