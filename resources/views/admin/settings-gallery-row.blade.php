<fieldset class="admin-gallery-row" data-gallery-row>
    <legend>{{ $mediaLabel }} گالری</legend>
    <input type="hidden" name="landing_gallery[{{ $rowId }}][kind]" value="{{ $kind }}">
    <div class="field-row">
        <div class="field">
            <label>
                نشانی مستقیم فایل (به‌جای آپلود)
                <input type="text" inputmode="url" @unless ($isNew) id="landing-source-gallery-{{ $rowId }}" @endunless
                       name="landing_gallery[{{ $rowId }}][source_url]" value="{{ is_string($row['source_url'] ?? null) ? $row['source_url'] : '' }}" placeholder="{{ $kind === 'video' ? '/videos/example.mp4' : '/images/docs/example.webp' }}" dir="ltr" maxlength="2048" data-gallery-source>
            </label>
        </div>
        <div class="field">
            <label>
                {{ $isNew ? 'فایل' : 'جایگزینی فایل' }} {{ $mediaLabel }}
                <input type="file" name="landing_gallery[{{ $rowId }}][file]" accept="{{ ($canReplaceWithPortraitVideo ?? false) ? implode(',', \App\Support\LandingMedia::MIME_TYPES) : \App\Support\LandingMedia::MIME_TYPES[$kind] }}">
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
            @if (! $isNew)
            <p class="hint">برای حذف پیوند بدون حذف رسانه، این کادر را خالی کنید و تغییرات را ذخیره کنید.</p>
            @endif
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
    @elseif ($kind === 'video' && ! ($row['portrait_video'] ?? false))
    @php
        $posterUrl = $row['poster_url'] ?? (($row['poster_uploaded'] ?? false) ? '' : ($row['poster'] ?? ''));
        $posterSideLabels = ['top' => 'بالا', 'right' => 'راست', 'bottom' => 'پایین', 'left' => 'چپ'];
    @endphp
    <fieldset class="admin-gallery-row">
        <legend>تصویر بندانگشتی ویدیوی افقی</legend>
        <div class="field-row">
            <div class="field">
                <label>
                    فایل تصویر بندانگشتی
                    <input type="file" name="landing_gallery[{{ $rowId }}][poster_file]" accept="{{ \App\Support\LandingMedia::MIME_TYPES['image'] }}">
                </label>
            </div>
            <div class="field">
                <label>
                    نشانی مستقیم تصویر
                    <input type="text" inputmode="url" name="landing_gallery[{{ $rowId }}][poster_url]" value="{{ is_string($posterUrl) ? $posterUrl : '' }}" placeholder="/images/docs/example.webp" dir="ltr" maxlength="2048">
                </label>
            </div>
        </div>
        @if (! $isNew && filled($savedPoster ?? null))
            <div class="field">
                <img src="{{ asset($savedPoster) }}" alt="پیش‌نمایش تصویر بندانگشتی" width="96" height="54" loading="lazy" style="object-fit: contain;">
                <label>
                    <input type="checkbox" name="landing_gallery[{{ $rowId }}][poster_clear]" value="1" @checked(($row['poster_clear'] ?? null) == 1)>
                    حذف تصویر و تنظیمات آن
                </label>
            </div>
        @endif
        <div class="field-row">
            @foreach (['width' => 'عرض', 'height' => 'ارتفاع'] as $dimension => $dimensionLabel)
                <div class="field">
                    <label>
                        {{ $dimensionLabel }} (px)
                        <input type="number" name="landing_gallery[{{ $rowId }}][poster_{{ $dimension }}]" value="{{ is_numeric($row['poster_'.$dimension] ?? null) ? $row['poster_'.$dimension] : '' }}" min="1" max="2400" step="1" dir="ltr">
                    </label>
                </div>
            @endforeach
        </div>
        @foreach (['padding' => ['فاصلهٔ داخلی', 0, 500], 'margin' => ['فاصلهٔ بیرونی', -500, 1000]] as $spacing => [$spacingLabel, $minimum, $maximum])
            @foreach (array_chunk(\App\Support\LandingMedia::POSTER_SIDES, 2) as $sides)
                <div class="field-row">
                    @foreach ($sides as $side)
                        @php
                            $spacingKey = 'poster_'.$spacing;
                            $field = $spacingKey.'_'.$side;
                            $value = $row[$field] ?? $row[$spacingKey][$side] ?? null;
                        @endphp
                        <div class="field">
                            <label>
                                {{ $spacingLabel }} {{ $posterSideLabels[$side] }} (px)
                                <input type="number" name="landing_gallery[{{ $rowId }}][{{ $field }}]" value="{{ is_numeric($value) ? $value : '' }}" min="{{ $minimum }}" max="{{ $maximum }}" step="1" dir="ltr">
                            </label>
                        </div>
                    @endforeach
                </div>
            @endforeach
        @endforeach
    </fieldset>
    @endif
    @if ($isNew)
        <button type="button" class="btn btn-sm btn-danger" data-gallery-remove>لغو افزودن</button>
    @endif
</fieldset>
