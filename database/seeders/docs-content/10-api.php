<?php

return [
    'title' => 'قرارداد REST API',
    'slug' => 'api',
    'pages' => [

        [
            'slug' => 'routes-overview',
            'title' => 'فهرست کامل مسیرها',
            'summary' => 'تمام ۲۵ ثبت route در `wp-to-flutter/v1` با متد و نوع دسترسی.',
            'content' => <<<'MD'
مسیر پایه همه درخواست‌ها `/wp-json/wp-to-flutter/v1/` است. «Public» یعنی احراز هویت لازم نیست، ولی ورودی و قوانین فروشگاه اعتبارسنجی می‌شود. «Auth» یعنی `auth_token` در بدنه JSON لازم است و توکن ۳۰ روزه از OTP ساخته می‌شود.

| متد و مسیر | دسترسی و رفتار |
|---|---|
| GET `/config` | Public، پیکربندی کامل و بدون کش |
| POST `/desktop/verify-access` | Public، بررسی کد دسکتاپ و صدور Session امضاشده |
| GET `/posts` | Public، محصولات/نوشته‌ها با pagination و فیلتر |
| GET `/categories` | Public، دسته‌ها و تصویر و تعداد |
| POST `/cart-handoff` | Public، ساخت توکن ۱۰ دقیقه‌ای سبد |
| GET `/reviews` | Public، دیدگاه‌های تأییدشده با pagination |
| POST `/reviews` | Public، ثبت دیدگاه با سیاست مهمان/ورود |
| POST `/auth/send-otp` | Public، ارسال OTP با throttle ۶۰ ثانیه |
| POST `/auth/verify-otp` | Public، بررسی کد و صدور توکن ۳۰ روزه |
| POST `/orders` | Auth، فهرست سفارش‌های کاربر |
| POST `/orders/detail` | Auth، جزئیات سفارش با بررسی مالکیت |
| POST `/support/contact` | Public، ثبت پیام پشتیبانی |
| POST `/addresses` | Auth، دفترچه نشانی و استان‌ها |
| POST `/addresses/save` | Auth، افزودن یا ویرایش نشانی |
| POST `/addresses/delete` | Auth، حذف نشانی و انتخاب پیش‌فرض جدید |
| POST `/checkout/apply-coupon` | Public، بررسی کوپن و تخمین تخفیف |
| POST `/checkout/create-order` | Public با auth اختیاری، ثبت سفارش رسمی |
| GET `/checkout/provinces` | Public، استان‌های ووکامرس |
| POST `/payment/order-status` | Public، وضعیت سفارش با order key |
| POST `/payment/retry` | Auth، پرداخت مجدد سفارش واجد شرایط |
| POST `/payment/request` | Public، درخواست لینک پرداخت با order key |
| GET یا POST `/payment/verify` | Public، callback درگاه و بازگشت به اپ |
| POST `/payment/bazaar/verify` | Public، verify و ثبت تراکنش بازار |
| POST `/payment/bazaar/status` | Public، وضعیت تراکنش از جدول داخلی |
| POST `/stock-notify/subscribe` | Public، ثبت شماره برای موجود شدن کالا |

همه درخواست‌های خصوصی توکن در بدنه JSON هستند و `Authorization: Bearer` لازم نیست. برای خطاهای عمومی، پاسخ `WP_Error` با `code`, `message` و `data.status` دارد و اپ باید آن را به پیام قابل فهم تبدیل کند.
MD,
        ],
        [
            'slug' => 'product-schema',
            'title' => 'محصولات، تنوع و pagination',
            'summary' => 'فیلدهای `WpItem` و `variation`، قیمت، تصویر و مرتب‌سازی.',
            'content' => <<<'MD'
درخواست `/posts` با `page`, `per_page`, `id`, `type`, `search`, `category`, `sort` و `in_stock` انجام می‌شود. پاسخ یک List است و `X-WP-Total` و `X-WP-TotalPages` برای pagination دارد.

- `type`: یکی از `all`, `post`, `product`؛ مقدار پیش‌فرض `all` است.
- `id`: دریافت یک نوشته یا محصول مشخص با شناسه عددی مثبت.
- `category`: نامک دسته؛ برای `type=product` روی `product_cat` اعمال می‌شود.
- `sort`: یکی از `newest`, `price_asc`, `price_desc`, `bestselling`؛ مقدار ناشناخته به `newest` برمی‌گردد.
- `in_stock=1`: فقط محصولات دارای `stock_status=instock` در نتیجه می‌مانند.
- `page` از ۱ شروع می‌شود و `per_page` پیش‌فرض ۱۰ و حداکثر ۵۰ است.

## فیلدهای اصلی هر آیتم

| فیلد | نوع و کاربرد |
|---|---|
| `id`, `type`, `slug` | شناسه، نوع محصول یا نوشته و نامک |
| `title`, `excerpt`, `content` | متن ساده و HTML مجاز برای نمایش |
| `url`, `featured_image` | لینک و تصویر شاخص |
| `published_at`, `modified_at` | زمان انتشار و تغییر |
| `author` | `{id,name,avatar}` |
| `categories` | فهرست `{id,taxonomy,name,slug,description,parent,count,url,image,canvas}` |
| `product` | اطلاعات تجاری محصول در صورت وجود ووکامرس |

`product` شامل `product_type`, `price`, `regular_price`, `sale_price`, `in_stock`, `purchasable`, `on_sale`, `sku`, `stock_quantity`, `rating`, `reviews_count`, `gallery_images`, `attributes`, `variations` و `related_products` است.

## Variation

هر تنوع این فیلدها را دارد:

| فیلد | توضیح |
|---|---|
| `id` | شناسه واقعی `product_variation` |
| `attributes` | نقشه `attribute_pa_*` به مقدار تنوع |
| `price`, `regular_price`, `sale_price` | قیمت‌های رشته‌ای خام |
| `in_stock`, `stock_quantity`, `purchasable`, `on_sale` | وضعیت خرید و موجودی |
| `sku` | شناسه تنوع برای سفارش و بازار |
| `image` | تصویر تنوع |

`attributes` محصول نیز شامل `slug`, `name`, `options[{name,value}]` و `variation` است. سرویس سفارش، تنوع را با Parent، موجودی و همان نقشه بررسی می‌کند و Parent بدون `variation_id` رد می‌شود.

## Pagination و مرتب‌سازی

مقادیر صفحه از ۱ شروع می‌شود و `per_page` بین ۱ و ۵۰ است. مرتب‌سازی قیمت و فروش از `wc_product_meta_lookup` می‌آید تا برای هر محصول یک ردیف باشد و تنوع‌ها بین صفحه‌ها تکرار نشوند. خطای صفحه بعدی باید با Retry ادامه یابد و نباید pagination را متوقف کند.
MD,
        ],
        [
            'slug' => 'auth-orders-checkout',
            'title' => 'احراز هویت، سفارش و تسویه‌حساب',
            'summary' => 'OTP، نشست، دفترچه آدرس، مهمان و ثبت سفارش idempotent.',
            'content' => <<<'MD'
احراز هویت با شماره و OTP انجام می‌شود و توکن در `wptf_token_<token>` برای ۳۰ روزه ذخیره می‌شود. برای مسیرهای Auth، `auth_token` در بدنه JSON ارسال می‌شود و `resolve_auth_user_id` آن را به کاربر تبدیل می‌کند.

## OTP

`auth/send-otp` شماره را با `09`, `9`, `98`, `+98` یا ارقام فارسی نرمال‌سازی می‌کند و برای هر شماره throttle ۶۰ ثانیه دارد. OTP دو دقیقه معتبر و حداکثر پنج تلاش دارد. `auth/verify-otp` حساب موجود را پیدا یا حساب مشتری می‌سازد و خروجی شامل `success`, `token`, `user{id,phone,name}` است.

## سفارش‌ها

`orders` با `auth_token`, `page`, `per_page` اجرا و خروجی `{items,total,pages,page}` می‌دهد. هر خلاصه شامل `id`, `number`, `status`, `status_label`, `date`, `date_label`, `total`, `items_count`, `thumbnails` و `order_key` است.

`orders/detail` با `auth_token` و `order_id` اجرا و مالکیت را با customer_id یا شماره صورتحساب نرمال‌شده بررسی می‌کند. آیتم‌ها `product_id`, `name`, `quantity`, `line_total`, `thumbnail` دارند و بقیه شامل جمع‌ها، روش پرداخت، یادداشت و نشانی است.

## آدرس

خروجی `addresses` شامل `items[]`, `provinces[]`, `default_id` است. هر آدرس `id,title,first_name,last_name,phone,state,city,address_1,postcode,is_default` دارد. برای Save همین فیلدها به علاوه `auth_token` و `id` برای ویرایش استفاده می‌شود.

## ثبت سفارش

ورودی اصلی شامل `name`, `phone`, `province`, `city`, `address_1`, `postcode`, `note`, `coupon_code`, `items[]` و `idempotency_key` است. هر آیتم `product_id`, `variation_id`, `variation` و `quantity` دارد. سبد باید ۱ تا ۵۰ ردیف داشته باشد و تعداد هر ردیف بین ۱ تا ۹۹ نرمال‌سازی می‌شود. قیمت و موجودی از ووکامرس خوانده می‌شود و سفارش `pending` است.

`idempotency_key` اختیاری است، اما برای جلوگیری از ثبت تکراری باید با ۱۶ تا ۶۴ نویسه انگلیسی، عدد یا underscore ساخته شود. کلید تکراری سفارش جدید نمی‌سازد و اگر ثبت قبلی هنوز در حال انجام باشد، خطای ۴۰۹ با کد `wptf_order_in_progress` برمی‌گردد. قفل در حال انجام پس از ۱۲۰ ثانیه کهنه محسوب می‌شود. `woocommerce_enable_guest_checkout` نیز اعمال می‌شود.

خروجی `success`, `order_id`, `order_key`, `total`, `coupon_error`, `idempotent_replay` دارد. `total` رشته است و `idempotent_replay=true` یعنی پاسخ مربوط به سفارش قبلی با همان کلید است، نه سفارش تازه.

## کوپن و استان‌ها

`checkout/apply-coupon` با `coupon_code` و `subtotal` اجرا می‌شود. وجود کد، انقضا، ظرفیت استفاده و حداقل و حداکثر مبلغ بررسی می‌شود. خروجی موفق `valid`, `discount_amount`, `message` است. برای کوپن درصدی و `fixed_cart` تخفیف تخمینی محاسبه می‌شود؛ برای کوپن محصول‌محور، `discount_amount=0` برمی‌گردد و مبلغ دقیق هنگام ثبت سفارش با `apply_coupon` ووکامرس مشخص می‌شود.

`GET checkout/provinces` خروجی `{provinces:[{code,name}]}` دارد. `code` همان کد استان ووکامرس مثل `THR` و `name` برچسب فارسی است. در ثبت سفارش، مقدار `province` باید یکی از همین کدها باشد.
MD,
        ],
        [
            'slug' => 'payment-config-desktop',
            'title' => 'پرداخت، پیکربندی و Desktop Access',
            'summary' => 'درخواست پرداخت، وضعیت، verify، config و Session امضاشده سایت.',
            'content' => <<<'MD'
مسیرهای پرداخت با مبلغ و شناسه سفارش واقعی انجام می‌شوند و کلید سفارش برای دسترسی لازم است.

## درخواست و وضعیت

`payment/request` با `order_id` و `order_key` انجام می‌شود و در صورت نیاز، چرخش و failover درگاه اجرا می‌شود. خروجی موفق شامل `success`, `payment_url` و `gateway` است. اگر سفارش قبلاً پرداخت شده باشد، `already_paid=true` و `ref_id` برمی‌گردد.

`payment/order-status` با همان دو فیلد، خروجی `success`, `paid`, `status`, `ref_id` می‌دهد. `payment/retry` علاوه بر آن `auth_token` دارد و مالکیت و `needs_payment` را بررسی می‌کند.

`payment/verify` با GET یا POST callback درگاه است. سفارش بر اساس `order_id` و درگاه ثبت‌شده بررسی می‌شود و سپس با Intent و package دقیق، Deep Link نتیجه تولید می‌شود. بازگشت موفق شامل `status=success`, `order_id` و `ref_id` است و خطا با `status=failed` و پیام است.

## Config

`GET /config` شامل نام برند، رنگ، `header_logo`, `native_banners`, `offer_countdown_end`, `search_suggestions`, `checkout`, `payment`, `support`, `about`, `announcement`, تنظیمات کارت‌ها، `app.splash` و `api{base_url,config,posts,categories}` است. پاسخ با `Cache-Control: no-store` ارسال می‌شود. مقدار پخته‌شده فقط برای فیلدهایی با fallback صریح مثل `search_suggestions` و تنظیمات اسپلش حفظ می‌شود و نباید فرض شود همه کلیدها اختیاری‌اند.

## Desktop Verify Access

ورودی `{code, challenge, site_url}` است. کد باید ۱۰ نویسه uppercase alphanumeric باشد و challenge باید ۳۲ کاراکتر hex کوچک باشد. نشانی باید با `home_url()` نرمال‌شده دقیقاً یکی باشد و کد در transient یک‌ساعته معتبر باشد.

خروجی شامل `success`, `site_url`, `challenge`, `issued_at`, `expires_at` و `signature` است. Session یک‌ساعته و با HMAC امضا می‌شود و Electron آن را برای همان سایت بررسی می‌کند. کد روی گوشی یا برنامه ذخیره نمی‌شود و فقط Session معتبر برای ادامه استفاده می‌شود.
MD,
        ],
        [
            'slug' => 'catalog-engagement',
            'title' => 'دسته‌ها، سبد، دیدگاه و اطلاع‌رسانی',
            'summary' => 'قرارداد categories، cart-handoff، reviews، support/contact و stock-notify.',
            'content' => <<<'MD'
## دسته‌ها

`GET /categories` با `page`, `per_page`, `taxonomy`, `orderby` و `order` اجرا می‌شود. `per_page` پیش‌فرض ۲۰ و حداکثر ۱۰۰ است. `taxonomy` یکی از `all`, `category`, `product_cat` است، `orderby` مقدار `name` یا `count` و `order` مقدار `ASC` یا `DESC` می‌گیرد. دسته‌های خالی در نتیجه نمی‌آیند.

پاسخ یک List به همراه `X-WP-Total` و `X-WP-TotalPages` است. هر آیتم شامل `id`, `taxonomy`, `name`, `slug`, `description`, `parent`, `count`, `url`, `image`, `canvas` است. در لیست محصولات نیز هر عضو `categories` همین ساختار را دارد، با این تفاوت که `image` آن خالی است. مقدار `canvas` برای انتخاب اندازه مناسب تصویر و نمایش دایره دسته استفاده می‌شود.

## انتقال سبد به تسویه‌حساب سایت

`POST /cart-handoff` بدنه `{items:[...]}` می‌گیرد و `auth_token` اختیاری دارد. سبد باید ۱ تا ۵۰ ردیف داشته باشد. هر ردیف شامل `product_id`, `quantity`, `variation_id`, `variation` است؛ تعداد بین ۱ تا ۹۹ نرمال‌سازی می‌شود و تنوع با همان قواعد سفارش نیتیو اعتبارسنجی می‌شود.

خروجی `{token:"..."}` است. توکن ۱۰ دقیقه اعتبار دارد و در نشانی سایت به شکل `?wptf_cart_token=TOKEN` مصرف می‌شود. هنگام مصرف، سبد ووکامرس با اقلام معتبر پر می‌شود و توکن یک‌بارمصرف از سرور حذف می‌شود. اگر کاربر وارد باشد و کارت ۱۱ فعال باشد، نشانی پیش‌فرض نیز کنار اقلام ذخیره و روی billing و shipping مشتری ووکامرس اعمال می‌شود.

## خواندن و ثبت دیدگاه

`GET /reviews` پارامترهای `product_id`, `page`, `per_page` می‌گیرد. مقدار پیش‌فرض هر صفحه ۵ و سقف آن ۲۰ است و فقط دیدگاه‌های تأییدشده می‌آیند. خروجی `{items,total,pages,page}` است و هر دیدگاه `id`, `author`, `content`, `rating`, `date`, `verified` دارد. `date` متن نسبی مثل «۲ روز پیش» است، نه ISO.

برای `POST /reviews` بدنه `product_id`, `rating`, `content` و در حالت مهمان `author` ارسال می‌شود. `auth_token` اختیاری است مگر اینکه کارت ۸ ورود را اجباری کرده باشد. امتیاز ۱ تا ۵ و متن ۳ تا ۱۰۰۰ نویسه است. نام کاربر واردشده از حساب او خوانده می‌شود و نشان `verified` با سابقه خرید همان محصول ساخته می‌شود. دیدگاه معتبر مستقیماً تأیید و با `source=app` ثبت می‌شود و خروجی، همان شی دیدگاه است. ارسال مکرر از یک IP با فاصله ۶۰ ثانیه محدود می‌شود.

## فرم پشتیبانی

`POST /support/contact` برای مهمان و کاربر واردشده باز است. ورودی:

| فیلد | قانون |
|---|---|
| `name` | ۲ تا ۶۰ نویسه |
| `phone` | موبایل معتبر با شروع `09` بعد از نرمال‌سازی |
| `message` | ۱۰ تا ۱۰۰۰ نویسه |

خروجی موفق `success=true` و یک `message` فارسی است. برای هر شماره، فاصله ۶۰ ثانیه اعمال می‌شود. فقط ۲۰۰ پیام آخر در وردپرس نگهداری می‌شود و شمارنده خوانده‌نشده مدیر افزایش می‌یابد.

## ثبت اطلاع‌رسانی موجود شدن

`POST /stock-notify/subscribe` با `product_id` و برای مهمان `phone` اجرا می‌شود. کاربر واردشده می‌تواند `auth_token` بفرستد تا شماره حساب او استفاده شود. کارت ۲۶ باید فعال باشد.

- اگر محصول موجود باشد: `success=true`, `already=true`, `already_in_stock=true`.
- اگر شماره قبلاً ثبت شده باشد: `success=true`, `already=true`.
- اگر ثبت تازه انجام شود: `success=true` و پیام تأیید.
- اگر ظرفیت ۲۰۰ شماره پر باشد: خطای ۴۰۹ با کد `wptf_waitlist_full`.

این مسیر پیامک ارسال نمی‌کند؛ فقط لیست انتظار را می‌سازد. ارسال بعد از تغییر وضعیت محصول به موجود و با cron و تنظیمات کارت ۱۰ و ۲۶ انجام می‌شود.
MD,
        ],
        [
            'slug' => 'bazaar-api',
            'title' => 'قرارداد پرداخت درون‌برنامه‌ای بازار',
            'summary' => 'verify و status با purchase_token، ثبت یک‌باره سفارش و بازیابی امن.',
            'content' => <<<'MD'
این دو مسیر برای خرید درون‌برنامه‌ای بازار هستند و با پرداخت بانکی تفاوت دارند. Client Secret و Refresh Token در APK قرار نمی‌گیرند و verify از سرور فروشگاه به بازار انجام می‌شود.

## Verify خرید

`POST /payment/bazaar/verify` این ورودی را می‌گیرد:

| فیلد | کاربرد |
|---|---|
| `sku` | SKU ووکامرس و شناسه ثبت‌شده محصول در پنل بازار |
| `purchase_token` | توکن یکتای خرید که Poolakey برمی‌گرداند |
| `auth_token` | اختیاری، برای اتصال سفارش به کاربر واردشده |

سرور ابتدا با قید UNIQUE روی `purchase_token` پردازش را ادعا می‌کند، سپس خرید را با OAuth بازار اعتبارسنجی می‌کند. SKU به محصول ووکامرس متصل می‌شود و سفارش یک‌قلمی با قیمت فعلی ووکامرس ساخته و `payment_complete` می‌شود.

پاسخ ثبت تازه شامل `success`, `order_id`, `total` است. اگر توکن قبلاً با موفقیت پردازش شده باشد، پاسخ `success=true`, `already_credited=true`, `order_id` است و سفارش دوم ساخته نمی‌شود. کلاینت باید Consume را فقط بعد از تأیید سرور انجام دهد و `already_credited` را به معنی مجوز تحویل دوباره کالا نداند.

## وضعیت و بازیابی

`POST /payment/bazaar/status` فقط `purchase_token` می‌گیرد و برخلاف verify، تماسی با API بازار ندارد. برای polling و بازیابی امن است.

پاسخ همیشه شامل `success`, `status`, `order_id`, `credited` است:

| status | معنی |
|---|---|
| `not_found` | رکوردی برای توکن ثبت نشده؛ `order_id=0`, `credited=false` |
| `processing` | ادعای پردازش وجود دارد و هنوز نتیجه نهایی نیست |
| `verified` | خرید تأیید شده؛ اگر `order_id` مثبت باشد، `credited=true` است |
| `failed` | پردازش با رد قطعی پایان یافته و نباید بی‌وقفه retry شود |
| `refunded` | خرید refunded گزارش شده و نباید دوباره تحویل شود |

نبود رکورد با HTTP 404 اعلام نمی‌شود، بلکه `success=true` و `status=not_found` برمی‌گردد. verify هم‌زمان روی همان توکن ممکن است ۴۰۹ بدهد. خطای شبکه یا عدم دسترسی به بازار، ادعای توکن را برای retry آزاد می‌کند؛ رد قطعی آن را failed می‌کند. اگر بین ساخت سفارش و اتصال توکن crash رخ دهد، سفارش یتیم با متای `_wptf_bazaar_token` پیدا و متصل می‌شود.

قیمت نهایی و وجود محصول از ووکامرس است، نه مبلغ ارسالی کلاینت. مدیر باید SKU و قیمت پنل بازار را با ووکامرس هماهنگ کند و خرید لغو، قطع شبکه، باز شدن دوباره اپ و بازیابی را پیش از انتشار تست کند.
MD,
        ],
        [
            'slug' => 'errors-integration',
            'title' => 'انواع داده و خطاهای رایج یکپارچه‌سازی',
            'summary' => 'نقشه نوع‌ها، WP_Error، null، لیست‌ها، زمان و مشکلات رایج کلاینت.',
            'content' => <<<'MD'
برای یکپارچه‌سازی پایدار، هر فیلد را با نوع واقعی آن بخوانید. IDها معمولاً int هستند و قیمت‌ها string هستند، نه number. `splash_show_logo` Boolean و `app_icon_id` int است و `search_suggestions` رشته JSON است، نه List.

## خطاها

پاسخ خطای استاندارد `WP_Error` شامل `code`, `message` و `data.status` است. خطاهای رایج:

| وضعیت | معنی |
|---|---|
| 400 | ورودی، محصول، نشانی یا قالب داده نامعتبر |
| 401 | توکن لازم یا منقضی یا خرید مهمان غیرفعال |
| 403 | مالکیت، سایت، کد یا سیاست مجاز نیست |
| 404 | سفارش، نشانی، محصول یا فایل پیدا نمی‌شود |
| 409 | وضعیت تداخل، تکرار در حال پردازش یا لیست پر است |
| 410 | کد دسترسی منقضی شده است |
| 429 | rate limit برای ارسال مکرر |
| 500/502 | خطای سرور، سرویس پیامک یا درگاه |

## داده‌های خالی

فهرست‌های خالی باید `[]` باشند و اپ نباید آن‌ها را به Map تبدیل کند. `announcement.product` می‌تواند `null` باشد و `stock_quantity` نیز می‌تواند `null` باشد. برای بلوک‌های `app`, `checkout`, `payment` و `header_logo` معمولاً Map داریم ولی نباید به List فرض شود.

## زمان و قیمت

`offer_countdown_end` قالب ISO دارد و تاریخ‌های سفارش با `date` ISO و `date_label` شمسی با رقم فارسی می‌آیند. مبالغ مانند `1320000.00` رشته‌اند و قبل از نمایش باید بخش اعشار حذف شود وگرنه مبلغ چند برابر نمایش داده می‌شود.

## مسیر و تصویر

تصاویر ممکن است HTTP، HTTPS، زیرمسیر یا localhost داشته باشند. برای Android release، Cleartext از همه endpointهای لازم محاسبه می‌شود ولی برای سایت HTTPS واقعی بهتر است. درخواست تصویر با ۴xx، redirect یا MIME نادرست نباید باعث شکست بیلد شود؛ fallback باید استفاده شود و PNG واقعی بررسی شود.
MD,
        ],
    ],
];
