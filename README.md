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
npm install
npm run build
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

فرم create/edit با CKEditor 5 به ادیتور دیداری فارسی و RTL ارتقا یافته است. خروجی ادیتور Markdown است، بنابراین محتوای قدیمی تغییر فرمت نمی‌دهد و رندر امن `DocsMarkdown` حفظ می‌شود. تصویر فقط با URL و متن جایگزین وارد می‌شود و آپلود، embed و HTML اجرایی فعال نیست. بدون JavaScript نیز `textarea` قبلی قابل استفاده است.

دکمه `</>` در toolbar، حالت Source را باز می‌کند و HTML همان مدل rich text را نمایش می‌دهد. پردازشگر فقط در حالت Source به HTML تغییر می‌کند و با بستن Source یا submit، Markdown دوباره فعال و ذخیره می‌شود. HTML خام به خروجی عمومی منتقل نمی‌شود.

برای به‌روزرسانی assetهای ادیتور، پس از تغییر dependencyها یا فایل `resources/js/admin-editor.js` دوباره `npm install` و `npm run build` اجرا کنید.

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

## Third-party licenses

CKEditor 5 با دو مسیر GPL v2 یا لایسنس تجاری ارائه می‌شود. فایل `licenses/ckeditor5/LICENSE.md` و متن کامل `licenses/ckeditor5/COPYING.GPL` در پروژه نگهداری می‌شوند. استفاده در محصول closed-source تجاری باید با تعهدات GPL سازگار باشد یا لایسنس تجاری CKSource بررسی شود.
