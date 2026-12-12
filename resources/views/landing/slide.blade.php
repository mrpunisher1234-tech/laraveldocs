@php
    $ratio = $landingRatios[$id];
    $isLandscape = $isPortrait && $slide['kind'] === 'image' && $ratio >= 1;
    $stagePoster = $landingStagePosters[$id] ?? null;
    $eagerStagePoster = $isCurrent && ! $isPortrait && $stagePoster !== null;
@endphp
<figure @class(['landing-slide', 'is-landscape' => $isLandscape]) @if (isset($landingPortraitImages[$id])) data-portrait-image @endif @if ($slide['portrait_video']) data-portrait-video @endif @if (!$isPortrait) data-gallery-position="{{ $isCurrent ? 'current' : 'offstage' }}" @endif data-caption="{{ $slide['caption'] }}" data-link="{{ $slide['link'] ?? '' }}" data-gallery-ratio="{{ $ratio }}" data-gallery-order="{{ $slideOrder[$id] }}" tabindex="-1" @if (!$isPortrait && !$isCurrent) inert @endif @if ($eagerStagePoster) style="--landing-poster-frame-ratio: {{ $ratio }}" @endif>
    <div class="landing-frame" data-media-frame @if ($ratio) style="--landing-media-ratio: {{ $ratio }}" @endif>
        @if ($slide['kind'] === 'video')
        <video src="{{ asset($slide['url']) }}" playsinline preload="none" aria-label="{{ $slide['alt'] }}"
               @if ($eagerStagePoster) data-stage-poster @endif
               @if ($slide['poster']) data-video-poster="{{ asset($slide['poster']) }}" @endif>
            <a href="{{ asset($slide['url']) }}">دریافت ویدیوی نمونه</a>
        </video>
        <button type="button" class="landing-video-play" data-gallery-play aria-label="پخش ویدیو" hidden>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5.6 6c0-1.05 1.14-1.7 2.05-1.16l10.1 6c.88.52.88 1.8 0 2.32l-10.1 6c-.91.54-2.05-.11-2.05-1.16V6z"/></svg>
        </button>
        @else
        <a href="{{ asset($slide['url']) }}" data-image-lightbox aria-haspopup="dialog" aria-label="بزرگ‌نمایی: {{ $slide['alt'] }}" draggable="false">
            <img data-image-src="{{ asset($slide['url']) }}" @if ($isCurrent) src="{{ asset($slide['url']) }}" @endif alt="{{ $slide['alt'] }}" loading="{{ $isCurrent ? 'eager' : 'lazy' }}" decoding="async" draggable="false">
        </a>
        @endif
    </div>
    @if ($stagePoster !== null)
    @php
        $posterStyles = [];
        foreach (['poster_width' => '--poster-w', 'poster_height' => '--poster-h'] as $field => $property) {
            if (isset($stagePoster[$field])) {
                $posterStyles[] = $property.': '.(int) $stagePoster[$field].'px';
            }
        }
        foreach (['padding', 'margin'] as $spacing) {
            $sides = $stagePoster['poster_'.$spacing] ?? [];
            if (array_filter($sides, fn ($value) => $value !== null) !== []) {
                $pixels = array_map(fn ($side) => (int) ($sides[$side] ?? 0).'px', \App\Support\LandingMedia::POSTER_SIDES);
                $posterStyles[] = '--poster-'.$spacing.': '.implode(' ', $pixels);
            }
        }
    @endphp
    @unless ($eagerStagePoster)
        <template data-gallery-poster>
    @endunless
        <div class="landing-stage-poster-wrap" data-no-shimmer @style($posterStyles)>
            <img class="landing-stage-poster" src="{{ asset($stagePoster['poster']) }}"
                @if ($stagePoster['poster_srcset']) srcset="{{ $stagePoster['poster_srcset'] }}" sizes="{{ \App\Support\LandingMedia::STAGE_POSTER_SIZES }}" @endif
                alt="" loading="{{ $eagerStagePoster ? 'eager' : 'lazy' }}" @if ($eagerStagePoster) fetchpriority="high" @endif decoding="async" draggable="false">
        </div>
    @unless ($eagerStagePoster)
        </template>
    @endunless
    @endif
    @if (filled($slide['caption']) || filled($slide['link'] ?? null))
    <figcaption class="landing-media-caption landing-slide-caption">
        <p dir="auto">{{ $slide['caption'] }}</p>
        @if (filled($slide['link'] ?? null))
        <a href="{{ $slide['link'] }}" target="_blank" rel="noopener noreferrer">باز کردن پیوند اسلاید</a>
        @endif
    </figcaption>
    @endif
</figure>
