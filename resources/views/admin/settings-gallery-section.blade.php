<section class="form-panel admin-landing-gallery" id="landing-gallery-{{ $kind }}" aria-labelledby="gallery-heading-{{ $kind }}">
    <h2 class="admin-section-title" id="gallery-heading-{{ $kind }}">{{ $heading }}</h2>
    <p class="hint">
        @if ($kind === 'image')
        چند فایل تصویر انتخاب کنید یا با «افزودن تصویر با نشانی» نشانی مستقیم تصویر را بدهید. زیر هر اسلاید می‌توانید متن و پیوند بگذارید.
        @else
        چند فایل MP4 یا WebM انتخاب کنید و برای هر ویدیو متن زیر اسلاید را بنویسید.
        @endif
    </p>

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
            <label class="btn admin-gallery-picker">
                انتخاب چند فایل {{ $mediaLabel }}
                <input type="file" multiple accept="{{ \App\Support\LandingMedia::MIME_TYPES[$kind] }}" data-gallery-pick>
            </label>
            @if ($kind === 'image')
                <button type="button" class="btn" data-gallery-add>افزودن تصویر با نشانی</button>
            @endif
            <button type="submit" class="btn btn-primary" data-gallery-save>ذخیره رسانه‌های جدید</button>
        </div>
        <input type="hidden" name="landing_gallery_complete" value="1">
    </form>

    <h3 class="admin-section-title admin-gallery-list-title">{{ $heading }} ذخیره‌شده</h3>
    @forelse (array_filter($landingGallery, fn ($item) => $item['kind'] === $kind) as $rowId => $item)
        @php($source = asset($item['image_url'] ?? $item['path']))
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
                    <form action="{{ route('admin.settings.landing-media.destroy', ['item' => $rowId]) }}" method="post" data-gallery-delete>
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-danger">حذف از گالری</button>
                    </form>
                </div>
                <details @if (is_array(old('landing_gallery.'.$rowId))) open @endif>
                    <summary>ویرایش فایل، متن و پیوند</summary>
                    <form action="{{ route('admin.settings.landing-media.update') }}" method="post" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="landing_kind" value="{{ $kind }}">
                        @include('admin.settings-gallery-row', ['row' => (array) old('landing_gallery.'.$rowId, $item), 'isNew' => false])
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
