<div class="changelog-page">
    <header class="changelog-page-head">
        <h1 class="changelog-page-title">تغییرات نسخه</h1>
        <p class="changelog-page-sub">هر نسخهٔ منتشرشده، با فهرست قابلیت‌های تازه و باگ‌های رفع‌شده.</p>
    </header>

    <div class="changelog-feed"
         id="changelogFeed"
         data-changelog-url="{{ route('changelog.index') }}"
         data-next-page="{{ (int) ($nextPage ?? 0) }}"
         data-has-more="{{ $hasMore ? '1' : '0' }}">
        @include('docs.partials.changelog-entries', ['entries' => $entries])
    </div>

    <div class="changelog-sentinel" id="changelogSentinel" aria-hidden="true"></div>

    <div class="changelog-status" id="changelogStatus" role="status" aria-live="polite">
        @if ($hasMore)
        <span class="changelog-loading">در حال بارگذاری نسخه‌های قدیمی‌تر...</span>
        @else
        <span class="changelog-end">همه نسخه‌ها نمایش داده شد</span>
        @endif
    </div>
</div>
