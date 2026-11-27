# مستندات اپ ساز وردپرس

وب‌سایت مستندات فارسی و راست‌به‌چپ با Laravel و MySQL. ظاهر سایت با CSS مستقل، فونت وزیرمتن و جستجوی زنده ساخته شده است.

## اجرای محلی

1. دیتابیس `wptf_docs` را در MySQL بسازید.
2. فایل `.env` را از `.env.example` کپی و اطلاعات دیتابیس را وارد کنید.
3. این دستورها را اجرا کنید:

```bash
composer install
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan serve
```

سایت روی `http://127.0.0.1:8000` و پنل مدیریت روی `http://127.0.0.1:8000/admin` در دسترس است.

## کاربر مدیریت

قبل از اجرای seeder این دو مقدار را در `.env` وارد کنید:

```text
DOCS_ADMIN_EMAIL=admin@example.com
DOCS_ADMIN_PASSWORD=یک رمز قوی
```

Seeder فقط در نبود کاربر با همین ایمیل، کاربر را می‌سازد و رمز کاربر موجود را تغییر نمی‌دهد. برای اجرای مجدد فقط محتوای مستندات:

```bash
php artisan db:seed --class=DocsSeeder
```

## مدیریت محتوا

از پنل مدیریت می‌توانید بخش و صفحه بسازید، ترتیب را تغییر دهید و صفحه را پیش‌نویس نگه دارید. متن صفحه‌ها Markdown است و از جدول، فهرست، نقل‌قول، لینک و بلوک کد پشتیبانی می‌کند.

محتوای اولیه در `database/seeders/docs-content` قرار دارد. `DocsSeeder` صفحه‌های اولیه را بر اساس اسلاگ به‌روزرسانی می‌کند و صفحه‌های دستی با اسلاگ متفاوت را حذف نمی‌کند.

## ساختار

- `DocsController` برای نمایش و جستجوی عمومی
- `Admin` controllers برای ورود و مدیریت محتوا
- `DocsMarkdown` برای رندر امن Markdown و ساخت فهرست صفحه
- `public/css/docs.css` برای ظاهر عمومی
- `public/js/docs.js` برای منوی موبایل، جستجو و کپی کد
- `public/fonts/vazirmatn` برای فونت محلی

## تست

```bash
php artisan test
```

تست‌ها روی SQLite حافظه‌ای اجرا می‌شوند و دیتابیس MySQL اصلی را تغییر نمی‌دهند.
