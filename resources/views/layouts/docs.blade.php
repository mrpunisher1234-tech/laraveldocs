<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>@yield('title', 'مستندات') | {{ config('docs.name') }}</title>
<meta name="description" content="@yield('description', 'آموزش کامل افزونه تبدیل فروشگاه ووکامرس به اپلیکیشن موبایل')">
<link rel="canonical" href="{{ url()->current() }}">
<meta property="og:locale" content="fa_IR">
<meta property="og:type" content="article">
<meta property="og:title" content="@yield('title', 'مستندات') | {{ config('docs.name') }}">
<meta property="og:description" content="@yield('description', 'آموزش کامل افزونه تبدیل فروشگاه ووکامرس به اپلیکیشن موبایل')">
<meta property="og:url" content="{{ url()->current() }}">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">
<link rel="apple-touch-icon" href="{{ asset('app-icon.png') }}">
<meta property="og:image" content="{{ asset('app-icon.png') }}">
<link rel="preload" href="{{ asset('fonts/vazirmatn/Vazirmatn-Regular.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{{ asset('css/docs.css') }}?v={{ filemtime(public_path('css/docs.css')) }}">
@stack('styles')
</head>
<body>
<a class="skip-link" href="#main-content">رفتن به محتوای اصلی</a>

<header class="site-header">
    <div class="header-inner">
        <div class="header-start">
            <button type="button" class="icon-btn menu-btn" id="menuToggle" aria-label="باز کردن فهرست مستندات" aria-controls="sidebar" aria-expanded="false">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5h16"/><path d="M4 12h16"/><path d="M4 19h16"/></svg>
            </button>
            <a href="{{ route('docs.index') }}" class="brand" aria-label="{{ config('docs.name') }}">
                <span class="brand-mark">
                    <img src="{{ asset('favicon.svg') }}" class="brand-logo-image" alt="" aria-hidden="true">
                </span>
                <span class="brand-name">{{ config('docs.name') }}</span>
            </a>
            <nav class="header-nav" aria-label="ناوبری اصلی">
                <a href="{{ route('docs.index') }}" @class(['nav-link', 'active' => request()->routeIs('docs.*')]) @if (request()->routeIs('docs.*')) aria-current="page" @endif>
                    مستندات
                    @if (request()->routeIs('docs.*'))
                    <span class="nav-link-indicator" aria-hidden="true"></span>
                    @endif
                </a>
            </nav>
        </div>

        <div class="header-search">
            <div class="header-search-wrap">
                <button type="button" class="header-search-button" id="headerSearchButton" aria-label="باز کردن جستجوی مستندات" aria-haspopup="dialog">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="header-search-icon" aria-hidden="true"><path d="m21 21-4.34-4.34"/><circle cx="11" cy="11" r="8"/></svg>
                    <span class="header-search-text">جستجو در مستندات...</span>
                    <kbd class="header-search-kbd" dir="ltr">Ctrl K</kbd>
                </button>
            </div>
        </div>

        <div class="header-end">
            <button type="button" class="icon-btn mobile-search-btn" id="mobileSearchButton" aria-label="باز کردن جستجوی مستندات" aria-haspopup="dialog">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21 21-4.34-4.34"/><circle cx="11" cy="11" r="8"/></svg>
            </button>
            @if ($downloadWindowsUrl || $downloadPortableUrl)
            <div class="header-downloads">
                @if ($downloadWindowsUrl)
                <a href="{{ $downloadWindowsUrl }}" class="download-btn" title="دانلود برنامه دسکتاپ (ویندوز)" aria-label="دانلود برنامه دسکتاپ (ویندوز)">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32" class="download-icon" aria-hidden="true" focusable="false"><path fill="#DD5B34" d="M5 5h10v10H5z"></path><path fill="#F1B941" d="M17 17h10v10H17z"></path><path fill="#49A1E8" d="M5 17h10v10H5z"></path><path fill="#8BB738" d="M17 5h10v10H17z"></path></svg>
                    <span class="download-btn-label">دانلود برنامه دسکتاپ (ویندوز)</span>
                </a>
                @endif
                @if ($downloadPortableUrl)
                <a href="{{ $downloadPortableUrl }}" class="download-btn" title="دانلود نسخه پرتابل" aria-label="دانلود نسخه پرتابل">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32" class="download-icon" aria-hidden="true" focusable="false"><path fill="#DD5B34" d="M5 5h10v10H5z"></path><path fill="#F1B941" d="M17 17h10v10H17z"></path><path fill="#49A1E8" d="M5 17h10v10H5z"></path><path fill="#8BB738" d="M17 5h10v10H17z"></path></svg>
                    <span class="download-btn-label">نسخه پرتابل</span>
                </a>
                @endif
            </div>
            <div class="header-downloads-compact">
                <button type="button" class="download-trigger" id="downloadTrigger" aria-haspopup="true" aria-expanded="false" aria-controls="downloadMenu" aria-label="گزینه‌های دانلود">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="download-icon" aria-hidden="true"><path d="M12 15V3"/><path d="M7 10l5 5 5-5"/><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/></svg>
                    <span>دانلود</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="download-caret" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div class="download-menu" id="downloadMenu" hidden>
                    @if ($downloadWindowsUrl)
                    <a href="{{ $downloadWindowsUrl }}" class="download-menu-item">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32" class="download-icon" aria-hidden="true" focusable="false"><path fill="#DD5B34" d="M5 5h10v10H5z"></path><path fill="#F1B941" d="M17 17h10v10H17z"></path><path fill="#49A1E8" d="M5 17h10v10H5z"></path><path fill="#8BB738" d="M17 5h10v10H17z"></path></svg>
                        <span>دانلود برنامه دسکتاپ (ویندوز)</span>
                    </a>
                    @endif
                    @if ($downloadPortableUrl)
                    <a href="{{ $downloadPortableUrl }}" class="download-menu-item">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32" class="download-icon" aria-hidden="true" focusable="false"><path fill="#DD5B34" d="M5 5h10v10H5z"></path><path fill="#F1B941" d="M17 17h10v10H17z"></path><path fill="#49A1E8" d="M5 17h10v10H5z"></path><path fill="#8BB738" d="M17 5h10v10H17z"></path></svg>
                        <span>نسخه پرتابل</span>
                    </a>
                    @endif
                </div>
            </div>
            @endif
            <span class="version-label">نسخه {{ \App\Support\Persian::digits(config('docs.version')) }}</span>
        </div>
    </div>
</header>

<div class="shell">
    <div class="drawer-overlay" id="drawerOverlay" aria-hidden="true"></div>

    <aside class="sidebar" id="sidebar" aria-label="فهرست مستندات">
        <div class="sidebar-head">
            <button type="button" class="icon-btn drawer-close" id="drawerClose" aria-label="بستن فهرست مستندات">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
            </button>
        </div>
        <nav class="sidebar-nav" id="sidebarNav" aria-label="صفحه‌های مستندات">
            @foreach ($nav as $section)
            <div class="nav-group">
                <h2>{{ $section['title'] }}</h2>
                <ul>
                    @foreach ($section['pages'] as $navPage)
                    <li>
                        <a href="{{ route('docs.page', ['group' => $section['slug'], 'page' => $navPage->slug]) }}"
                           @class(['nav-link-sidebar', 'active' => isset($page) && $page->id === $navPage->id])
                           @if (isset($page) && $page->id === $navPage->id) aria-current="page" @endif>{{ $navPage->title }}</a>
                    </li>
                    @endforeach
                </ul>
            </div>
            @endforeach
        </nav>

        {{-- همان دکمه، برای موبایل: انتهای منوی همبرگری --}}
        <div class="sidebar-report">
            <button type="button" class="download-btn report-open" id="reportOpenSidebar" aria-haspopup="dialog" aria-controls="reportModal" aria-expanded="false">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="download-icon" aria-hidden="true"><path d="m8 2 1.88 1.88"/><path d="M14.12 3.88 16 2"/><path d="M9 7.13v-1a3.003 3.003 0 1 1 6 0v1"/><path d="M12 20c-3.3 0-6-2.7-6-6v-3a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v3c0 3.3-2.7 6-6 6"/><path d="M12 20v-9"/><path d="M6.53 9C4.6 8.8 3 7.1 3 5"/><path d="M6 13H2"/><path d="M3 21c0-2.1 1.7-3.9 3.8-4"/><path d="M17.47 9c1.93-.2 3.53-1.9 3.53-4"/><path d="M18 13h4"/><path d="M21 21c0-2.1-1.7-3.9-3.8-4"/></svg>
                <span class="download-btn-label">گزارش مشکل</span>
            </button>
        </div>
    </aside>

    <div class="content-scroll">
        <main class="content-main" id="main-content" tabindex="-1">
            @yield('content')
            @yield('toc')
        </main>
    </div>

    {{-- گزارش مشکل: پایینِ چپ ناحیهٔ محتوا، بالای خط فوتر --}}
    <div class="report-cta">
        <button type="button" class="download-btn report-open" id="reportOpen" aria-haspopup="dialog" aria-controls="reportModal" aria-expanded="false">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="download-icon" aria-hidden="true"><path d="m8 2 1.88 1.88"/><path d="M14.12 3.88 16 2"/><path d="M9 7.13v-1a3.003 3.003 0 1 1 6 0v1"/><path d="M12 20c-3.3 0-6-2.7-6-6v-3a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v3c0 3.3-2.7 6-6 6"/><path d="M12 20v-9"/><path d="M6.53 9C4.6 8.8 3 7.1 3 5"/><path d="M6 13H2"/><path d="M3 21c0-2.1 1.7-3.9 3.8-4"/><path d="M17.47 9c1.93-.2 3.53-1.9 3.53-4"/><path d="M18 13h4"/><path d="M21 21c0-2.1-1.7-3.9-3.8-4"/></svg>
            <span class="download-btn-label">گزارش مشکل</span>
        </button>
    </div>

    <div class="report-modal" id="reportModal" role="dialog" aria-modal="true" aria-labelledby="reportTitle" hidden>
        <div class="report-panel">
            <button type="button" class="report-close" id="reportClose" aria-label="بستن">&times;</button>

            <form class="report-form" id="reportForm" data-endpoint="{{ route('docs.report.store') }}">
                @csrf
                <h2 class="report-title" id="reportTitle">گزارش مشکل</h2>

                <input type="email" name="email" class="report-input" placeholder="ایمیل شما" dir="auto" required maxlength="190" autocomplete="email">

                <textarea name="message" class="report-textarea" placeholder="مشکل را کوتاه توضیح دهید…" required minlength="5" maxlength="2000"></textarea>

                <input type="hidden" name="page_title" value="{{ isset($page) ? $page->title : config('docs.name') }}">
                <input type="hidden" name="page_url" value="{{ url()->current() }}">

                <button type="submit" class="report-submit">ارسال گزارش</button>

                <p class="report-error" id="reportError" role="alert" hidden></p>
            </form>

            <div class="report-success" id="reportSuccess" hidden>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m8.5 12.5 2.5 2.5 4.5-5"/></svg>
                <p>گزارش شما ثبت شد.<br>برنامه‌نویس به زودی مشکل را بررسی می‌کند</p>
            </div>
        </div>
    </div>
</div>

<footer class="site-footer">
    <span>{{ config('docs.name') }} | {{ config('docs.tagline') }}</span>
</footer>

<div class="search-modal" id="searchModal" role="dialog" aria-modal="true" aria-label="جستجو در مستندات" hidden>
    <div class="search-modal-panel" id="searchBox" data-search-page="{{ route('docs.search') }}" data-search-api="{{ route('docs.api-search') }}">
        <div class="search-modal-head">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="search-modal-icon" aria-hidden="true"><path d="m21 21-4.34-4.34"/><circle cx="11" cy="11" r="8"/></svg>
            <input type="text" id="searchInput" class="search-modal-input" placeholder="جستجو در مستندات..." aria-label="جستجو در مستندات" aria-controls="searchResults" aria-expanded="false" autocomplete="off" spellcheck="false" maxlength="100">
            <button type="button" class="search-modal-esc" id="searchModalClose" aria-label="بستن جستجو" dir="ltr">ESC</button>
        </div>
        <div class="search-results" id="searchResults" aria-live="polite" hidden></div>
        <div class="search-modal-foot">
            <span><kbd dir="ltr">↑↓</kbd> جابه‌جایی</span>
            <span><kbd dir="ltr">↵</kbd> باز کردن</span>
            <span><kbd dir="ltr">ESC</kbd> بستن</span>
        </div>
    </div>
</div>

<script src="{{ asset('js/docs.js') }}?v={{ filemtime(public_path('js/docs.js')) }}" defer></script>
@stack('scripts')
</body>
</html>
