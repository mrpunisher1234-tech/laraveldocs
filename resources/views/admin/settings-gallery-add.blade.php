<form id="landing-gallery-{{ $kind }}" action="{{ route('admin.settings.landing-media.update') }}" method="post" enctype="multipart/form-data" aria-label="افزودن {{ $mediaLabel }}" data-gallery-editor>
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
        <button type="button" class="btn" data-gallery-add>افزودن {{ $mediaLabel }} با نشانی</button>
        <label class="btn admin-gallery-picker">
            انتخاب فایل {{ $mediaLabel }}
            <input type="file" multiple accept="{{ \App\Support\LandingMedia::MIME_TYPES[$kind] }}" data-gallery-pick>
        </label>
        <button type="submit" class="btn btn-primary" data-gallery-save hidden>ذخیره {{ $kind === 'video' ? 'ویدیوهای' : 'تصاویر' }} جدید</button>
    </div>
    <input type="hidden" name="landing_gallery_complete" value="1">
</form>
