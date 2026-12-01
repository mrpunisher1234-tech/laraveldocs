@php
    /** @var array<int, array{id: int, version: string, title: string, released_at: string, download_url: ?string, html: string}> $entries */
@endphp
@foreach ($entries as $entry)
<article class="changelog-entry">
    <div class="changelog-meta-row">
        <div class="changelog-meta-start">
            <span class="changelog-version-pill">{{ $entry['version'] }}</span>
            <span class="changelog-date">منتشر شده در {{ $entry['released_at'] }}</span>
        </div>

        @if (! empty($entry['download_url']))
        <a href="{{ $entry['download_url'] }}" class="changelog-download-btn" target="_blank" rel="noopener">
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 15V3"/><path d="m7 10 5 5 5-5"/><path d="M20 17v2a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-2"/></svg>
            <span>دانلود</span>
        </a>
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
