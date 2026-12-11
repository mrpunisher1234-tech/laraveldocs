@php($source = old('landing_source.'.$slot, $media['url']))
@php($caption = old('landing_caption.'.$slot, $media['caption_override']))
@php($link = old('landing_link.'.$slot, $media['link']))
<form id="landing-media-form-{{ $id }}" action="{{ route('admin.settings.landing-media.update') }}" method="post" enctype="multipart/form-data">
    @csrf
    @method('PUT')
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
                       accept="{{ $canReplaceWithPortraitVideo ? implode(',', \App\Support\LandingMedia::MIME_TYPES) : \App\Support\LandingMedia::MIME_TYPES[$media['kind']] }}">
                @if ($media['custom'])
                <label class="hint"><input type="checkbox" name="landing_reset[{{ $slot }}]" value="1" @checked(old('landing_reset.'.$slot))> بازگشت به فایل پیش‌فرض</label>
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
                <p class="hint">برای حذف پیوند بدون حذف رسانه، این کادر را خالی کنید و تغییرات را ذخیره کنید.</p>
            </div>
        </div>
        <div class="field">
            <label for="landing-alt-{{ $slot }}">توضیح رسانه برای صفحه‌خوان (برای فایل سفارشی)</label>
            <input type="text" id="landing-alt-{{ $slot }}" name="landing_alt[{{ $slot }}]"
                   value="{{ old('landing_alt.'.$slot, $media['alt_override']) }}" maxlength="160" dir="auto">
        </div>
    </fieldset>
    <button type="submit" class="btn btn-sm btn-primary">ذخیره تغییرات</button>
</form>
