<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Validation\ValidationException;
use League\CommonMark\CommonMarkConverter;

final class LandingContent
{
    public const FAQ_LIMIT = 15;

    private const KEY = 'landing_content';

    private const DEFAULTS = [
        'modes_title' => '۲ راه برای ساخت اپلیکیشن وردپرس',
        'webview_title' => 'وب‌ویو برای همهٔ سایت‌های وردپرسی',
        'webview_body' => 'وب‌ویو (WebView) همان نسخهٔ موبایل سایت را با قالب، محتوا و امکانات افزونه‌هایش در اپ نمایش می‌دهد. برای سایت شرکتی، خبری و مجله‌ای، آموزشی و LMS، وبلاگ، رزرو و خدمات، نمونه‌کار یا فروشگاه ووکامرسی با افزونه‌های سفارشی مناسب است.',
        'native_title' => 'نیتیو اختصاصی برای ووکامرس',
        'native_body' => 'نیتیو (Native) رابط خرید سریع و مستقل از قالب سایت را با فلاتر می‌سازد. محصولات و سفارش‌ها به ووکامرس متصل‌اند؛ ۳۰ کارت تنظیمات، از چیدمان خانه و نمایش محصول تا پرداخت و ورود با رمز یک‌بارمصرف پیامکی (OTP)، در پیشخوان در دسترس‌اند.',
        'modes_note' => 'نیتیو از چهار درگاه بانکی ایرانی (زرین‌پال، سداد، زیبال و ایران‌درگاه) و پرداخت درون‌برنامه‌ای کافه‌بازار در نسخهٔ اندروید پشتیبانی می‌کند؛ در مجموع پنج روش پرداخت قابل تنظیم است.',
        'distribution_title' => 'انتشار اپ اندروید و iOS بدون قفل به یک استور',
        'distribution_intro' => 'اندروید را در قالب APK و AAB دریافت می‌کنید؛ هر دو با کلید اختصاصی سایت شما (Android keystore) امضا می‌شوند. مسیر انتشار به فرمت و شرایط هر فروشگاه بستگی دارد.',
        'distribution_stores' => <<<'MARKDOWN'
            - **گوگل‌پلی (Google Play):** ارسال AAB با حساب توسعه‌دهندهٔ خودتان.
            - **کافه‌بازار (Cafe Bazaar):** انتشار نسخهٔ اندروید و امکان فعال‌سازی پرداخت درون‌برنامه‌ای بازار برای محصولات دیجیتال.
            - **مایکت (Myket):** انتشار نسخهٔ اندروید با حساب توسعه‌دهندهٔ خودتان.
            - **دانلود مستقیم:** عرضهٔ فایل APK در وب‌سایت خودتان، بدون نیاز به فروشگاه.
            - **سیب‌اپ (SibApp):** ارسال IPA بدون امضای اپل برای امضا و انتشار از طریق سیب‌اپ.
            - **اپ‌استور اپل (Apple App Store):** نیازمند بیلد توزیع با امضای اپل و حساب توسعه‌دهندهٔ خودتان است؛ فایل سیب‌اپ آمادهٔ ارسال به اپ‌استور اپل نیست.
            MARKDOWN,
        'distribution_note' => 'افزونه در وردپرس نصب می‌شود و برنامهٔ ساخت دسکتاپ برای ویندوز، مک (اپل سیلیکون و اینتل) و لینوکس، ساخت را در سرویس ابری مدیریت می‌کند.',
        'faq_title' => 'سوالات متداول',
        'faq' => [
            [
                'question' => 'آیا افزونه فقط برای ووکامرس است؟',
                'answer' => 'خیر. وب‌ویو هر سایت وردپرسی، از سایت خبری، آموزشی، شرکتی و وبلاگ تا فروشگاه، را در اپ نمایش می‌دهد. فقط حالت نیتیو مخصوص فروشگاه ووکامرس است.',
            ],
            [
                'question' => 'اپ را در چه فروشگاه‌هایی می‌توانم منتشر کنم؟',
                'answer' => 'اندروید را در گوگل‌پلی، کافه‌بازار و مایکت با حساب خودتان یا به‌صورت دانلود مستقیم منتشر کنید. خروجی IPA برای امضا و انتشار به سیب‌اپ ارسال می‌شود. اپ‌استور اپل به حساب توسعه‌دهندهٔ اپل و بیلد توزیع جداگانه با امضای اپل نیاز دارد.',
            ],
            [
                'question' => 'تفاوت خروجی وب‌ویو و نیتیو چیست؟',
                'answer' => 'وب‌ویو صفحات و امکانات فعلی سایت را نمایش می‌دهد. نیتیو ظاهر و مسیر خرید اختصاصی فلاتر را با داده‌های زندهٔ ووکامرس ارائه می‌کند و به قالب سایت وابسته نیست.',
            ],
            [
                'question' => 'برای ساخت و به‌روزرسانی اپ باید کدنویسی بلد باشم؟',
                'answer' => 'خیر. تنظیمات را در افزونهٔ وردپرس وارد کنید و ساخت ابری را از پیشخوان یا برنامهٔ دسکتاپ مدیریت کنید. بسیاری از تغییرات طراحی مانند بنرها و کارت‌های نیتیو بدون ساخت دوباره اعمال می‌شوند؛ تغییر نام، آیکون یا حالت اپ به بیلد تازه نیاز دارد.',
            ],
            [
                'question' => 'آیا برای استفاده باید اشتراک ماهانهٔ دلاری بخرم؟',
                'answer' => 'خیر. مجوز افزونه را از مارکت ایرانی راست‌چین (RTL-Theme) می‌خرید. برای استفاده از افزونه نیازی به اشتراک ماهانهٔ دلاری نیست؛ حساب و شرایط انتشار هر فروشگاه جداست.',
            ],
        ],
    ];

    public static function get(): array
    {
        $stored = json_decode(Setting::get(self::KEY) ?? '', true);

        return is_array($stored) ? array_replace(self::DEFAULTS, $stored) : self::DEFAULTS;
    }

    public static function save(array $content): void
    {
        $value = json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        if (strlen($value) > 65535) {
            throw ValidationException::withMessages(['landing_content' => 'مجموع متن‌های صفحهٔ اصلی بیش از حد طولانی است.']);
        }

        Setting::put(self::KEY, $value);
    }

    public static function render(): array
    {
        $content = self::get();
        $converter = new CommonMarkConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
        ]);

        foreach (['webview_body', 'native_body', 'modes_note', 'distribution_intro', 'distribution_stores', 'distribution_note'] as $field) {
            $content[$field] = (string) $converter->convert($content[$field] ?? '');
        }

        $content['faq'] = array_map(static function (array $item) use ($converter): array {
            $html = (string) $converter->convert($item['answer']);

            return [
                'question' => $item['question'],
                'answer_html' => $html,
                'answer_text' => trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
            ];
        }, $content['faq']);

        return $content;
    }
}
