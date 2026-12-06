<fieldset class="admin-gallery-row" data-gallery-row>
    <legend>{{ $mediaLabel }} گالری</legend>
    <input type="hidden" name="landing_gallery[{{ $rowId }}][kind]" value="{{ $kind }}">
    <div class="field-row">
        <div class="field">
            <label>
                نشانی مستقیم فایل (به‌جای آپلود)
                <input type="text" inputmode="url" name="landing_gallery[{{ $rowId }}][source_url]" value="{{ is_string($row['source_url'] ?? null) ? $row['source_url'] : '' }}" placeholder="{{ $kind === 'video' ? '/videos/example.mp4' : '/images/docs/example.webp' }}" dir="ltr" maxlength="2048" data-gallery-source>
            </label>
        </div>
        <div class="field">
            <label>
                {{ $isNew ? 'فایل' : 'جایگزینی فایل' }} {{ $mediaLabel }}
                <input type="file" name="landing_gallery[{{ $rowId }}][file]" accept="{{ \App\Support\LandingMedia::MIME_TYPES[$kind] }}">
            </label>
        </div>
    </div>
    <div class="field-row">
        <div class="field">
            <label>
                متن زیر اسلاید (اختیاری)
                <input type="text" name="landing_gallery[{{ $rowId }}][caption]" value="{{ is_string($row['caption'] ?? null) ? $row['caption'] : '' }}" maxlength="160" dir="auto">
            </label>
        </div>
        <div class="field">
            <label>
                نشانی مقصد زیر اسلاید (اختیاری)
                <input type="url" name="landing_gallery[{{ $rowId }}][link_url]" value="{{ is_string($row['link_url'] ?? null) ? $row['link_url'] : '' }}" placeholder="https://example.com/page" dir="ltr" maxlength="2048">
            </label>
        </div>
    </div>
    @if ($kind === 'image')
    <div class="field-row">
        <div class="field">
            <label>
                متن جایگزین تصویر برای دسترس‌پذیری (اختیاری)
                <input type="text" name="landing_gallery[{{ $rowId }}][alt]" value="{{ is_string($row['alt'] ?? null) ? $row['alt'] : '' }}" maxlength="160">
            </label>
        </div>
    </div>
    @endif
    @if ($isNew)
        <button type="button" class="btn btn-sm btn-danger" data-gallery-remove>لغو افزودن</button>
    @endif
</fieldset>
