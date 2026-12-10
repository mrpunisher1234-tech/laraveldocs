<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex">
<title>صفحه پیدا نشد | {{ config('docs.name') }}</title>
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="stylesheet" href="{{ asset('css/docs.css') }}?v={{ filemtime(public_path('css/docs.css')) }}">
</head>
<body>
<main class="error-page">
    <a href="{{ route('docs.index') }}" class="brand" aria-label="{{ config('docs.name') }}">
        <span class="brand-mark">
            <img src="{{ asset('favicon.svg') }}" class="brand-logo-image" alt="" aria-hidden="true">
            @include('partials.blood-logo', [
                'bloodViewBox' => '40 42 174 172',
                'bloodPath' => 'M58 76v104h38v-64h28v64h38V76H198V180',
                'bloodStrokeWidth' => 17,
            ])
        </span>
        <span class="brand-name">{{ config('docs.name') }}</span>
    </a>
    <div class="error-code">۴۰۴</div>
    <h1>این صفحه پیدا نشد</h1>
    <p>ممکن است نشانی تغییر کرده باشد یا صفحه هنوز منتشر نشده باشد. از مستندات یا جستجو ادامه دهید.</p>
    <form action="{{ route('docs.search') }}" method="get" class="search-page-form" role="search">
        <label for="error-search" class="sr-only">جستجو در مستندات</label>
        <input type="search" id="error-search" name="q" placeholder="جستجو در مستندات" maxlength="100" required>
        <button type="submit">جستجو</button>
    </form>
    <a href="{{ route('docs.index') }}" class="error-home">بازگشت به صفحه اول مستندات</a>
</main>
</body>
</html>
