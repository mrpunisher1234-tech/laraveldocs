@php
    $counts = array_count_values(array_column($landingSlides, 'kind'));
    $hiddenSlots = array_filter($landingMedia, fn ($media) => $media['hidden']);
@endphp
<section id="landing-media-order" class="form-panel" aria-labelledby="landing-order-heading" data-media-order>
    <h2 class="admin-section-title" id="landing-order-heading">رسانه‌های گالری صفحهٔ اصلی</h2>
    @if ($landingSlides !== [])
    <p class="hint">تعداد کل: <strong>{{ \App\Support\Persian::digits(count($landingSlides)) }} رسانه ({{ \App\Support\Persian::digits($counts['image'] ?? 0) }} تصویر و {{ \App\Support\Persian::digits($counts['video'] ?? 0) }} ویدیو)</strong></p>
    <p class="hint">هر رسانه را در همین ردیف ویرایش، حذف یا جابه‌جا کنید. برای اعمال جابه‌جایی‌ها، «ذخیره ترتیب نمایش» را بزنید.</p>
    <ol class="admin-media-order" role="list" data-media-order-list>
        @foreach ($landingSlides as $id => $slide)
        @php
            $isDefault = str_starts_with($id, 'slot-');
            $itemId = substr($id, $isDefault ? strlen('slot-') : strlen('gallery-'));
            $item = $isDefault ? [] : $landingGallery[$itemId];
            $kind = $slide['kind'];
            $mediaLabel = $kind === 'video' ? 'ویدیو' : 'تصویر';
            $hasPortraitPosterControls = isset($portraitPosterSlides[$id]);
            $portraitPoster = $portraitPosters[$id] ?? null;
            $canReplaceWithPortraitVideo = $hasPortraitPosterControls && ! $slide['portrait_video'];
            $preview = $kind === 'image' ? $slide['url'] : ($portraitPoster ?? $item['poster'] ?? null);
            $filename = rawurldecode(basename(parse_url($slide['url'], PHP_URL_PATH) ?: $slide['url']));
            $label = $slide['caption'] ?? $slide['label'] ?? $slide['alt'];
            $editing = $isDefault ? array_key_exists($itemId, (array) old('landing_source', [])) : is_array(old('landing_gallery.'.$itemId));
            $editing = $editing || $errors->has('portrait_poster_file.'.$id);
            $deleteUrl = $isDefault
                ? route('admin.settings.landing-media.slot.destroy', ['slot' => $itemId])
                : route('admin.settings.landing-media.destroy', ['item' => $itemId]);
        @endphp
        <li class="admin-media-order-row" id="landing-media-row-{{ $id }}" data-media-order-item="{{ $id }}">
            <input type="hidden" name="landing_order[]" value="{{ $id }}" form="landing-media-order-form">
            <span class="admin-media-order-position" data-media-order-position>{{ $loop->iteration }}</span>
            <span class="admin-media-order-preview" aria-hidden="true">
                @if ($preview)
                <img src="{{ asset($preview) }}" alt="" aria-hidden="true" loading="lazy" decoding="async">
                @else
                <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
                @endif
            </span>
            <div class="admin-media-order-info">
                <strong dir="auto" data-media-order-label>{{ $label }}</strong>
                <span class="hint">{{ $mediaLabel }} · {{ $isDefault ? 'پیش‌فرض' : 'افزوده‌شده' }}</span>
                <span class="admin-media-order-first">نمایش هنگام ورود</span>
                <div class="admin-gallery-actions">
                    <a class="admin-media-order-source" href="{{ asset($slide['url']) }}" target="_blank" rel="noopener noreferrer" dir="auto">{{ $filename ?: 'مشاهده فایل' }}</a>
                    <form action="{{ $deleteUrl }}" method="post" data-landing-media-delete>
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-sm btn-danger" type="submit" aria-label="حذف {{ $label }}">حذف</button>
                    </form>
                    <details class="admin-media-order-editor" @if ($editing) open @endif>
                        <summary class="btn btn-sm" aria-label="ویرایش {{ $label }}">ویرایش</summary>
                        @if ($canReplaceWithPortraitVideo)
                            <label class="hint">
                                <input type="checkbox" name="landing_portrait_video" value="{{ $id }}" form="landing-media-form-{{ $id }}" @checked(old('landing_portrait_video') === $id)>
                                جایگزینی با ویدیوی عمودی (۹:۱۶) با انتخاب فایل MP4 یا WebM یا وارد کردن نشانی آن
                            </label>
                        @endif
                        @if ($isDefault)
                            @include('admin.settings-landing-slot', ['slot' => $itemId, 'media' => $landingMedia[$itemId]])
                        @else
                            <form id="landing-media-form-{{ $id }}" action="{{ route('admin.settings.landing-media.update') }}" method="post" enctype="multipart/form-data">
                                @csrf
                                @method('PUT')
                                @include('admin.settings-gallery-row', ['rowId' => $itemId, 'row' => (array) old('landing_gallery.'.$itemId, ['source_url' => $slide['url']] + $item), 'isNew' => false, 'savedPoster' => $item['poster'] ?? null])
                                <input type="hidden" name="landing_gallery_complete" value="1">
                                <button type="submit" class="btn btn-sm btn-primary">ذخیره تغییرات</button>
                            </form>
                        @endif
                        @if ($hasPortraitPosterControls)
                            @include('admin.settings-portrait-poster')
                        @endif
                    </details>
                </div>
            </div>
            <div class="admin-media-order-controls" data-media-order-controls hidden>
                <button class="btn btn-sm" type="button" data-media-move="first" aria-label="جابه‌جایی به ابتدای فهرست">اول</button>
                <button class="btn btn-sm" type="button" data-media-move="up" aria-label="جابه‌جایی به بالا">بالا</button>
                <button class="btn btn-sm" type="button" data-media-move="down" aria-label="جابه‌جایی به پایین">پایین</button>
            </div>
        </li>
        @endforeach
    </ol>
    <span class="sr-only" role="status" data-media-order-status></span>
    <form id="landing-media-order-form" class="form-actions" action="{{ route('admin.settings.landing-media.order') }}" method="post">
        @csrf
        @method('PUT')
        <button class="btn btn-primary" type="submit">ذخیره ترتیب نمایش</button>
    </form>
    @else
    <p class="hint">هیچ رسانه‌ای برای نمایش وجود ندارد. می‌توانید رسانه‌ای اضافه کنید یا یک اسلاید پیش‌فرض را برگردانید.</p>
    @endif
    @if ($hiddenSlots !== [])
    <div class="admin-media-restore">
        <h3 class="admin-section-title">اسلایدهای پیش‌فرض پنهان</h3>
        <div class="admin-gallery-actions">
            @foreach ($hiddenSlots as $slot => $media)
            <form action="{{ route('admin.settings.landing-media.update') }}" method="post">
                @csrf
                @method('PUT')
                <button class="btn btn-sm" type="submit" name="landing_reset[{{ $slot }}]" value="1">بازگرداندن {{ $media['label'] }}</button>
            </form>
            @endforeach
        </div>
    </div>
    @endif
</section>
