@use('Illuminate\Support\Facades\Vite')

@php
    $isLanding = request()->routeIs('home');
    $docsStylesEntry = 'resources/css/docs-site.css';
    $docsScriptsEntry = 'resources/js/docs-site.js';
    $highlightEntry = 'resources/js/highlight.js';
    $viteHot = Vite::isRunningHot();
    $manifestPath = public_path('build/manifest.json');
    $viteManifest = ! $viteHot && is_file($manifestPath) && is_readable($manifestPath)
        ? json_decode(file_get_contents($manifestPath), true)
        : [];
    $hasBuiltAsset = static function (string $entry) use ($viteManifest): bool {
        $file = $viteManifest[$entry]['file'] ?? null;
        $path = is_string($file) ? public_path('build/'.$file) : null;

        return $path !== null && is_file($path) && is_readable($path);
    };
    $hasBuiltDocsStyles = $hasBuiltAsset($docsStylesEntry);
    $hasBuiltDocsScripts = $hasBuiltAsset($docsScriptsEntry);
    $highlightSrc = $viteHot || is_string($viteManifest[$highlightEntry]['file'] ?? null) ? Vite::asset($highlightEntry) : null;
    $fontWeights = $viteHot ? [] : ($isLanding ? ['Regular'] : ['Regular', 'Medium', 'SemiBold', 'Bold']);
@endphp
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
@if ($isLanding && isset($landingPreloadPoster))
<link rel="preload" as="image" fetchpriority="high" @if ($landingPreloadPoster['poster_srcset']) imagesrcset="{{ $landingPreloadPoster['poster_srcset'] }}" imagesizes="{{ \App\Support\LandingMedia::STAGE_POSTER_SIZES }}" @else href="{{ asset($landingPreloadPoster['poster']) }}" @endif>
@endif
@foreach ($fontWeights as $weight)
@php($font = 'fonts/vazirmatn/Vazirmatn-'.$weight.'.woff2')
<link rel="preload" href="{{ $hasBuiltDocsStyles && is_string($viteManifest['public/'.$font]['file'] ?? null) ? Vite::asset('public/'.$font) : asset($font) }}" as="font" type="font/woff2" crossorigin>
@endforeach
@if ($isLanding && $hasBuiltDocsStyles && ! empty($inlineLandingStyles))
<style data-docs-site @if ($nonce = Vite::cspNonce()) nonce="{{ $nonce }}" @endif>{!! Vite::content($docsStylesEntry) !!}</style>
@elseif ($viteHot || $hasBuiltDocsStyles)
@vite($docsStylesEntry)
@else
@foreach (['docs', 'landing', 'shimmerforsite'] as $stylesheet)
@php($path = 'css/'.$stylesheet.'.css')
<link rel="stylesheet" href="{{ asset($path) }}?v={{ filemtime(public_path($path)) }}">
@endforeach
@endif
<title>{{ $seo['title'] }}</title>
<meta name="description" content="{{ $seo['description'] }}">
<link rel="canonical" href="{{ $seo['canonical'] }}">
<meta name="robots" content="{{ $seo['robots'] }}">
<meta property="og:locale" content="fa_IR">
<meta property="og:site_name" content="{{ config('docs.name') }}">
<meta property="og:type" content="{{ $seo['og_type'] }}">
<meta property="og:title" content="{{ $seo['title'] }}">
<meta property="og:description" content="{{ $seo['description'] }}">
<meta property="og:url" content="{{ $seo['canonical'] }}">
<meta property="og:image" content="{{ $seo['og_image'] }}">
<meta name="twitter:card" content="{{ $seo['twitter_card'] }}">
<meta name="twitter:title" content="{{ $seo['title'] }}">
<meta name="twitter:description" content="{{ $seo['description'] }}">
<meta name="twitter:image" content="{{ $seo['og_image'] }}">
@foreach ($seo['jsonld'] as $jsonLd)
<script type="application/ld+json" data-docs-page-jsonld="1">{!! $jsonLd !!}</script>
@endforeach
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">
<link rel="apple-touch-icon" href="{{ asset('app-icon.png') }}">
@unless ($hasBuiltDocsScripts)
<script src="{{ asset('js/shimmerforsite.js') }}?v={{ filemtime(public_path('js/shimmerforsite.js')) }}" defer></script>
@endunless
@stack('styles')
@if (! empty($gaActive))
<script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    @if (! empty($cookieBannerEnabled))
    (function () {
        var consent = 'denied';
        try {
            if (localStorage.getItem('wptf_cookie_consent') === 'granted') {
                consent = 'granted';
            }
        } catch (e) {}
        gtag('consent', 'default', {
            analytics_storage: consent,
            ad_storage: 'denied',
            ad_user_data: 'denied',
            ad_personalization: 'denied',
            wait_for_update: 500
        });
    })();
    @endif
    gtag('js', new Date());
    gtag('config', @json($gaMeasurementId));
</script>
<script async src="https://www.googletagmanager.com/gtag/js?id={{ urlencode($gaMeasurementId) }}"></script>
@endif
</head>
<body id="top" @class([
    'landing-route' => $isLanding,
    'changelog-route' => request()->routeIs('changelog.*'),
    'blog-route' => request()->routeIs('blog.*'),
]) @if ($highlightSrc) data-highlight-src="{{ $highlightSrc }}" @endif>
<header class="site-header">
    <div class="header-inner">
        <div class="header-start">
            <button type="button" class="icon-btn menu-btn" id="menuToggle" aria-label="باز کردن فهرست مستندات" aria-controls="sidebar" aria-expanded="false">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5h16"/><path d="M4 12h16"/><path d="M4 19h16"/></svg>
            </button>
            <a href="{{ route('home') }}" class="brand" data-header-tab="home" @if ($isLanding) aria-current="page" @endif>
                <span class="brand-mark">
<img src="{{ asset('logo.svg') }}?v={{ filemtime(public_path('logo.svg')) }}" class="brand-logo-image" alt="" aria-hidden="true">
                    @include('partials.blood-logo')
                </span>
                <span class="brand-name">{{ config('docs.name') }}</span>
                <span class="nav-link-indicator" aria-hidden="true"></span>
            </a>
            <nav class="header-nav" aria-label="ناوبری اصلی">
                <a href="{{ route('docs.index') }}" data-header-tab="nav" @class(['nav-link', 'active' => request()->routeIs('docs.*')]) @if (request()->routeIs('docs.*')) aria-current="page" @endif>
                    مستندات
                    <span class="nav-link-indicator" aria-hidden="true"></span>
                </a>
                <a href="{{ route('changelog.index') }}" data-header-tab="changelog" @class(['nav-link', 'active' => request()->routeIs('changelog.*')]) @if (request()->routeIs('changelog.*')) aria-current="page" @endif>
                    تغییرات نسخه
                    <span class="nav-link-indicator" aria-hidden="true"></span>
                </a>
            </nav>
        </div>

        <div class="header-search">
            <div class="header-search-wrap">
                <button type="button" class="header-search-button" id="headerSearchButton" aria-haspopup="dialog">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="header-search-icon" aria-hidden="true"><path d="m21 21-4.34-4.34"/><circle cx="11" cy="11" r="8"/></svg>
                    <span class="header-search-text">جستجو در مستندات و وبلاگ...</span>
                    <kbd class="header-search-kbd" dir="ltr">Ctrl K</kbd>
                </button>
            </div>
        </div>

        <div class="header-end">
            <button type="button" class="icon-btn mobile-search-btn" id="mobileSearchButton" aria-label="باز کردن جستجوی مستندات و وبلاگ" aria-haspopup="dialog">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21 21-4.34-4.34"/><circle cx="11" cy="11" r="8"/></svg>
            </button>
            @if ($downloadWindowsUrl || $downloadPortableUrl || $downloadMacosUrl || $downloadMacosIntelUrl || $downloadLinuxUrl)
            <div class="header-downloads">
                @if ($downloadWindowsUrl || $downloadPortableUrl)
                <div class="download-group">
                    <button type="button" class="download-btn download-group-trigger" data-platform="windows" aria-haspopup="true" aria-expanded="false" aria-controls="windowsGroupMenu" aria-label="دانلود برای ویندوز">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32" class="download-icon" aria-hidden="true" focusable="false"><path fill="#DD5B34" d="M5 5h10v10H5z"></path><path fill="#F1B941" d="M17 17h10v10H17z"></path><path fill="#49A1E8" d="M5 17h10v10H5z"></path><path fill="#8BB738" d="M17 5h10v10H17z"></path></svg>
                        <span class="download-btn-label">دانلود ویندوز</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="download-caret" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div class="download-menu" id="windowsGroupMenu" hidden>
                        @if ($downloadWindowsUrl)
                        <a href="{{ $downloadWindowsUrl }}" class="download-menu-item">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32" class="download-icon" aria-hidden="true" focusable="false"><path fill="#DD5B34" d="M5 5h10v10H5z"></path><path fill="#F1B941" d="M17 17h10v10H17z"></path><path fill="#49A1E8" d="M5 17h10v10H5z"></path><path fill="#8BB738" d="M17 5h10v10H17z"></path></svg>
                            <span>دانلود نصبی (Setup)</span>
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
                @if ($downloadMacosUrl || $downloadMacosIntelUrl)
                <div class="download-group">
                    <button type="button" class="download-btn download-group-trigger" data-platform="macos" aria-haspopup="true" aria-expanded="false" aria-controls="macosGroupMenu" aria-label="دانلود برای مک">
                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="currentColor" class="download-icon" aria-hidden="true" focusable="false"><path d="M12.152 6.896c-.948 0-2.415-1.078-3.96-1.04-2.04.027-3.91 1.183-4.961 3.014-2.117 3.675-.546 9.103 1.519 12.09 1.013 1.454 2.208 3.09 3.792 3.039 1.52-.065 2.09-.987 3.935-.987 1.831 0 2.35.987 3.96.948 1.637-.026 2.676-1.48 3.676-2.948 1.156-1.688 1.636-3.325 1.662-3.415-.039-.013-3.182-1.221-3.22-4.857-.026-3.04 2.48-4.494 2.597-4.559-1.429-2.09-3.623-2.324-4.39-2.376-2-.156-3.675 1.09-4.61 1.09zM15.53 3.83c.843-1.012 1.4-2.427 1.245-3.83-1.207.052-2.662.805-3.532 1.818-.78.896-1.454 2.338-1.273 3.714 1.338.104 2.715-.688 3.559-1.701"/></svg>
                        <span class="download-btn-label">دانلود مک</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="download-caret" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div class="download-menu" id="macosGroupMenu" hidden>
                        @if ($downloadMacosUrl)
                        <a href="{{ $downloadMacosUrl }}" class="download-menu-item">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="currentColor" class="download-icon" aria-hidden="true" focusable="false"><path d="M12.152 6.896c-.948 0-2.415-1.078-3.96-1.04-2.04.027-3.91 1.183-4.961 3.014-2.117 3.675-.546 9.103 1.519 12.09 1.013 1.454 2.208 3.09 3.792 3.039 1.52-.065 2.09-.987 3.935-.987 1.831 0 2.35.987 3.96.948 1.637-.026 2.676-1.48 3.676-2.948 1.156-1.688 1.636-3.325 1.662-3.415-.039-.013-3.182-1.221-3.22-4.857-.026-3.04 2.48-4.494 2.597-4.559-1.429-2.09-3.623-2.324-4.39-2.376-2-.156-3.675 1.09-4.61 1.09zM15.53 3.83c.843-1.012 1.4-2.427 1.245-3.83-1.207.052-2.662.805-3.532 1.818-.78.896-1.454 2.338-1.273 3.714 1.338.104 2.715-.688 3.559-1.701"/></svg>
                            <span>مک Apple Silicon (M1 و بعد)</span>
                        </a>
                        @endif
                        @if ($downloadMacosIntelUrl)
                        <a href="{{ $downloadMacosIntelUrl }}" class="download-menu-item">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="currentColor" class="download-icon" aria-hidden="true" focusable="false"><path d="M12.152 6.896c-.948 0-2.415-1.078-3.96-1.04-2.04.027-3.91 1.183-4.961 3.014-2.117 3.675-.546 9.103 1.519 12.09 1.013 1.454 2.208 3.09 3.792 3.039 1.52-.065 2.09-.987 3.935-.987 1.831 0 2.35.987 3.96.948 1.637-.026 2.676-1.48 3.676-2.948 1.156-1.688 1.636-3.325 1.662-3.415-.039-.013-3.182-1.221-3.22-4.857-.026-3.04 2.48-4.494 2.597-4.559-1.429-2.09-3.623-2.324-4.39-2.376-2-.156-3.675 1.09-4.61 1.09zM15.53 3.83c.843-1.012 1.4-2.427 1.245-3.83-1.207.052-2.662.805-3.532 1.818-.78.896-1.454 2.338-1.273 3.714 1.338.104 2.715-.688 3.559-1.701"/></svg>
                            <span>مک Intel</span>
                        </a>
                        @endif
                    </div>
                </div>
                @endif
                @if ($downloadLinuxUrl)
                <a href="{{ $downloadLinuxUrl }}" class="download-btn" data-platform="linux" title="دانلود لینوکس" aria-label="دانلود لینوکس">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="currentColor" class="download-icon" aria-hidden="true" focusable="false"><path d="M12.504 0c-.155 0-.315.008-.48.021-4.226.333-3.105 4.807-3.17 6.298-.076 1.092-.3 1.953-1.05 3.02-.885 1.051-2.127 2.75-2.716 4.521-.278.832-.41 1.684-.287 2.489a.424.424 0 00-.11.135c-.26.268-.45.6-.663.839-.199.199-.485.267-.797.4-.313.136-.658.269-.864.68-.09.189-.136.394-.132.602 0 .199.027.4.055.536.058.399.116.728.04.97-.249.68-.28 1.145-.106 1.484.174.334.535.47.94.601.81.2 1.91.135 2.774.6.926.466 1.866.67 2.616.47.526-.116.97-.464 1.208-.946.587-.003 1.23-.269 2.26-.334.699-.058 1.574.267 2.577.2.025.134.063.198.114.333l.003.003c.391.778 1.113 1.132 1.884 1.071.771-.06 1.592-.536 2.257-1.306.631-.765 1.683-1.084 2.378-1.503.348-.199.629-.469.649-.853.023-.4-.2-.811-.714-1.376v-.097l-.003-.003c-.17-.2-.25-.535-.338-.926-.085-.401-.182-.786-.492-1.046h-.003c-.059-.054-.123-.067-.188-.135a.357.357 0 00-.19-.064c.431-1.278.264-2.55-.173-3.694-.533-1.41-1.465-2.638-2.175-3.483-.796-1.005-1.576-1.957-1.56-3.368.026-2.152.236-6.133-3.544-6.139zm.529 3.405h.013c.213 0 .396.062.584.198.19.135.33.332.438.533.105.259.158.459.166.724 0-.02.006-.04.006-.06v.105a.086.086 0 01-.004-.021l-.004-.024a1.807 1.807 0 01-.15.706.953.953 0 01-.213.335.71.71 0 00-.088-.042c-.104-.045-.198-.064-.284-.133a1.312 1.312 0 00-.22-.066c.05-.06.146-.133.183-.198.053-.128.082-.264.088-.402v-.02a1.21 1.21 0 00-.061-.4c-.045-.134-.101-.2-.183-.333-.084-.066-.167-.132-.267-.132h-.016c-.093 0-.176.03-.262.132a.8.8 0 00-.205.334 1.18 1.18 0 00-.09.4v.019c.002.089.008.179.02.267-.193-.067-.438-.135-.607-.202a1.635 1.635 0 01-.018-.2v-.02a1.772 1.772 0 01.15-.768c.082-.22.232-.406.43-.533a.985.985 0 01.594-.2zm-2.962.059h.036c.142 0 .27.048.399.135.146.129.264.288.344.465.09.199.14.4.153.667v.004c.007.134.006.2-.002.266v.08c-.03.007-.056.018-.083.024-.152.055-.274.135-.393.2.012-.09.013-.18.003-.267v-.015c-.012-.133-.04-.2-.082-.333a.613.613 0 00-.166-.267.248.248 0 00-.183-.064h-.021c-.071.006-.13.04-.186.132a.552.552 0 00-.12.27.944.944 0 00-.023.33v.015c.012.135.037.2.08.334.046.134.098.2.166.268.01.009.02.018.034.024-.07.057-.117.07-.176.136a.304.304 0 01-.131.068 2.62 2.62 0 01-.275-.402 1.772 1.772 0 01-.155-.667 1.759 1.759 0 01.08-.668 1.43 1.43 0 01.283-.535c.128-.133.26-.2.418-.2zm1.37 1.706c.332 0 .733.065 1.216.399.293.2.523.269 1.052.468h.003c.255.136.405.266.478.399v-.131a.571.571 0 01.016.47c-.123.31-.516.643-1.063.842v.002c-.268.135-.501.333-.775.465-.276.135-.588.292-1.012.267a1.139 1.139 0 01-.448-.067 3.566 3.566 0 01-.322-.198c-.195-.135-.363-.332-.612-.465v-.005h-.005c-.4-.246-.616-.512-.686-.71-.07-.268-.005-.47.193-.6.224-.135.38-.271.483-.336.104-.074.143-.102.176-.131h.002v-.003c.169-.202.436-.47.839-.601.139-.036.294-.065.466-.065zm2.8 2.142c.358 1.417 1.196 3.475 1.735 4.473.286.534.855 1.659 1.102 3.024.156-.005.33.018.513.064.646-1.671-.546-3.467-1.089-3.966-.22-.2-.232-.335-.123-.335.59.534 1.365 1.572 1.646 2.757.13.535.16 1.104.021 1.67.067.028.135.06.205.067 1.032.534 1.413.938 1.23 1.537v-.043c-.06-.003-.12 0-.18 0h-.016c.151-.467-.182-.825-1.065-1.224-.915-.4-1.646-.336-1.77.465-.008.043-.013.066-.018.135-.068.023-.139.053-.209.064-.43.268-.662.669-.793 1.187-.13.533-.17 1.156-.205 1.869v.003c-.02.334-.17.838-.319 1.35-1.5 1.072-3.58 1.538-5.348.334a2.645 2.645 0 00-.402-.533 1.45 1.45 0 00-.275-.333c.182 0 .338-.03.465-.067a.615.615 0 00.314-.334c.108-.267 0-.697-.345-1.163-.345-.467-.931-.995-1.788-1.521-.63-.4-.986-.87-1.15-1.396-.165-.534-.143-1.085-.015-1.645.245-1.07.873-2.11 1.274-2.763.107-.065.037.135-.408.974-.396.751-1.14 2.497-.122 3.854a8.123 8.123 0 01.647-2.876c.564-1.278 1.743-3.504 1.836-5.268.048.036.217.135.289.202.218.133.38.333.59.465.21.201.477.335.876.335.039.003.075.006.11.006.412 0 .73-.134.997-.268.29-.134.52-.334.74-.4h.005c.467-.135.835-.402 1.044-.7zm2.185 8.958c.037.6.343 1.245.882 1.377.588.134 1.434-.333 1.791-.765l.211-.01c.315-.007.577.01.847.268l.003.003c.208.199.305.53.391.876.085.4.154.78.409 1.066.486.527.645.906.636 1.14l.003-.007v.018l-.003-.012c-.015.262-.185.396-.498.595-.63.401-1.746.712-2.457 1.57-.618.737-1.37 1.14-2.036 1.191-.664.053-1.237-.2-1.574-.898l-.005-.003c-.21-.4-.12-1.025.056-1.69.176-.668.428-1.344.463-1.897.037-.714.076-1.335.195-1.814.12-.465.308-.797.641-.984l.045-.022zm-10.814.049h.01c.053 0 .105.005.157.014.376.055.706.333 1.023.752l.91 1.664.003.003c.243.533.754 1.064 1.189 1.637.434.598.77 1.131.729 1.57v.006c-.057.744-.48 1.148-1.125 1.294-.645.135-1.52.002-2.395-.464-.968-.536-2.118-.469-2.857-.602-.369-.066-.61-.2-.723-.4-.11-.2-.113-.602.123-1.23v-.004l.002-.003c.117-.334.03-.752-.027-1.118-.055-.401-.083-.71.043-.94.16-.334.396-.4.69-.533.294-.135.64-.202.915-.47h.002v-.002c.256-.268.445-.601.668-.838.19-.201.38-.336.663-.336zm7.159-9.074c-.435.201-.945.535-1.488.535-.542 0-.97-.267-1.28-.466-.154-.134-.28-.268-.373-.335-.164-.134-.144-.333-.074-.333.109.016.129.134.199.2.096.066.215.2.36.333.292.2.68.467 1.167.467.485 0 1.053-.267 1.398-.466.195-.135.445-.334.648-.467.156-.136.149-.267.279-.267.128.016.034.134-.147.332a8.097 8.097 0 01-.69.468zm-1.082-1.583V5.64c-.006-.02.013-.042.029-.05.074-.043.18-.027.26.004.063 0 .16.067.15.135-.006.049-.085.066-.135.066-.055 0-.092-.043-.141-.068-.052-.018-.146-.008-.163-.065zm-.551 0c-.02.058-.113.049-.166.066-.047.025-.086.068-.14.068-.05 0-.13-.02-.136-.068-.01-.066.088-.133.15-.133.08-.031.184-.047.259-.005.019.009.036.03.03.05v.02h.003z"/></svg>
                    <span class="download-btn-label">دانلود لینوکس</span>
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
                    <a href="{{ $downloadWindowsUrl }}" class="download-menu-item" data-platform="windows">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32" class="download-icon" aria-hidden="true" focusable="false"><path fill="#DD5B34" d="M5 5h10v10H5z"></path><path fill="#F1B941" d="M17 17h10v10H17z"></path><path fill="#49A1E8" d="M5 17h10v10H5z"></path><path fill="#8BB738" d="M17 5h10v10H17z"></path></svg>
                        <span>دانلود برنامه دسکتاپ (ویندوز)</span>
                    </a>
                    @endif
                    @if ($downloadMacosUrl)
                    <a href="{{ $downloadMacosUrl }}" class="download-menu-item" data-platform="macos">
                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="currentColor" class="download-icon" aria-hidden="true" focusable="false"><path d="M12.152 6.896c-.948 0-2.415-1.078-3.96-1.04-2.04.027-3.91 1.183-4.961 3.014-2.117 3.675-.546 9.103 1.519 12.09 1.013 1.454 2.208 3.09 3.792 3.039 1.52-.065 2.09-.987 3.935-.987 1.831 0 2.35.987 3.96.948 1.637-.026 2.676-1.48 3.676-2.948 1.156-1.688 1.636-3.325 1.662-3.415-.039-.013-3.182-1.221-3.22-4.857-.026-3.04 2.48-4.494 2.597-4.559-1.429-2.09-3.623-2.324-4.39-2.376-2-.156-3.675 1.09-4.61 1.09zM15.53 3.83c.843-1.012 1.4-2.427 1.245-3.83-1.207.052-2.662.805-3.532 1.818-.78.896-1.454 2.338-1.273 3.714 1.338.104 2.715-.688 3.559-1.701"/></svg>
                        <span>دانلود برنامه دسکتاپ (مک Apple Silicon)</span>
                    </a>
                    @endif
                    @if ($downloadMacosIntelUrl)
                    <a href="{{ $downloadMacosIntelUrl }}" class="download-menu-item" data-platform="macos">
                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="currentColor" class="download-icon" aria-hidden="true" focusable="false"><path d="M12.152 6.896c-.948 0-2.415-1.078-3.96-1.04-2.04.027-3.91 1.183-4.961 3.014-2.117 3.675-.546 9.103 1.519 12.09 1.013 1.454 2.208 3.09 3.792 3.039 1.52-.065 2.09-.987 3.935-.987 1.831 0 2.35.987 3.96.948 1.637-.026 2.676-1.48 3.676-2.948 1.156-1.688 1.636-3.325 1.662-3.415-.039-.013-3.182-1.221-3.22-4.857-.026-3.04 2.48-4.494 2.597-4.559-1.429-2.09-3.623-2.324-4.39-2.376-2-.156-3.675 1.09-4.61 1.09zM15.53 3.83c.843-1.012 1.4-2.427 1.245-3.83-1.207.052-2.662.805-3.532 1.818-.78.896-1.454 2.338-1.273 3.714 1.338.104 2.715-.688 3.559-1.701"/></svg>
                        <span>دانلود برنامه دسکتاپ (مک Intel)</span>
                    </a>
                    @endif
                    @if ($downloadLinuxUrl)
                    <a href="{{ $downloadLinuxUrl }}" class="download-menu-item" data-platform="linux">
                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="currentColor" class="download-icon" aria-hidden="true" focusable="false"><path d="M12.504 0c-.155 0-.315.008-.48.021-4.226.333-3.105 4.807-3.17 6.298-.076 1.092-.3 1.953-1.05 3.02-.885 1.051-2.127 2.75-2.716 4.521-.278.832-.41 1.684-.287 2.489a.424.424 0 00-.11.135c-.26.268-.45.6-.663.839-.199.199-.485.267-.797.4-.313.136-.658.269-.864.68-.09.189-.136.394-.132.602 0 .199.027.4.055.536.058.399.116.728.04.97-.249.68-.28 1.145-.106 1.484.174.334.535.47.94.601.81.2 1.91.135 2.774.6.926.466 1.866.67 2.616.47.526-.116.97-.464 1.208-.946.587-.003 1.23-.269 2.26-.334.699-.058 1.574.267 2.577.2.025.134.063.198.114.333l.003.003c.391.778 1.113 1.132 1.884 1.071.771-.06 1.592-.536 2.257-1.306.631-.765 1.683-1.084 2.378-1.503.348-.199.629-.469.649-.853.023-.4-.2-.811-.714-1.376v-.097l-.003-.003c-.17-.2-.25-.535-.338-.926-.085-.401-.182-.786-.492-1.046h-.003c-.059-.054-.123-.067-.188-.135a.357.357 0 00-.19-.064c.431-1.278.264-2.55-.173-3.694-.533-1.41-1.465-2.638-2.175-3.483-.796-1.005-1.576-1.957-1.56-3.368.026-2.152.236-6.133-3.544-6.139zm.529 3.405h.013c.213 0 .396.062.584.198.19.135.33.332.438.533.105.259.158.459.166.724 0-.02.006-.04.006-.06v.105a.086.086 0 01-.004-.021l-.004-.024a1.807 1.807 0 01-.15.706.953.953 0 01-.213.335.71.71 0 00-.088-.042c-.104-.045-.198-.064-.284-.133a1.312 1.312 0 00-.22-.066c.05-.06.146-.133.183-.198.053-.128.082-.264.088-.402v-.02a1.21 1.21 0 00-.061-.4c-.045-.134-.101-.2-.183-.333-.084-.066-.167-.132-.267-.132h-.016c-.093 0-.176.03-.262.132a.8.8 0 00-.205.334 1.18 1.18 0 00-.09.4v.019c.002.089.008.179.02.267-.193-.067-.438-.135-.607-.202a1.635 1.635 0 01-.018-.2v-.02a1.772 1.772 0 01.15-.768c.082-.22.232-.406.43-.533a.985.985 0 01.594-.2zm-2.962.059h.036c.142 0 .27.048.399.135.146.129.264.288.344.465.09.199.14.4.153.667v.004c.007.134.006.2-.002.266v.08c-.03.007-.056.018-.083.024-.152.055-.274.135-.393.2.012-.09.013-.18.003-.267v-.015c-.012-.133-.04-.2-.082-.333a.613.613 0 00-.166-.267.248.248 0 00-.183-.064h-.021c-.071.006-.13.04-.186.132a.552.552 0 00-.12.27.944.944 0 00-.023.33v.015c.012.135.037.2.08.334.046.134.098.2.166.268.01.009.02.018.034.024-.07.057-.117.07-.176.136a.304.304 0 01-.131.068 2.62 2.62 0 01-.275-.402 1.772 1.772 0 01-.155-.667 1.759 1.759 0 01.08-.668 1.43 1.43 0 01.283-.535c.128-.133.26-.2.418-.2zm1.37 1.706c.332 0 .733.065 1.216.399.293.2.523.269 1.052.468h.003c.255.136.405.266.478.399v-.131a.571.571 0 01.016.47c-.123.31-.516.643-1.063.842v.002c-.268.135-.501.333-.775.465-.276.135-.588.292-1.012.267a1.139 1.139 0 01-.448-.067 3.566 3.566 0 01-.322-.198c-.195-.135-.363-.332-.612-.465v-.005h-.005c-.4-.246-.616-.512-.686-.71-.07-.268-.005-.47.193-.6.224-.135.38-.271.483-.336.104-.074.143-.102.176-.131h.002v-.003c.169-.202.436-.47.839-.601.139-.036.294-.065.466-.065zm2.8 2.142c.358 1.417 1.196 3.475 1.735 4.473.286.534.855 1.659 1.102 3.024.156-.005.33.018.513.064.646-1.671-.546-3.467-1.089-3.966-.22-.2-.232-.335-.123-.335.59.534 1.365 1.572 1.646 2.757.13.535.16 1.104.021 1.67.067.028.135.06.205.067 1.032.534 1.413.938 1.23 1.537v-.043c-.06-.003-.12 0-.18 0h-.016c.151-.467-.182-.825-1.065-1.224-.915-.4-1.646-.336-1.77.465-.008.043-.013.066-.018.135-.068.023-.139.053-.209.064-.43.268-.662.669-.793 1.187-.13.533-.17 1.156-.205 1.869v.003c-.02.334-.17.838-.319 1.35-1.5 1.072-3.58 1.538-5.348.334a2.645 2.645 0 00-.402-.533 1.45 1.45 0 00-.275-.333c.182 0 .338-.03.465-.067a.615.615 0 00.314-.334c.108-.267 0-.697-.345-1.163-.345-.467-.931-.995-1.788-1.521-.63-.4-.986-.87-1.15-1.396-.165-.534-.143-1.085-.015-1.645.245-1.07.873-2.11 1.274-2.763.107-.065.037.135-.408.974-.396.751-1.14 2.497-.122 3.854a8.123 8.123 0 01.647-2.876c.564-1.278 1.743-3.504 1.836-5.268.048.036.217.135.289.202.218.133.38.333.59.465.21.201.477.335.876.335.039.003.075.006.11.006.412 0 .73-.134.997-.268.29-.134.52-.334.74-.4h.005c.467-.135.835-.402 1.044-.7zm2.185 8.958c.037.6.343 1.245.882 1.377.588.134 1.434-.333 1.791-.765l.211-.01c.315-.007.577.01.847.268l.003.003c.208.199.305.53.391.876.085.4.154.78.409 1.066.486.527.645.906.636 1.14l.003-.007v.018l-.003-.012c-.015.262-.185.396-.498.595-.63.401-1.746.712-2.457 1.57-.618.737-1.37 1.14-2.036 1.191-.664.053-1.237-.2-1.574-.898l-.005-.003c-.21-.4-.12-1.025.056-1.69.176-.668.428-1.344.463-1.897.037-.714.076-1.335.195-1.814.12-.465.308-.797.641-.984l.045-.022zm-10.814.049h.01c.053 0 .105.005.157.014.376.055.706.333 1.023.752l.91 1.664.003.003c.243.533.754 1.064 1.189 1.637.434.598.77 1.131.729 1.57v.006c-.057.744-.48 1.148-1.125 1.294-.645.135-1.52.002-2.395-.464-.968-.536-2.118-.469-2.857-.602-.369-.066-.61-.2-.723-.4-.11-.2-.113-.602.123-1.23v-.004l.002-.003c.117-.334.03-.752-.027-1.118-.055-.401-.083-.71.043-.94.16-.334.396-.4.69-.533.294-.135.64-.202.915-.47h.002v-.002c.256-.268.445-.601.668-.838.19-.201.38-.336.663-.336zm7.159-9.074c-.435.201-.945.535-1.488.535-.542 0-.97-.267-1.28-.466-.154-.134-.28-.268-.373-.335-.164-.134-.144-.333-.074-.333.109.016.129.134.199.2.096.066.215.2.36.333.292.2.68.467 1.167.467.485 0 1.053-.267 1.398-.466.195-.135.445-.334.648-.467.156-.136.149-.267.279-.267.128.016.034.134-.147.332a8.097 8.097 0 01-.69.468zm-1.082-1.583V5.64c-.006-.02.013-.042.029-.05.074-.043.18-.027.26.004.063 0 .16.067.15.135-.006.049-.085.066-.135.066-.055 0-.092-.043-.141-.068-.052-.018-.146-.008-.163-.065zm-.551 0c-.02.058-.113.049-.166.066-.047.025-.086.068-.14.068-.05 0-.13-.02-.136-.068-.01-.066.088-.133.15-.133.08-.031.184-.047.259-.005.019.009.036.03.03.05v.02h.003z"/></svg>
                        <span>دانلود برنامه دسکتاپ (لینوکس)</span>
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

<div class="shell" data-media-shimmer-root>
    <div class="drawer-overlay" id="drawerOverlay" aria-hidden="true"></div>

    <aside class="sidebar" id="sidebar" aria-label="فهرست مستندات">
        <div class="sidebar-head">
            <button type="button" class="icon-btn drawer-close" id="drawerClose" aria-label="بستن فهرست مستندات">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
            </button>
        </div>
        <nav class="sidebar-mobile-nav" aria-label="ناوبری بخش‌ها">
            <a href="{{ route('docs.index') }}" @class(['sidebar-mobile-link', 'active' => request()->routeIs('docs.*')]) @if (request()->routeIs('docs.*')) aria-current="page" @endif>مستندات</a>
            <a href="{{ route('changelog.index') }}" @class(['sidebar-mobile-link', 'active' => request()->routeIs('changelog.*')]) @if (request()->routeIs('changelog.*')) aria-current="page" @endif>تغییرات نسخه</a>
        </nav>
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
{{-- همان دکمه‌ها، برای موبایل: انتهای منوی همبرگری --}}
        <div class="sidebar-report">
            <a href="{{ url('/blog') }}" class="download-btn">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="download-icon" aria-hidden="true"><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8"/><path d="M15 18h-5"/><path d="M10 6h8v4h-8V6Z"/></svg>
                <span class="download-btn-label">وبلاگ</span>
            </a>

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

    @if ($samandehiLogoUrl !== null)
    @php($samandehiLogoTag = $samandehiLogoLink === null ? 'div' : 'a')
    <{{ $samandehiLogoTag }} class="site-samandehi-logo" @if ($samandehiLogoLink !== null) href="{{ $samandehiLogoLink }}" target="_blank" rel="noopener" @endif>
        <div data-media-frame>
            <img src="{{ $samandehiLogoUrl }}" alt="لوگوی ساماندهی" width="100" height="100" loading="lazy" decoding="async">
        </div>
    </{{ $samandehiLogoTag }}>
    @endif

    {{-- گزارش مشکل: پایینِ چپ ناحیهٔ محتوا، بالای خط فوتر --}}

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
    {{-- دکمه‌های فوتر: در همه سایزهای دسکتاپ داخل فوتر؛ موبایل همان دکمهٔ منو --}}
    <div class="report-cta">
        <a href="{{ url('/blog') }}" class="download-btn">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="download-icon" aria-hidden="true"><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8"/><path d="M15 18h-5"/><path d="M10 6h8v4h-8V6Z"/></svg>
            <span class="download-btn-label">وبلاگ</span>
        </a>

        <button type="button" class="download-btn report-open" id="reportOpen" aria-haspopup="dialog" aria-controls="reportModal" aria-expanded="false">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="download-icon" aria-hidden="true"><path d="m8 2 1.88 1.88"/><path d="M14.12 3.88 16 2"/><path d="M9 7.13v-1a3.003 3.003 0 1 1 6 0v1"/><path d="M12 20c-3.3 0-6-2.7-6-6v-3a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v3c0 3.3-2.7 6-6 6"/><path d="M12 20v-9"/><path d="M6.53 9C4.6 8.8 3 7.1 3 5"/><path d="M6 13H2"/><path d="M3 21c0-2.1 1.7-3.9 3.8-4"/><path d="M17.47 9c1.93-.2 3.53-1.9 3.53-4"/><path d="M18 13h4"/><path d="M21 21c0-2.1-1.7-3.9-3.8-4"/></svg>
            <span class="download-btn-label">گزارش مشکل</span>
        </button>
    </div>
</footer>

<div class="search-modal" id="searchModal" role="dialog" aria-modal="true" aria-label="جستجو در مستندات و وبلاگ" hidden>
    <div class="search-modal-panel" id="searchBox" data-search-page="{{ route('docs.search') }}" data-search-api="{{ route('docs.api-search') }}">
        <div class="search-modal-head">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="search-modal-icon" aria-hidden="true"><path d="m21 21-4.34-4.34"/><circle cx="11" cy="11" r="8"/></svg>
            <input type="text" id="searchInput" class="search-modal-input" placeholder="جستجو در مستندات و وبلاگ..." aria-label="جستجو در مستندات و وبلاگ" aria-controls="searchResults" aria-expanded="false" autocomplete="off" spellcheck="false" maxlength="100">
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

@if ($hasBuiltDocsScripts)
<script type="module" src="{{ Vite::asset($docsScriptsEntry) }}" fetchpriority="low" @if ($nonce = Vite::cspNonce()) nonce="{{ $nonce }}" @endif></script>
@else
<script src="{{ asset('js/docs.js') }}?v={{ filemtime(public_path('js/docs.js')) }}" defer></script>
@endif
@stack('scripts')
@if (! empty($cookieBannerEnabled))
<div class="cookie-banner" id="cookieBanner" role="region" aria-label="رضایت استفاده از کوکی‌ها" hidden>
    <div class="cookie-banner-body">
        <p class="cookie-banner-text">
            این وب‌سایت برای بهبود تجربه کاربری و تحلیل آمار بازدید از کوکی‌ها استفاده می‌کند.
        </p>
        <div class="cookie-banner-actions">
            <button type="button" class="download-btn" id="cookieAccept">پذیرفتن</button>
            <button type="button" class="download-btn" id="cookieDecline">فقط ضروری‌ها</button>
        </div>
    </div>
</div>

<style>
.cookie-banner {
    position: fixed;
    bottom: 16px;
    inset-inline-start: 16px;
    z-index: 60;
    width: min(400px, calc(100vw - 32px));
    background: var(--bg, #ffffff);
    color: var(--fg, #09090b);
    border: 1px solid var(--border-important, #27272a);
    border-radius: var(--radius, 8px);
    box-shadow: 0 10px 30px rgba(9, 9, 11, 0.12);
    padding: 14px 16px;
    font-family: var(--font-sans);
}
.cookie-banner[hidden] { display: none; }
.cookie-banner-text {
    margin: 0 0 12px;
    font-size: 13px;
    line-height: 1.6;
    color: var(--body-fg, #3f3f46);
}
.cookie-banner-actions {
    display: flex;
    align-items: center;
    gap: 8px;
}
#cookieAccept {
    border-color: var(--primary, #0ea5e9);
    color: var(--primary-strong, #0284c7);
}
#cookieAccept:hover {
    border-color: var(--primary-strong, #0284c7);
    background: var(--primary-soft, #e0f2fe);
    color: var(--primary-strong, #0284c7);
}
</style>

<script>
(function () {
    var key = 'wptf_cookie_consent';
    var banner = document.getElementById('cookieBanner');
    if (!banner) return;

    var saved = null;
    try { saved = localStorage.getItem(key); } catch (e) {}

    if (saved !== 'granted' && saved !== 'denied') {
        banner.hidden = false;
    }

    function applyChoice(choice) {
        try { localStorage.setItem(key, choice); } catch (e) {}
        if (typeof window.gtag === 'function') {
            window.gtag('consent', 'update', { analytics_storage: choice });
        }
        banner.hidden = true;
    }

    document.getElementById('cookieAccept').addEventListener('click', function () { applyChoice('granted'); });
    document.getElementById('cookieDecline').addEventListener('click', function () { applyChoice('denied'); });
})();
</script>
@endif
</body>
</html>
