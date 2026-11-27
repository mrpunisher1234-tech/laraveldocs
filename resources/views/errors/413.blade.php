@php
    // این ویو ممکن است توسط خود لاراول (بدون متغیرهای ما) هم رندر شود؛
    // پس نباید هیچ متغیر الزامی داشته باشد وگرنه خطا روی خطا می‌افتد.
    $msg = $message ?? 'حجم کل فایل و فرم ارسالی از سقف مجاز سرور بیشتر است.';
    $back = $backUrl ?? url('/admin');
@endphp
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex,nofollow">
<title>حجم فایل بیش از حد مجاز است</title>
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
</head>
<body>
<main class="login-wrap">
    <div class="login-card">
        <h1 class="login-title">فایل ارسالی بسیار بزرگ است</h1>
        <p class="login-sub">سرور اجازهٔ دریافت این حجم در یک درخواست را نداد</p>

        <div class="errors-box" role="alert">
            <ul>
                <li>{{ $msg }}</li>
            </ul>
        </div>

        <a href="{{ $back }}" class="btn btn-primary btn-block">بازگشت به تنظیمات</a>
    </div>
</main>
</body>
</html>