@extends('layouts.docs')

@section('title', 'تغییرات نسخه')
@section('description', 'فهرست نسخه‌های منتشرشدهٔ '.config('docs.name').' همراه با قابلیت‌های جدید و رفع باگ‌ها')

@section('content')
<div class="changelog-page">
    <header class="changelog-page-head">
        <h1 class="changelog-page-title">تغییرات نسخه</h1>
        <p class="changelog-page-sub">هر نسخهٔ منتشرشده، با فهرست قابلیت‌های تازه و باگ‌های رفع‌شده.</p>
    </header>

    <div class="changelog-feed" id="changelogFeed" data-changelog-url="{{ route('changelog.index') }}">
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
@endsection

@push('scripts')
<script>
    (function initChangelogInfiniteScroll() {
        'use strict';

        var feed = document.getElementById('changelogFeed');
        var sentinel = document.getElementById('changelogSentinel');
        var status = document.getElementById('changelogStatus');

        if (!feed || !sentinel || !status || !window.fetch || !window.IntersectionObserver) return;

        var baseUrl = feed.getAttribute('data-changelog-url');
        var nextPage = {{ (int) $nextPage }};
        var hasMore = {{ $hasMore ? 'true' : 'false' }};
        var isLoading = false;
        var observer = null;

        // اسکرول این صفحه داخل .content-scroll انجام می‌شود (shell overflow:hidden دارد)، نه روی پنجره
        var scrollRoot = document.querySelector('.content-scroll');
        var root = scrollRoot || null;

        function setStatus(text, className) {
            status.innerHTML = '';
            var span = document.createElement('span');
            span.className = className;
            span.textContent = text;
            status.appendChild(span);
        }

        function loadMore() {
            if (isLoading || !hasMore || !nextPage) return;

            isLoading = true;
            setStatus('در حال بارگذاری نسخه‌های قدیمی‌تر...', 'changelog-loading');

            var url = baseUrl + (baseUrl.indexOf('?') === -1 ? '?' : '&') + 'page=' + nextPage;

            fetch(url, {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            }).then(function (response) {
                if (!response.ok) throw new Error('HTTP ' + response.status);
                return response.json();
            }).then(function (data) {
                if (data && typeof data.html === 'string' && data.html.trim() !== '') {
                    feed.insertAdjacentHTML('beforeend', data.html);
                }

                hasMore = !!data.has_more;
                nextPage = data.next_page;

                if (!hasMore) {
                    setStatus('همه نسخه‌ها نمایش داده شد', 'changelog-end');

                    if (observer) {
                        observer.disconnect();
                        observer = null;
                    }
                } else {
                    setStatus('در حال بارگذاری نسخه‌های قدیمی‌تر...', 'changelog-loading');
                }
            }).catch(function () {
                setStatus('بارگذاری نسخه‌های قدیمی‌تر ناموفق بود. دوباره تلاش کنید.', 'changelog-error');
            }).finally(function () {
                isLoading = false;
            });
        }

        observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) loadMore();
            });
        }, { root: root, rootMargin: '400px 0px' });

        observer.observe(sentinel);
    })();
</script>
@endpush
