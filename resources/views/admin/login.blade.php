<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex,nofollow">
<title>ورود به پنل مدیریت</title>
@foreach (['Regular', 'SemiBold', 'Bold'] as $weight)
<link rel="preload" href="{{ asset('fonts/vazirmatn/Vazirmatn-'.$weight.'.woff2') }}" as="font" type="font/woff2" crossorigin>
@endforeach
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
</head>
<body>

<main class="login-wrap">
    <div class="login-card">
        <div class="login-logo">
            <span class="admin-logo-mark admin-login-mark">
                <img src="{{ asset('favicon.svg') }}" class="admin-logo-image" width="40" height="40" alt="" aria-hidden="true">
                @include('partials.blood-logo', [
                    'bloodViewBox' => '40 42 174 172',
                    'bloodPath' => 'M58 76v104h38v-64h28v64h38V76H198V180',
                    'bloodStrokeWidth' => 17,
                ])
            </span>
        </div>
        <h1 class="login-title">پنل مدیریت مستندات</h1>
        <p class="login-sub">برای مدیریت بخش‌ها و صفحه‌ها وارد شوید</p>

        @if ($errors->any())
        <div class="errors-box" role="alert">
            <ul>
                @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <form action="{{ route('admin.login.submit') }}" method="post">
            @csrf
            <div class="field">
                <label for="email">ایمیل</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" dir="ltr" autocomplete="username" required autofocus>
            </div>
            <div class="field">
                <label for="password">رمز عبور</label>
                <input type="password" id="password" name="password" dir="ltr" autocomplete="current-password" required>
            </div>
            <div class="field checkbox-row">
                <input type="checkbox" id="remember" name="remember" value="1">
                <label for="remember" class="checkbox-label">مرا به خاطر بسپار</label>
            </div>
            <button type="submit" class="btn btn-primary btn-block">ورود</button>
        </form>
        <a href="{{ route('docs.index') }}" class="login-back">بازگشت به مستندات</a>
    </div>
</main>

</body>
</html>
