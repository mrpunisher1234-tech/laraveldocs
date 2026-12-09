<form id="landing-media-order" class="form-panel" action="{{ route('admin.settings.landing-media.order') }}" method="post" aria-labelledby="landing-order-heading" data-media-order-form>
    @csrf
    @method('PUT')
    <h2 class="admin-section-title" id="landing-order-heading">فهرست کامل گالری صفحهٔ اصلی — ترتیب نمایش</h2>
    <p class="hint">این فهرست همهٔ رسانه‌های فعال گالری صفحهٔ اصلی را نشان می‌دهد: هم اسلایدهای پیش‌فرض و هم رسانه‌های افزوده‌شده.</p>
    @if ($landingSlides !== [])
    @php($counts = array_count_values(array_column($landingSlides, 'kind')))
    <p class="hint">تعداد کل: <strong>{{ \App\Support\Persian::digits(count($landingSlides)) }} رسانه ({{ \App\Support\Persian::digits($counts['image'] ?? 0) }} تصویر و {{ \App\Support\Persian::digits($counts['video'] ?? 0) }} ویدیو)</strong></p>
    <p class="hint">اولین رسانه، اسلاید آغازین گالری است. برای تغییر ترتیب از دکمه‌های جابه‌جایی و برای تغییر نشانی فایل از «ویرایش» استفاده کنید.</p>
    <ol class="admin-media-order" role="list" data-media-order-list>
        @foreach ($landingSlides as $id => $slide)
        @php($preview = $slide['kind'] === 'image' ? $slide['url'] : ($slide['poster'] ?? null))
        @php($filename = rawurldecode(basename(parse_url($slide['url'], PHP_URL_PATH) ?: $slide['url'])))
        @php($label = $slide['caption'] ?? $slide['label'] ?? $slide['alt'])
        @php($isDefault = str_starts_with($id, 'slot-'))
        @php($sourceId = 'landing-source-'.($isDefault ? substr($id, strlen('slot-')) : $id))
        <li class="admin-media-order-row" data-media-order-item="{{ $id }}">
            <input type="hidden" name="landing_order[]" value="{{ $id }}">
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
                <span class="hint">{{ $slide['kind'] === 'video' ? 'ویدیو' : 'تصویر' }} · {{ $isDefault ? 'پیش‌فرض' : 'افزوده‌شده' }}</span>
                <span class="admin-media-order-first">نمایش هنگام ورود</span>
                <div class="admin-gallery-actions">
                    <a class="admin-media-order-source" href="{{ asset($slide['url']) }}" target="_blank" rel="noopener noreferrer" dir="auto">{{ $filename ?: 'مشاهده فایل' }}</a>
                    <a class="btn btn-sm" href="#{{ $sourceId }}" aria-label="ویرایش {{ $label }}">ویرایش</a>
                    <button class="btn btn-sm btn-danger" type="submit" form="landing-media-delete-{{ $id }}"
                            aria-label="حذف {{ $label }}">حذف</button>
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
    <div class="form-actions">
        <button class="btn btn-primary" type="submit">ذخیره ترتیب نمایش</button>
    </div>
    @else
    <p class="hint">هیچ رسانه‌ای برای نمایش وجود ندارد. می‌توانید رسانه‌ای اضافه کنید یا یک اسلاید پیش‌فرض را برگردانید.</p>
    @endif
</form>
