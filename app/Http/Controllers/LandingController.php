<?php

namespace App\Http\Controllers;

use App\Models\DocGroup;
use App\Models\Setting;
use App\Support\LandingMedia;
use App\Support\PageSeo;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LandingController extends Controller
{
    private const STAGE_VIDEO_RATIO = 1.912;

    public function __invoke(Request $request): Response
    {
        $title = 'تبدیل سایت وردپرس و ووکامرس به اپلیکیشن اندروید و iOS';
        $description = 'اپ اندروید و iOS برای هر سایت وردپرسی با وب‌ویو و ووکامرس با نیتیو. گوگل‌پلی، کافه‌بازار، مایکت و سیب‌اپ؛ اپ‌استور اپل نیازمند بیلد امضاشدهٔ جداگانه است.';
        $home = route('home');
        $faq = $this->faq();
        $seo = PageSeo::make($title, $description, $home, jsonLd: $this->structuredData($home, $description, $faq));
        $gallery = LandingMedia::gallery();
        $slides = LandingMedia::slides(LandingMedia::slots(), $gallery);
        $ratios = [];
        $stageSlides = [];
        $portraitSlides = [];
        $stagePosters = [];
        foreach ($slides as $id => $slide) {
            $preview = $slide['kind'] === 'image' ? $slide['url'] : ($id === 'slot-video' ? $slide['poster'] : null);
            $ratios[$id] = $this->localPreviewRatio($request, $preview);
            if ($ratios[$id] === null && $slide['kind'] === 'video' && empty($slide['poster'])) {
                $ratios[$id] = self::STAGE_VIDEO_RATIO;
            }
            if ($ratios[$id] !== null && $ratios[$id] < 1) {
                $portraitSlides[$id] = $slide;
            } else {
                $stageSlides[$id] = $slide;
            }

            if ($slide['kind'] === 'video' && str_starts_with($id, 'gallery-')) {
                $item = $gallery[substr($id, strlen('gallery-'))] ?? [];
                if (filled($item['poster'] ?? null)) {
                    $stagePosters[$id] = $item;
                }
            }
        }
        $data = [
            'landingSlides' => $slides,
            'landingRatios' => $ratios,
            'landingStageSlides' => $stageSlides,
            'landingPortraitSlides' => $portraitSlides,
            'landingStagePosters' => $stagePosters,
            'landingPurchaseUrl' => Setting::get('promo_banner_url'),
            'landingFaq' => $faq,
        ];

        if ($request->header('X-Docs-Partial') === '1') {
            return response()->json($seo + [
                'html' => view('landing.content', $data)->render(),
                'page_title' => $title,
                'page_url' => $home,
            ])->header('Vary', 'X-Docs-Partial');
        }

        return response()->view('landing', $data + [
            'seo' => $seo,
            'nav' => DocGroup::sidebarNavigation(),
        ])->header('Vary', 'X-Docs-Partial');
    }

    private function faq(): array
    {
        return [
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
        ];
    }

    private function structuredData(string $home, string $description, array $faq): array
    {
        $name = config('docs.name');
        $logo = asset('app-icon.png');
        $organization = ['@id' => $home.'#organization'];

        return [
            [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                '@id' => $home.'#website',
                'name' => $name,
                'url' => $home,
                'inLanguage' => 'fa-IR',
                'publisher' => $organization,
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'Organization',
                ...$organization,
                'name' => $name,
                'url' => $home,
                'logo' => $logo,
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'SoftwareApplication',
                '@id' => $home.'#software',
                'name' => $name,
                'description' => $description,
                'url' => $home,
                'inLanguage' => 'fa-IR',
                'image' => $logo,
                'publisher' => $organization,
                'operatingSystem' => 'Android, iOS, Windows, macOS, Linux',
                'applicationCategory' => 'DeveloperApplication',
                'featureList' => [
                    'WebView برای همهٔ سایت‌های وردپرسی با قالب و افزونه‌های سایت',
                    'رابط فروشگاهی Native فلاتر برای ووکامرس با ۳۰ کارت تنظیمات و همگام‌سازی تنظیمات زنده',
                    'خروجی Android در قالب APK و AAB با کلید امضای اختصاصی هر سایت (Android keystore)',
                    'انتشار اندروید در Google Play، Cafe Bazaar و Myket یا دانلود مستقیم APK',
                    'ساخت iOS در قالب IPA بدون امضای اپل برای ارسال به SibApp؛ Apple App Store به بیلد توزیع جداگانه با امضای اپل نیاز دارد',
                    'پنج روش پرداخت ایرانی در نیتیو: زرین‌پال، سداد، زیبال، ایران‌درگاه و پرداخت درون‌برنامه‌ای کافه‌بازار برای اندروید',
                    'ورود با رمز یک‌بارمصرف پیامکی (OTP SMS)',
                    'ساخت ابری از افزونهٔ وردپرس یا برنامهٔ دسکتاپ برای Windows، macOS (Apple Silicon و Intel) و Linux',
                ],
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                '@id' => $home.'#faq',
                'url' => $home,
                'inLanguage' => 'fa-IR',
                'mainEntity' => array_map(fn (array $item) => [
                    '@type' => 'Question',
                    'name' => $item['question'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['answer']],
                ], $faq),
            ],
        ];
    }

    private function localPreviewRatio(Request $request, ?string $url): ?float
    {
        if ($url === null) {
            return null;
        }

        $root = $request->root();
        if (str_starts_with($url, $root.'/')) {
            $url = substr($url, strlen($root));
        }
        $path = rawurldecode((string) parse_url($url, PHP_URL_PATH));
        if (! str_starts_with($url, '/') || str_starts_with($url, '//')
            || (! str_starts_with($path, '/images/') && ! str_starts_with($path, '/landing/'))
            || str_contains($path, "\0")) {
            return null;
        }

        $public = realpath(public_path());
        $file = realpath(public_path(ltrim($path, '/')));
        if ($public === false || $file === false || ! str_starts_with($file, $public.DIRECTORY_SEPARATOR) || ! is_file($file)) {
            return null;
        }

        $dimensions = @getimagesize($file);

        return ! empty($dimensions[0]) && ! empty($dimensions[1]) ? $dimensions[0] / $dimensions[1] : null;
    }
}
