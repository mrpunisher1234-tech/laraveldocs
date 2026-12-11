@php($posterAction = route('admin.settings.landing-media.portrait-poster', ['slide' => $id]))
<fieldset class="admin-gallery-row">
    <legend>تصویر بندانگشتی ویدیوی عمودی (اختیاری)</legend>
    <p class="hint">فقط هنگام نمایش ویدیو در یکی از سه جایگاه اول گالری عمودی استفاده می‌شود. برای جایگزینی، تصویر تازه‌ای بارگذاری کنید.</p>
    @if ($portraitPoster !== null)
        <img src="{{ asset($portraitPoster) }}" alt="پیش‌نمایش تصویر بندانگشتی" width="54" height="96" loading="lazy" style="object-fit: contain;">
    @endif
    <form action="{{ $posterAction }}" method="post" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="field">
            <label for="landing-portrait-poster-{{ $id }}">فایل تصویر بندانگشتی عمودی</label>
            <input type="file" id="landing-portrait-poster-{{ $id }}" name="portrait_poster_file[{{ $id }}]"
                   accept="{{ \App\Support\LandingMedia::MIME_TYPES['image'] }}" required>
        </div>
        <button type="submit" class="btn btn-sm btn-primary">ذخیره تصویر بندانگشتی</button>
    </form>
    @if ($portraitPoster !== null)
        <form action="{{ $posterAction }}" method="post">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-sm btn-danger">حذف تصویر بندانگشتی</button>
        </form>
    @endif
</fieldset>
