<form id="landing-media-order" class="form-panel" action="{{ route('admin.settings.landing-media.order') }}" method="post" aria-labelledby="landing-order-heading" data-media-order-form>
    @csrf
    @method('PUT')
    <h2 class="admin-section-title" id="landing-order-heading">ترتیب نمایش گالری</h2>
    @if ($landingSlides !== [])
    <p class="hint">اولین رسانه هنگام ورود به سایت نمایش داده می‌شود. ترتیب تصاویر و ویدیوها را در همین فهرست تغییر دهید و ذخیره کنید.</p>
    <ol class="admin-media-order" role="list" data-media-order-list>
        @foreach ($landingSlides as $id => $slide)
        @php($preview = $slide['kind'] === 'image' ? $slide['url'] : ($slide['poster'] ?? null))
        @php($filename = rawurldecode(basename(parse_url($slide['url'], PHP_URL_PATH) ?: $slide['url'])))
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
                <strong dir="auto" data-media-order-label>{{ $slide['caption'] ?? $slide['label'] ?? $slide['alt'] }}</strong>
                <span class="hint">{{ $slide['kind'] === 'video' ? 'ویدیو' : 'تصویر' }}</span>
                <span class="admin-media-order-first">نمایش هنگام ورود</span>
                <div class="admin-gallery-actions">
                    <a class="admin-media-order-source" href="{{ asset($slide['url']) }}" target="_blank" rel="noopener noreferrer" dir="auto">{{ $filename ?: 'مشاهده فایل' }}</a>
                    <button class="btn btn-sm btn-danger" type="submit" form="landing-media-delete-{{ $id }}"
                            aria-label="حذف {{ $slide['caption'] ?? $slide['label'] ?? $slide['alt'] }}">حذف</button>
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
