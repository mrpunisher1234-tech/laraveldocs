<section class="form-panel admin-landing-gallery" id="landing-gallery-{{ $kind }}" aria-labelledby="gallery-heading-{{ $kind }}">
    <h2 class="admin-section-title" id="gallery-heading-{{ $kind }}">{{ $heading }}</h2>
    <p class="hint">اینجا فقط موارد افزوده‌شده را می‌بینید. همین موارد در <a href="#landing-media-order">فهرست کامل گالری</a> هم هستند؛ نمونه‌های پیش‌فرض در <a href="#landing-media-settings">فرم اسلایدهای پیش‌فرض</a> قرار دارند.</p>
    <p class="hint">با «افزودن {{ $mediaLabel }}» می‌توانید نشانی فایل موجود، متن و پیوند اسلاید را بدون آپلود وارد کنید. برای فایل‌های جدید، فایل را انتخاب کنید و سپس ذخیره کنید.</p>

    <form action="{{ route('admin.settings.landing-media.update') }}" method="post" enctype="multipart/form-data" data-gallery-editor>
        @csrf
        @method('PUT')
        <input type="hidden" name="landing_kind" value="{{ $kind }}">
        <div data-gallery-rows>
            @if (old('landing_kind') === $kind)
                @foreach ((array) old('landing_gallery', []) as $rowId => $row)
                    @if (is_array($row) && str_starts_with($rowId, 'new-'))
                        @include('admin.settings-gallery-row', ['isNew' => true])
                    @endif
                @endforeach
            @endif
        </div>
        <template data-gallery-row-template>
            @include('admin.settings-gallery-row', ['rowId' => '__row__', 'row' => [], 'isNew' => true])
        </template>
        <div class="admin-gallery-actions" data-gallery-controls hidden>
            <button type="button" class="btn" data-gallery-add>افزودن {{ $mediaLabel }}</button>
            <label class="btn admin-gallery-picker">
                انتخاب چند فایل {{ $mediaLabel }}
                <input type="file" multiple accept="{{ \App\Support\LandingMedia::MIME_TYPES[$kind] }}" data-gallery-pick>
            </label>
            <button type="submit" class="btn btn-primary" data-gallery-save>ذخیره رسانه‌های جدید</button>
        </div>
        <input type="hidden" name="landing_gallery_complete" value="1">
    </form>

    @php($addedItems = array_filter($landingGallery, fn ($item) => $item['kind'] === $kind))
    <h3 class="admin-section-title admin-gallery-list-title">{{ \App\Support\Persian::digits(count($addedItems)) }} {{ $mediaLabel }} ذخیره‌شده</h3>
    @forelse ($addedItems as $rowId => $item)
        @php($savedSource = \App\Support\LandingMedia::gallerySource($item))
        @php($source = asset($savedSource))
        @php($label = $item['caption'] ?? $item['alt'] ?? basename(parse_url($source, PHP_URL_PATH) ?: $source))
        <article class="admin-gallery-item">
            <div class="admin-gallery-preview">
                @if ($kind === 'image')
                    <img src="{{ $source }}" alt="{{ $item['alt'] ?? $label }}" loading="lazy" decoding="async">
                @else
                    <video src="{{ $source }}" controls playsinline preload="none" aria-label="{{ $label }}"></video>
                @endif
            </div>
            <div class="admin-gallery-details">
                <p dir="auto"><strong>{{ $label }}</strong></p>
                <div class="admin-gallery-actions">
                    <a href="{{ $source }}" class="btn btn-sm" target="_blank" rel="noopener noreferrer">مشاهده فایل</a>
                    <form id="landing-media-delete-gallery-{{ $rowId }}" action="{{ route('admin.settings.landing-media.destroy', ['item' => $rowId]) }}" method="post" data-landing-media-delete>
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-danger">حذف</button>
                    </form>
                </div>
                <details @if (is_array(old('landing_gallery.'.$rowId))) open @endif>
                    <summary>{{ $kind === 'video' ? 'ویرایش ویدیو و تصویر بندانگشتی' : 'ویرایش فایل، متن و پیوند' }}</summary>
                    <form action="{{ route('admin.settings.landing-media.update') }}" method="post" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="landing_kind" value="{{ $kind }}">
                        @include('admin.settings-gallery-row', ['row' => (array) old('landing_gallery.'.$rowId, ['source_url' => $savedSource] + $item), 'isNew' => false, 'savedPoster' => $kind === 'video' ? ($item['poster'] ?? null) : null])
                        <input type="hidden" name="landing_gallery_complete" value="1">
                        <button type="submit" class="btn btn-sm btn-primary">ذخیره تغییرات</button>
                    </form>
                </details>
            </div>
        </article>
    @empty
        <p class="hint">هنوز {{ $mediaLabel }} اضافه نشده است.</p>
    @endforelse
</section>
