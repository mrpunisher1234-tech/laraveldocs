@php
    /** @var array<int, array{id: int, version: string, version_fa: string, title: string, released_at: string, is_latest: bool, html: string}> $entries */
@endphp
@foreach ($entries as $entry)
<article class="changelog-entry" data-changelog-version="{{ $entry['version'] }}">
    <div class="changelog-meta-row">
        <div class="changelog-meta-start">
            <span class="changelog-version-pill">{{ $entry['version_fa'] }}</span>
            <span class="changelog-date">منتشر شده در {{ $entry['released_at'] }}</span>
        </div>

        @if (! empty($entry['is_latest']))
        <div class="changelog-download-group" data-changelog-download hidden>
            <button type="button" class="download-trigger changelog-download-trigger" aria-haspopup="true" aria-expanded="false" aria-label="گزینه‌های دانلود">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="download-icon" aria-hidden="true"><path d="M12 15V3"/><path d="m7 10 5 5 5-5"/><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/></svg>
                <span>دانلود</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="download-caret" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </button>
            <div class="download-menu changelog-download-menu" hidden></div>
        </div>
        @endif
    </div>

    <div class="changelog-content">
        <h2 class="changelog-title">{{ $entry['title'] }}</h2>
        <div class="changelog-body">
            {!! $entry['html'] !!}
        </div>
    </div>
</article>
@endforeach
