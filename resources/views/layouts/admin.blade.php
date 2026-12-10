<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex,nofollow">
<title>@yield('title', 'پنل مدیریت') | مستندات</title>
@foreach (['Regular', 'Medium', 'SemiBold', 'Bold'] as $weight)
<link rel="preload" href="{{ asset('fonts/vazirmatn/Vazirmatn-'.$weight.'.woff2') }}" as="font" type="font/woff2" crossorigin>
@endforeach
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
@stack('styles')
</head>
<body>

<header class="admin-topbar">
    <div class="admin-topbar-right">
        <a href="{{ route('admin.dashboard') }}" class="admin-logo">
            <span class="admin-logo-mark">
                <img src="{{ asset('logo.svg') }}?v={{ filemtime(public_path('logo.svg')) }}" class="admin-logo-image" width="36" height="36" alt="" aria-hidden="true">
                @include('partials.blood-logo')
            </span>
            پنل مستندات
        </a>
        <nav class="admin-nav" aria-label="مدیریت مستندات">
            <a href="{{ route('admin.dashboard') }}" @class(['active' => request()->routeIs('admin.dashboard')])>داشبورد</a>
            <a href="{{ route('admin.pages.index') }}" @class(['active' => request()->routeIs('admin.pages.*')])>صفحه‌ها</a>
            <a href="{{ route('admin.changelogs.index') }}" @class(['active' => request()->routeIs('admin.changelogs.*')])>نسخه‌ها</a>
            <a href="{{ route('admin.blog.index') }}" @class(['active' => request()->routeIs('admin.blog.*')])>وبلاگ</a>
            <a href="{{ route('admin.groups.index') }}" @class(['active' => request()->routeIs('admin.groups.*')])>بخش‌ها</a>
            <a href="{{ route('admin.reports.index') }}" @class(['active' => request()->routeIs('admin.reports.*')])>گزارش‌ها</a>
            <a href="{{ route('admin.settings.edit') }}" @class(['active' => request()->routeIs('admin.settings.edit')]) @if (request()->routeIs('admin.settings.edit')) aria-current="page" @endif>تنظیمات دانلود</a>
            <a href="{{ route('admin.settings.landing-media.edit') }}" @class(['active' => request()->routeIs('admin.settings.landing-media.*')]) @if (request()->routeIs('admin.settings.landing-media.*')) aria-current="page" @endif>رسانه‌های صفحهٔ اصلی</a>
            <a href="{{ route('admin.settings.landing-content.edit') }}" @class(['active' => request()->routeIs('admin.settings.landing-content.*')]) @if (request()->routeIs('admin.settings.landing-content.*')) aria-current="page" @endif>تنظیمات لندینگ پیج</a>
        </nav>
    </div>
    <div class="admin-topbar-left">
        <a href="{{ route('docs.index') }}" target="_blank" rel="noopener" class="btn btn-sm">مشاهده سایت</a>
        <form action="{{ route('admin.logout') }}" method="post">
            @csrf
            <button type="submit" class="btn btn-sm">خروج</button>
        </form>
    </div>
</header>

<main class="admin-body">
    @if (session('success'))
    <div class="flash" role="status">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
    <div class="errors-box" role="alert">
        <ul>
            @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    @yield('content')
</main>

@stack('scripts')
</body>
</html>
