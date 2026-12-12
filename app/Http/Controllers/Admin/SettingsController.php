<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\LandingContent;
use App\Support\LandingMedia;
use App\Support\SamandehiLogo;
use App\Support\UploadLimit;
use Closure;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use League\Flysystem\FileAttributes;
use RuntimeException;
use Throwable;

class SettingsController extends Controller
{
    /**
     * @var array<string, array{file: string, prefix: string, title: string, extensions: list<string>}>
     */
    private const DOWNLOADS = [
        'download_windows_url' => [
            'file' => 'download_windows_file',
            'prefix' => 'windows',
            'title' => 'دانلود برنامه دسکتاپ (ویندوز)',
            'extensions' => ['exe', 'msi', 'zip', '7z', 'rar'],
        ],
        'download_portable_url' => [
            'file' => 'download_portable_file',
            'prefix' => 'portable',
            'title' => 'نسخه پرتابل',
            'extensions' => ['exe', 'msi', 'zip', '7z', 'rar'],
        ],
        'download_macos_url' => [
            'file' => 'download_macos_file',
            'prefix' => 'macos',
            'title' => 'دانلود برنامه دسکتاپ (مک Apple Silicon)',
            'extensions' => ['dmg', 'pkg', 'zip'],
        ],
        'download_macos_intel_url' => [
            'file' => 'download_macos_intel_file',
            'prefix' => 'macos-intel',
            'title' => 'دانلود برنامه دسکتاپ (مک Intel)',
            'extensions' => ['dmg', 'pkg', 'zip'],
        ],
        'download_linux_url' => [
            'file' => 'download_linux_file',
            'prefix' => 'linux',
            'title' => 'دانلود برنامه دسکتاپ (لینوکس)',
            'extensions' => ['appimage', 'deb', 'gz', 'zip'],
        ],
    ];

    private const PROMO_URL_KEY = 'promo_banner_url';
    private const LANDING_PURCHASE_URL_KEY = 'landing_purchase_url';
    private const CLOUD_ENABLED_KEY = 'downloads_cloud_enabled';
    private const COOKIE_BANNER_ENABLED_KEY = 'cookie_banner_enabled';
    private const GA_ENABLED_KEY = 'ga_enabled';
    private const GA_MEASUREMENT_ID_KEY = 'ga_measurement_id';

    /**
     * @var array<string, string>
     */
    private const CLOUD_SETTINGS = [
        'arvan_access_key' => 'ARVAN_ACCESS_KEY',
        'arvan_secret_key' => 'ARVAN_SECRET_KEY',
        'arvan_bucket' => 'ARVAN_BUCKET',
        'arvan_region' => 'ARVAN_REGION',
        'arvan_endpoint' => 'ARVAN_ENDPOINT',
        'arvan_public_url' => 'ARVAN_PUBLIC_URL',
        'arvan_path_style' => 'ARVAN_PATH_STYLE',
    ];

    public function edit(Request $request): View
    {
        $files = [];

        foreach (self::DOWNLOADS as $urlKey => $config) {
            $url = Setting::get($urlKey);
            $files[$urlKey] = [
                'url' => $url,
                'size' => $this->localSize($url),
            ];
        }

        $cloud = [];
        foreach (self::CLOUD_SETTINGS as $key => $envKey) {
            if ($key === 'arvan_secret_key') {
                $cloud[$key] = $this->storedSecret() !== '' ? 'stored' : '';
                continue;
            }

            $value = $this->settingOrEnv($key, $envKey);

            if ($key === 'arvan_path_style') {
                $value = filter_var($value, FILTER_VALIDATE_BOOLEAN) ? '1' : '0';
            }

            $cloud[$key] = $value;
        }

        return view('admin.settings', [
            'downloads' => $files,
            'downloadTitles' => array_map(fn (array $config): string => $config['title'], self::DOWNLOADS),
            'promoBannerUrl' => Setting::get(self::PROMO_URL_KEY),
            'landingPurchaseUrl' => Setting::get(self::LANDING_PURCHASE_URL_KEY),
            'promoBannerImage' => 'images/bg.png',
            'cookieBannerEnabled' => Setting::get(self::COOKIE_BANNER_ENABLED_KEY) === '1',
            'gaEnabled' => Setting::get(self::GA_ENABLED_KEY) === '1',
            'gaMeasurementId' => (string) (Setting::get(self::GA_MEASUREMENT_ID_KEY) ?? ''),
            'cloudEnabled' => $this->cloudEnabled(),
            'cloud' => $cloud,
            'cloudConfigured' => $this->cloudConfigured(),
            'cloudPublicUrl' => $this->cloudSettings()['publicUrl'],
            'cloudScan' => $this->readCloudObjectsIfRequested($request),
            'maxUploadLabel' => UploadLimit::label(UploadLimit::maxBytes()),
            'phpUploadLabel' => UploadLimit::labelOf('upload_max_filesize'),
            'phpPostLabel' => UploadLimit::labelOf('post_max_size'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        if ($request->filled('cloud_action') && $request->filled('cloud_file')) {
            return $this->handleCloudObjectAction($request);
        }

        $maxKb = UploadLimit::maxKb();

        $rules = [
            self::PROMO_URL_KEY => ['nullable', 'string', 'max:2048', $this->urlRule()],
            self::LANDING_PURCHASE_URL_KEY => ['nullable', 'string', 'max:2048', $this->urlRule()],
            self::CLOUD_ENABLED_KEY => ['nullable', 'in:1'],
            self::COOKIE_BANNER_ENABLED_KEY => ['nullable', 'in:1'],
            self::GA_ENABLED_KEY => ['nullable', 'in:1'],
            self::GA_MEASUREMENT_ID_KEY => [
                'nullable',
                'required_if:ga_enabled,1',
                'string',
                'max:32',
                function (string $attribute, mixed $value, Closure $fail) use ($request): void {
                    $trimmed = strtoupper(trim((string) $value));
                    $enabled = $request->input(self::GA_ENABLED_KEY) === '1';

                    if ($enabled && $trimmed === '') {
                        $fail('وقتی گوگل آنالیتیکس فعال است، وارد کردن شناسه اندازه‌گیری (مثل G-XXXXXXXXXX) الزامی است.');

                        return;
                    }

                    if ($trimmed !== '' && ! preg_match('/^G-[A-Z0-9]{4,20}$/', $trimmed)) {
                        $fail('شناسه گوگل آنالیتیکس معتبر نیست؛ باید با G- شروع شود (مثال: G-XXXXXXXXXX).');
                    }
                },
            ],
        ];

        foreach (self::CLOUD_SETTINGS as $key => $envKey) {
            $rules[$key] = ['nullable', 'string', 'max:512'];
        }

        foreach (self::DOWNLOADS as $urlKey => $config) {
            $rules[$urlKey] = ['nullable', 'string', 'max:2048', $this->urlRule()];
            $rules[$config['file']] = array_values(array_filter([
                'nullable',
                'file',
                $maxKb !== null ? 'max:'.$maxKb : null,
                'extensions:'.implode(',', $config['extensions']),
            ]));
        }

        $messages = [
            'ga_measurement_id.required_if' => 'وقتی گوگل آنالیتیکس فعال است، وارد کردن شناسه اندازه‌گیری (مثل G-XXXXXXXXXX) الزامی است.',
        ];

        $data = $request->validate($rules, $messages, [
            'download_windows_url' => 'نشانی دانلود ویندوز',
            'download_portable_url' => 'نشانی نسخه پرتابل',
            'download_macos_url' => 'نشانی دانلود مک (Apple Silicon)',
            'download_macos_intel_url' => 'نشانی دانلود مک (Intel)',
            'download_linux_url' => 'نشانی دانلود لینوکس',
            'download_windows_file' => 'فایل نصبی ویندوز',
            'download_portable_file' => 'فایل نسخه پرتابل',
            'download_macos_file' => 'فایل نصبی مک (Apple Silicon)',
            'download_macos_intel_file' => 'فایل نصبی مک (Intel)',
            'download_linux_file' => 'فایل لینوکس',
            self::PROMO_URL_KEY => 'نشانی بنر بالای مستندات',
            self::LANDING_PURCHASE_URL_KEY => 'نشانی دکمهٔ خرید صفحهٔ اصلی',
            self::CLOUD_ENABLED_KEY => 'وضعیت فضای ابری',
            self::COOKIE_BANNER_ENABLED_KEY => 'بنر رضایت کوکی',
            self::GA_ENABLED_KEY => 'وضعیت گوگل آنالیتیکس',
            self::GA_MEASUREMENT_ID_KEY => 'شناسه گوگل آنالیتیکس',
            'arvan_access_key' => 'کلید دسترسی آروان',
            'arvan_secret_key' => 'کلید مخفی آروان',
            'arvan_bucket' => 'نام باکت آروان',
            'arvan_region' => 'منطقهٔ آروان',
            'arvan_endpoint' => 'اندپوینت آروان',
            'arvan_public_url' => 'نشانی عمومی باکت آروان',
            'arvan_path_style' => 'حالت مسیری باکت آروان',
        ]);

        Setting::put(self::PROMO_URL_KEY, trim((string) ($data[self::PROMO_URL_KEY] ?? '')));
        if (array_key_exists(self::LANDING_PURCHASE_URL_KEY, $data)) {
            Setting::put(self::LANDING_PURCHASE_URL_KEY, trim((string) $data[self::LANDING_PURCHASE_URL_KEY]));
        }
        Setting::put(self::CLOUD_ENABLED_KEY, ($data[self::CLOUD_ENABLED_KEY] ?? null) === '1' ? '1' : null);

        foreach (self::CLOUD_SETTINGS as $key => $envKey) {
            if ($key === 'arvan_secret_key') {
                $incomingSecret = trim((string) ($data[$key] ?? ''));
                if ($incomingSecret !== '') {
                    Setting::put($key, Crypt::encryptString($incomingSecret));
                }
                continue;
            }

            if ($key === 'arvan_path_style') {
                Setting::put($key, ($data[$key] ?? null) === '1' ? '1' : '0');
                continue;
            }

            $trimmed = trim((string) ($data[$key] ?? ''));
            Setting::put($key, $trimmed !== '' ? $trimmed : null);
        }

        Setting::put(self::COOKIE_BANNER_ENABLED_KEY, ($data[self::COOKIE_BANNER_ENABLED_KEY] ?? null) === '1' ? '1' : null);
        Setting::put(self::GA_ENABLED_KEY, ($data[self::GA_ENABLED_KEY] ?? null) === '1' ? '1' : null);
        $gaId = strtoupper(trim((string) ($data[self::GA_MEASUREMENT_ID_KEY] ?? '')));
        Setting::put(self::GA_MEASUREMENT_ID_KEY, $gaId !== '' ? $gaId : null);

        try {
            foreach (self::DOWNLOADS as $urlKey => $config) {
                $upload = $request->file($config['file']);

                if ($upload !== null) {
                    if ($this->cloudEnabled()) {
                        $url = $this->storeDownloadCloud($upload, $config['prefix']);
                    } else {
                        $url = '/downloads/'.$this->storeDownload($upload, $config['prefix']);
                    }

                    Setting::put($urlKey, $url);
                    continue;
                }

                Setting::put($urlKey, trim((string) ($data[$urlKey] ?? '')));
            }
        } catch (Throwable $exception) {
            return redirect()
                ->route('admin.settings.edit')
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.settings.edit')
            ->with('success', 'تنظیمات دانلود ذخیره شد.');
    }

    public function editLandingContent(): View
    {
        return view('admin.settings-landing-content', [
            'landingContent' => LandingContent::get(),
            'faqLimit' => LandingContent::FAQ_LIMIT,
        ]);
    }

    public function updateLandingContent(Request $request): RedirectResponse
    {
        $request->mergeIfMissing(['faq' => []]);
        $title = ['required', 'string', 'max:160'];
        $body = ['required', 'string', 'max:3000'];
        $note = ['present', 'nullable', 'string', 'max:3000'];

        $content = $request->validate([
            'modes_title' => $title,
            'webview_title' => $title,
            'webview_body' => $body,
            'native_title' => $title,
            'native_body' => $body,
            'modes_note' => $note,
            'distribution_title' => $title,
            'distribution_intro' => $body,
            'distribution_stores' => $body,
            'distribution_note' => $note,
            'faq_title' => $title,
            'faq' => ['present', 'array', 'max:'.LandingContent::FAQ_LIMIT],
            'faq.*' => ['required', 'array:question,answer'],
            'faq.*.question' => $title,
            'faq.*.answer' => $body,
        ]);

        $content['faq'] = array_values($content['faq']);
        LandingContent::save($content);

        return redirect()->route('admin.settings.landing-content.edit')
            ->with('success', 'تنظیمات لندینگ پیج ذخیره شد.');
    }

    public function editLandingMedia(): View
    {
        $slots = LandingMedia::slots();
        $gallery = LandingMedia::gallery();
        $slides = LandingMedia::slides($slots, $gallery);
        $portraitPosterSlides = LandingMedia::portraitPosterSlides(LandingMedia::layout($slides)['portrait']);

        return view('admin.settings-landing-media', [
            'landingMedia' => $slots,
            'landingGallery' => $gallery,
            'landingSlides' => $slides,
            'portraitPosterSlides' => $portraitPosterSlides,
            'portraitPosters' => LandingMedia::portraitPosters(array_keys($portraitPosterSlides)),
            'samandehiLogoUrl' => SamandehiLogo::url(),
            'samandehiLogoLink' => SamandehiLogo::link(),
            'maxUploadLabel' => UploadLimit::label(UploadLimit::maxBytes()),
        ]);
    }

    public function updateSamandehiLogo(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'samandehi_logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=2048,max_height=2048'],
            'samandehi_logo_svg' => ['nullable', 'string', 'max:65536', 'prohibits:samandehi_logo'],
            'samandehi_logo_link' => ['nullable', 'string', 'max:2048', 'url:http,https'],
        ], attributes: [
            'samandehi_logo' => 'فایل لوگوی ساماندهی',
            'samandehi_logo_svg' => 'کد SVG لوگو',
            'samandehi_logo_link' => 'نشانی پیوند لوگو',
        ]);

        $redirect = redirect()->to(route('admin.settings.landing-media.edit').'#samandehi-logo-settings');

        try {
            SamandehiLogo::save(
                $validated['samandehi_logo'] ?? $validated['samandehi_logo_svg'] ?? null,
                $validated['samandehi_logo_link'] ?? null,
                saveLink: array_key_exists('samandehi_logo_link', $validated),
            );
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return $redirect->with('error', 'ذخیرهٔ لوگوی ساماندهی انجام نشد.');
        }

        return $redirect->with('success', 'لوگوی ساماندهی ذخیره شد.');
    }

    public function deleteSamandehiLogo(): RedirectResponse
    {
        $redirect = redirect()->to(route('admin.settings.landing-media.edit').'#samandehi-logo-settings');

        try {
            SamandehiLogo::delete();
        } catch (Throwable $exception) {
            report($exception);

            return $redirect->with('error', 'حذف فایل لوگوی ساماندهی انجام نشد.');
        }

        return $redirect->with('success', 'لوگوی ساماندهی حذف شد.');
    }

    public function updateLandingOrder(Request $request): RedirectResponse
    {
        $order = $request->validate([
            'landing_order' => ['required', 'array', 'list'],
            'landing_order.*' => ['required', 'string', 'distinct:strict'],
        ])['landing_order'];

        $slideIds = array_keys(LandingMedia::slides(LandingMedia::slots()));
        if (count($order) !== count($slideIds) || array_diff($order, $slideIds)) {
            throw ValidationException::withMessages(['landing_order' => 'فهرست رسانه‌ها تغییر کرده است. لطفاً ترتیب را دوباره تنظیم کنید.']);
        }

        LandingMedia::saveOrder($order);

        return redirect()->to(route('admin.settings.landing-media.edit').'#landing-media-order')
            ->with('success', 'ترتیب نمایش گالری ذخیره شد.');
    }

    public function updateLandingMedia(Request $request): RedirectResponse
    {
        $allowedSlots = implode(',', array_keys(LandingMedia::SLOTS));
        $captionSlots = implode(',', array_keys(LandingMedia::DEFAULT_CAPTIONS));
        $captionRule = ['nullable', 'string', 'max:160'];
        $sourceRule = ['nullable', 'string', 'max:2048'];
        $linkRule = [...$sourceRule, 'url:http,https'];
        $posterRules = [
            'poster_file' => ['nullable', ...$this->landingPosterFileRules()],
            'poster_url' => $sourceRule,
            'poster_clear' => ['nullable', 'in:1'],
            'poster_width' => ['nullable', 'integer', 'between:1,2400'],
            'poster_height' => ['nullable', 'integer', 'between:1,2400'],
        ];
        foreach (LandingMedia::POSTER_SIDES as $side) {
            $posterRules['poster_padding_'.$side] = ['nullable', 'integer', 'between:0,500'];
            $posterRules['poster_margin_'.$side] = ['nullable', 'integer', 'between:-500,1000'];
        }
        $rules = [
            'landing_media' => ['array:'.$allowedSlots],
            'landing_reset' => ['array:'.$allowedSlots],
            'landing_source' => ['array:'.$allowedSlots],
            'landing_source.*' => $sourceRule,
            'landing_link' => ['array:'.$allowedSlots],
            'landing_link.*' => $linkRule,
            'landing_caption' => ['array:'.$captionSlots],
            'landing_caption.*' => $captionRule,
            'landing_alt' => ['array:'.$allowedSlots],
            'landing_alt.*' => $captionRule,
            'landing_kind' => ['in:image,video'],
            'landing_portrait_video' => ['nullable', 'string'],
            'landing_gallery_complete' => ['required_with:landing_gallery', 'in:1'],
            'landing_gallery' => ['array'],
            'landing_gallery.*' => ['array:kind,file,source_url,image_url,link_url,alt,caption,'.implode(',', array_keys($posterRules))],
            'landing_gallery.*.kind' => ['in:image,video'],
            'landing_gallery.*.file' => ['nullable', 'file', 'mimetypes:'.implode(',', LandingMedia::MIME_TYPES)],
            'landing_gallery.*.source_url' => $sourceRule,
            'landing_gallery.*.image_url' => ['nullable', 'string', 'max:2048', 'url:https'],
            'landing_gallery.*.link_url' => $linkRule,
            'landing_gallery.*.alt' => ['nullable', 'string', 'max:160'],
            'landing_gallery.*.caption' => $captionRule,
        ];
        $attributes = [
            'landing_caption.*' => 'متن زیر اسلاید',
            'landing_link.*' => 'نشانی مقصد زیر اسلاید',
            'landing_gallery.*.link_url' => 'نشانی مقصد زیر اسلاید',
            'landing_gallery.*.caption' => 'متن زیر اسلاید',
            'landing_gallery.*.poster_file' => 'فایل تصویر بندانگشتی',
        ];
        $maxKb = UploadLimit::maxKb();
        if ($maxKb !== null) {
            $rules['landing_gallery.*.file'][] = 'max:'.$maxKb;
        }
        foreach ($posterRules as $field => $fieldRules) {
            $rules['landing_gallery.*.'.$field] = $fieldRules;
        }

        $savedSlots = LandingMedia::slots();
        $slotKinds = [];
        foreach ($savedSlots as $slot => $media) {
            $slotKinds[$slot] = $request->input('landing_portrait_video') === 'slot-'.$slot ? 'video' : $media['kind'];
            $field = 'landing_media.'.$slot;
            $rules[$field] = [
                'nullable',
                'file',
                'mimetypes:'.LandingMedia::MIME_TYPES[$slotKinds[$slot]],
            ];
            if ($maxKb !== null) {
                $rules[$field][] = 'max:'.$maxKb;
            }
            $rules['landing_reset.'.$slot] = ['in:1'];
            $attributes[$field] = $media['label'];
        }

        $data = $request->validate($rules, [], $attributes);
        $portraitVideo = $data['landing_portrait_video'] ?? null;
        $galleryRows = $data['landing_gallery'] ?? [];
        $savedGallery = $galleryRows !== [] || $portraitVideo !== null ? LandingMedia::gallery() : [];
        $replacementRequired = 'برای جایگزینی با ویدیوی عمودی، یک فایل یا نشانی جدید وارد کنید.';
        if ($portraitVideo !== null) {
            $slides = LandingMedia::slides($savedSlots, $savedGallery);
            $eligible = LandingMedia::portraitPosterSlides(LandingMedia::layout($slides)['portrait']);
            if (! isset($eligible[$portraitVideo])) {
                throw ValidationException::withMessages(['landing_portrait_video' => 'جایگزینی با ویدیوی عمودی فقط برای سه اسلاید اول گالری عمودی در دسترس است.']);
            }
        }

        $slotSources = [];
        foreach ($data['landing_source'] ?? [] as $slot => $source) {
            $media = $savedSlots[$slot];
            if ($source !== null && ! isset($data['landing_media'][$slot]) && ($media['hidden'] || $source !== $media['url'])) {
                $slotSources[$slot] = $this->landingSource($request, $source, $slotKinds[$slot], 'landing_source.'.$slot);
            }
        }
        if ($portraitVideo !== null) {
            $id = substr($portraitVideo, strpos($portraitVideo, '-') + 1);
            $hasReplacement = str_starts_with($portraitVideo, 'slot-')
                ? isset($data['landing_media'][$id]) || isset($slotSources[$id])
                : isset($galleryRows[$id]);
            if (! $hasReplacement) {
                throw ValidationException::withMessages(['landing_portrait_video' => $replacementRequired]);
            }
        }

        $gallerySources = [];
        $posterSources = [];
        foreach ($galleryRows as $id => $row) {
            $saved = $savedGallery[$id] ?? null;
            $isPortraitReplacement = $portraitVideo === 'gallery-'.$id;
            $kind = $isPortraitReplacement ? 'video' : ($row['kind'] ?? $saved['kind'] ?? 'image');
            $external = array_key_exists('image_url', $row) ? $row['image_url'] : ($isPortraitReplacement ? null : ($saved['image_url'] ?? null));
            $errorKey = 'landing_gallery.'.$id;
            if ($saved === null && ! preg_match('/\A(?:new-)?\d+\z/', (string) $id)) {
                throw ValidationException::withMessages([$errorKey => 'این رسانه دیگر در گالری وجود ندارد. صفحه را تازه کنید.']);
            }
            if ($saved !== null && $kind !== $saved['kind'] && ! $isPortraitReplacement) {
                throw ValidationException::withMessages([$errorKey.'.kind' => 'نوع رسانهٔ ذخیره‌شده را نمی‌توان تغییر داد.']);
            }
            if ($kind === 'video' && $external !== null) {
                throw ValidationException::withMessages([$errorKey.'.image_url' => 'برای ویدیو، فایل MP4 یا WebM بارگذاری کنید.']);
            }
            $posterFields = array_intersect_key($row, $posterRules);
            if ($kind !== 'video' && $posterFields !== []) {
                throw ValidationException::withMessages([$errorKey.'.'.array_key_first($posterFields) => 'تصویر بندانگشتی فقط برای ویدیو قابل تنظیم است.']);
            }
            if (isset($row['poster_url']) && ! isset($row['poster_file']) && ! isset($row['poster_clear'])) {
                $posterSources[$id] = $this->landingSource($request, $row['poster_url'], 'image', $errorKey.'.poster_url', allowHttp: true);
            }
            if (isset($row['file']) && ! in_array($row['file']->getMimeType(), explode(',', LandingMedia::MIME_TYPES[$kind]), true)) {
                throw ValidationException::withMessages([$errorKey.'.file' => 'فرمت فایل با نوع رسانه هم‌خوانی ندارد.']);
            }
            if (isset($row['source_url']) && ! isset($row['file']) && ($saved === null || $row['source_url'] !== LandingMedia::gallerySource($saved))) {
                $gallerySources[$id] = $this->landingSource($request, $row['source_url'], $kind, $errorKey.'.source_url');
            }
            if ($isPortraitReplacement && ! isset($row['file']) && ! isset($gallerySources[$id])) {
                throw ValidationException::withMessages(['landing_portrait_video' => $replacementRequired]);
            }
            if (! isset($row['file']) && $external === null && ! isset($saved['path']) && ! isset($saved['source_url']) && ! isset($gallerySources[$id])) {
                throw ValidationException::withMessages([$errorKey.'.file' => 'یک فایل انتخاب کنید یا نشانی مستقیم آن را وارد کنید.']);
            }
        }

        $updates = [];
        foreach (array_keys($savedSlots) as $slot) {
            $file = $data['landing_media'][$slot] ?? null;
            if ($file instanceof UploadedFile) {
                $updates[LandingMedia::key($slot)] = $this->storeLandingUpload($file, $slot, $slotKinds[$slot]);
            } elseif (isset($slotSources[$slot])) {
                $updates[LandingMedia::key($slot)] = $slotSources[$slot];
            } elseif (isset($data['landing_reset'][$slot])) {
                $updates[LandingMedia::key($slot)] = null;
                $updates[LandingMedia::altKey($slot)] = null;
                $updates[LandingMedia::portraitVideoKey($slot)] = null;
            } else {
                continue;
            }
            if ($portraitVideo === 'slot-'.$slot) {
                $updates[LandingMedia::portraitVideoKey($slot)] = '1';
            }
            $updates[LandingMedia::hiddenKey($slot)] = null;
        }

        foreach ($data['landing_caption'] ?? [] as $slot => $caption) {
            $updates[LandingMedia::captionKey($slot)] = $caption;
        }
        foreach ($data['landing_alt'] ?? [] as $slot => $alt) {
            $altKey = LandingMedia::altKey($slot);
            if (! array_key_exists($altKey, $updates)) {
                $updates[$altKey] = $alt;
            }
        }
        foreach ($data['landing_link'] ?? [] as $slot => $link) {
            $updates[LandingMedia::linkKey($slot)] = $link;
        }

        $gallery = [];
        foreach ($galleryRows as $id => $row) {
            $saved = $savedGallery[$id] ?? [];
            $isPortraitReplacement = $portraitVideo === 'gallery-'.$id;
            $isPortraitVideo = $isPortraitReplacement || ($saved['portrait_video'] ?? false);
            $kind = $isPortraitReplacement ? 'video' : ($row['kind'] ?? $saved['kind'] ?? 'image');
            $imageUrl = array_key_exists('image_url', $row) ? $row['image_url'] : ($saved['image_url'] ?? null);
            $sourceUrl = $gallerySources[$id] ?? $saved['source_url'] ?? null;
            $path = $saved['path'] ?? null;
            if (isset($row['file'])) {
                $path = $this->storeLandingUpload($row['file'], 'gallery', $kind);
                $sourceUrl = $imageUrl = null;
            } elseif (isset($gallerySources[$id])) {
                $path = $imageUrl = null;
            } elseif ($imageUrl !== null) {
                $path = $sourceUrl = null;
            }

            $poster = $kind === 'video' ? $this->galleryPoster($row, $saved, $posterSources[$id] ?? null) : [];
            $gallery[isset($savedGallery[$id]) ? $id : (string) Str::uuid()] = array_replace($saved, array_intersect_key($row, array_flip(['link_url', 'alt', 'caption'])), $poster, [
                'kind' => $kind,
                'path' => $path,
                'source_url' => $sourceUrl,
                'image_url' => $imageUrl,
            ] + ($isPortraitVideo ? ['portrait_video' => true] : []));
        }

        [$obsoleteMedia, $obsoletePosters] = DB::transaction(function () use ($updates, $gallery): array {
            $obsoleteMedia = [];
            $obsoletePosters = [];
            foreach (array_keys(LandingMedia::SLOTS) as $slot) {
                $key = LandingMedia::key($slot);
                if (array_key_exists($key, $updates)) {
                    $previous = Setting::query()->where('key', $key)->lockForUpdate()->first()?->value;
                    if ($previous !== null && $previous !== $updates[$key]) {
                        $obsoleteMedia[] = $previous;
                    }
                }
            }
            foreach ($updates as $key => $url) {
                Setting::put($key, $url);
            }
            if ($gallery !== []) {
                LandingMedia::importLegacyGallery();
                foreach ($gallery as $id => $item) {
                    $value = Setting::query()->where('key', LandingMedia::itemKey($id))->lockForUpdate()->first()?->value;
                    $previous = json_decode($value ?? '', true);
                    if (is_array($previous)) {
                        $source = LandingMedia::gallerySource($previous);
                        if ($source !== LandingMedia::gallerySource($item)) {
                            $obsoleteMedia[] = $source;
                        }
                        $poster = LandingMedia::uploadedPoster($previous);
                        if ($poster !== null && $poster !== ($item['poster'] ?? null)) {
                            $obsoletePosters[] = $poster;
                        }
                    }
                    LandingMedia::saveItem($id, $item);
                }
            }

            return [$obsoleteMedia, $obsoletePosters];
        });

        $anchor = 'landing-media-order';
        $slotInputs = $data['landing_source'] ?? $data['landing_reset'] ?? [];
        if (count($gallery) === 1) {
            $anchor = 'landing-media-row-gallery-'.array_key_first($gallery);
        } elseif ($gallery === [] && count($slotInputs) === 1) {
            $anchor = 'landing-media-row-slot-'.array_key_first($slotInputs);
        }
        $redirect = redirect()->to(route('admin.settings.landing-media.edit').'#'.$anchor);
        if (! $this->deleteUnusedLandingUploads($request, $obsoleteMedia, $obsoletePosters)) {
            return $redirect->with('error', 'رسانه‌ها ذخیره شدند، اما پاک کردن یک یا چند فایل قبلی ممکن نبود.');
        }

        return $redirect->with('success', 'رسانه‌های صفحهٔ اصلی ذخیره شدند.');
    }

    private function galleryPoster(array $row, array $saved, ?string $source): array
    {
        if (isset($row['poster_clear'])) {
            return ['poster' => null, 'poster_uploaded' => false] + LandingMedia::posterLayout([], []);
        }

        $poster = $saved['poster'] ?? null;
        $uploaded = LandingMedia::uploadedPoster($saved) !== null;
        if (isset($row['poster_file'])) {
            $poster = $this->storeLandingUpload($row['poster_file'], 'poster');
            $uploaded = true;
        } elseif ($source !== null && $source !== $poster) {
            $poster = $source;
            $uploaded = false;
        }

        return ['poster' => $poster, 'poster_uploaded' => $uploaded] + LandingMedia::posterLayout($row, $saved);
    }

    private function landingPosterFileRules(): array
    {
        $rules = ['file', 'mimetypes:'.LandingMedia::MIME_TYPES['image']];
        $maxKb = UploadLimit::maxKb();
        if ($maxKb !== null) {
            $rules[] = 'max:'.$maxKb;
        }

        return $rules;
    }

    public function updateLandingPortraitPoster(Request $request, string $slide): RedirectResponse
    {
        $slides = LandingMedia::slides(LandingMedia::slots());
        abort_unless(isset(LandingMedia::portraitPosterSlides(LandingMedia::layout($slides)['portrait'])[$slide]), 404);

        $poster = null;
        if ($request->isMethod('PUT')) {
            $field = 'portrait_poster_file.'.$slide;
            $request->validate([$field => ['required', ...$this->landingPosterFileRules()]], [], [$field => 'فایل تصویر بندانگشتی']);
            $poster = $this->storeLandingUpload($request->file($field), 'poster');
        }

        try {
            $previous = DB::transaction(fn (): ?string => $this->replaceLandingPortraitPoster($slide, $poster));
        } catch (Throwable $exception) {
            if ($poster !== null) {
                File::delete(public_path(ltrim($poster, '/')));
            }

            throw $exception;
        }

        $redirect = redirect()->to(route('admin.settings.landing-media.edit').'#landing-media-row-'.$slide);
        if (! $this->deleteUnusedLandingUploads($request, [], [$previous])) {
            return $redirect->with('error', 'تغییرات ذخیره شد، اما پاک کردن تصویر بندانگشتی قبلی ممکن نبود.');
        }

        return $redirect->with('success', $poster === null ? 'تصویر بندانگشتی حذف شد.' : 'تصویر بندانگشتی ذخیره شد.');
    }

    private function replaceLandingPortraitPoster(string $slide, ?string $poster = null): ?string
    {
        $key = LandingMedia::portraitPosterKey($slide);
        $record = Setting::query()->where('key', $key)->lockForUpdate()->first();
        $previous = $record?->value;
        if ($poster === null) {
            $record?->delete();
        } else {
            Setting::put($key, $poster);
        }

        return $previous;
    }

    public function deleteLandingSlot(Request $request, string $slot): RedirectResponse
    {
        [$source, $poster] = DB::transaction(function () use ($slot): array {
            $source = Setting::query()->where('key', LandingMedia::key($slot))->lockForUpdate()->first()?->value;
            Setting::put(LandingMedia::key($slot), null);
            Setting::put(LandingMedia::hiddenKey($slot), '1');
            Setting::put(LandingMedia::altKey($slot), null);
            Setting::put(LandingMedia::portraitVideoKey($slot), null);

            return [$source, $this->replaceLandingPortraitPoster('slot-'.$slot)];
        });

        return $this->finishLandingMediaDeletion($request, $source, $poster);
    }

    public function deleteLandingGalleryItem(Request $request, string $item): RedirectResponse
    {
        [$media, $poster] = DB::transaction(function () use ($item): array {
            LandingMedia::importLegacyGallery();
            $record = Setting::query()->where('key', LandingMedia::itemKey($item))->lockForUpdate()->firstOrFail();
            $media = json_decode($record->value, true, flags: JSON_THROW_ON_ERROR);
            $record->delete();

            return [$media, $this->replaceLandingPortraitPoster('gallery-'.$item)];
        });

        return $this->finishLandingMediaDeletion($request, LandingMedia::gallerySource($media), LandingMedia::uploadedPoster($media), $poster);
    }

    private function finishLandingMediaDeletion(Request $request, ?string $source, ?string ...$posters): RedirectResponse
    {
        $redirect = redirect()->to(route('admin.settings.landing-media.edit').'#landing-media-order');
        if (! $this->deleteUnusedLandingUploads($request, [$source], $posters)) {
            return $redirect->with('error', 'رسانه از صفحهٔ اصلی حذف شد، اما پاک کردن فایل از سرور ممکن نبود.');
        }

        return $redirect->with('success', 'رسانه از صفحهٔ اصلی حذف شد.');
    }

    private function deleteUnusedLandingUploads(Request $request, array $sources, array $posters): bool
    {
        $pathKey = static fn (string $path): string => PHP_OS_FAMILY === 'Windows' ? strtolower($path) : $path;
        $paths = [];
        foreach ([[$sources, false], [$posters, true]] as [$files, $isPoster]) {
            foreach ($files as $source) {
                $path = $this->landingUploadPath($request, $source ?? '', $isPoster);
                if ($path !== null) {
                    $paths[$pathKey($path)] = $path;
                }
            }
        }
        if ($paths === []) {
            return true;
        }

        $gallery = LandingMedia::gallery();
        $references = array_merge(
            array_column(LandingMedia::slots(), 'url'),
            array_map(LandingMedia::gallerySource(...), $gallery),
            array_column($gallery, 'poster'),
            LandingMedia::portraitPosters(),
        );
        foreach ($references as $reference) {
            if (is_string($reference)) {
                unset($paths[$pathKey(LandingMedia::localLandingMediaPath($reference, $request->root()))]);
            }
        }

        $public = realpath(public_path());
        $cleaned = true;
        foreach ($paths as $path) {
            $target = public_path(ltrim($path, '/'));
            $file = realpath($target);
            if ($file !== false && $public !== false && str_starts_with($file, $public.DIRECTORY_SEPARATOR)
                && File::isFile($file) && ! File::delete($target)) {
                $cleaned = false;
            }
        }

        return $cleaned;
    }

    private function landingUploadPath(Request $request, string $source, bool $poster = false): ?string
    {
        $path = LandingMedia::localLandingMediaPath($source, $request->root());
        $pattern = $poster
            ? '~\A/images/docs/landing-poster-[a-f0-9-]{36}\.(?:jpe?g|png|webp|gif)\z~'
            : '~\A(?:/images/docs/landing-(?:catalog|product|gallery|wide)-[a-f0-9-]{36}\.(?:jpe?g|png|webp|gif)|/videos/landing-(?:video|gallery|catalog|product)-[a-f0-9-]{36}\.(?:mp4|webm))\z~';

        return preg_match($pattern, $path) ? $path : null;
    }

    private function landingSource(Request $request, string $source, string $kind, string $field, bool $allowHttp = false): string
    {
        $source = LandingMedia::normalizeSource($source);
        $site = $request->root();
        if (str_starts_with($source, $site.'/')) {
            $source = substr($source, strlen($site));
        }

        if (str_starts_with($source, '/')) {
            $path = rawurldecode($source);
            $folder = $kind === 'video' ? '/videos/' : '/images/';
            $extensions = $kind === 'video' ? ['mp4', 'webm'] : ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            if (str_starts_with($path, $folder)
                && ! str_contains($path, '\\')
                && ! preg_match('~(?:^|/)\.{1,2}(?:/|$)|//|[\x00-\x1f:?#]~', $path)
                && in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), $extensions, true)) {
                $public = realpath(public_path());
                $file = realpath(public_path(ltrim($path, '/')));
                if ($public !== false && $file !== false && str_starts_with($file, $public.DIRECTORY_SEPARATOR) && File::isFile($file)) {
                    return implode('/', array_map(rawurlencode(...), explode('/', $path)));
                }
            }
        } elseif (validator(['source' => $source], ['source' => $allowHttp ? 'url:http,https' : 'url:https'])->passes()) {
            return $source;
        }

        $protocol = $allowHttp ? 'HTTP/HTTPS' : 'HTTPS';

        throw ValidationException::withMessages([$field => 'نشانی مستقیم '.$protocol.' یا مسیر یک فایل موجود با نوع رسانهٔ درست را وارد کنید.']);
    }

    private function storeLandingUpload(UploadedFile $file, string $slot, string $kind = 'image'): string
    {
        $directory = $kind === 'video' ? 'videos' : 'images/docs';
        $filename = 'landing-'.$slot.'-'.Str::uuid().'.'.$file->extension();
        File::ensureDirectoryExists(public_path($directory));
        $file->move(public_path($directory), $filename);

        return '/'.$directory.'/'.$filename;
    }

    public function unlinkDownload(Request $request, string $download): RedirectResponse
    {
        if (! isset(self::DOWNLOADS[$download])) {
            abort(404);
        }

        $url = Setting::get($download);
        $prefix = self::DOWNLOADS[$download]['prefix'];
        $disk = Storage::disk('downloads');
        $deletedCount = 0;

        if ($url !== null && str_starts_with($url, '/downloads/')) {
            $fileName = basename((string) parse_url($url, PHP_URL_PATH));
            if ($fileName !== '' && $fileName !== '.' && $fileName !== '..' && $disk->exists($fileName)) {
                $disk->delete($fileName);
                $deletedCount++;
            }
        }

        foreach ($disk->files() as $file) {
            $name = basename($file);
            if ($this->matchesPrefix($name, $prefix)) {
                $disk->delete($file);
                $deletedCount++;
            }
        }

        Setting::put($download, null);

        $message = $deletedCount > 0
            ? 'فایل از پوشه هاست (public/downloads) پاک شد و دکمه از سایت برداشته شد.'
            : 'دکمه از سایت برداشته شد (فایلی در public/downloads وجود نداشت).';

        return redirect()
            ->route('admin.settings.edit')
            ->with('success', $message);
    }

    public function deleteDownloadFile(Request $request, string $download): RedirectResponse
    {
        if (! isset(self::DOWNLOADS[$download])) {
            abort(404);
        }

        $url = Setting::get($download);

        if ($url === null || $url === '') {
            return redirect()
                ->route('admin.settings.edit')
                ->with('error', 'فایلی برای این بخش ثبت نشده است.');
        }

        $fileName = basename((string) parse_url($url, PHP_URL_PATH));
        if ($fileName === '' || $fileName === '.' || $fileName === '..') {
            return redirect()
                ->route('admin.settings.edit')
                ->with('error', 'نام فایل در نشانی معتبر نیست.');
        }

        try {
            if (str_starts_with($url, '/downloads/')) {
                Storage::disk('downloads')->delete($fileName);
                $message = 'فایل از هاست (public/downloads) حذف شد.';
            } elseif ($this->cloudConfigured() && str_starts_with($url, $this->cloudSettings()['publicUrl'].'/')) {
                $this->cloudDisk()->delete($fileName);
                $message = 'فایل از فضای ابری آروان حذف شد.';
            } else {
                return redirect()
                    ->route('admin.settings.edit')
                    ->with('error', 'این نشانی به فضای ما تعلق ندارد؛ برای برداشتن دکمه از سایت، «حذف از سایت (هاست)» را بزنید.');
            }
        } catch (Throwable $exception) {
            return redirect()
                ->route('admin.settings.edit')
                ->with('error', 'حذف انجام نشد: '.$exception->getMessage());
        }

        return redirect()
            ->route('admin.settings.edit')
            ->with('success', $message);
    }

    private function handleCloudObjectAction(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'cloud_action' => ['required', 'in:attach,delete'],
            'cloud_file' => ['required', 'string', 'max:512'],
            'target_download' => ['nullable', 'string'],
        ]);

        if (! $this->cloudConfigured()) {
            return redirect()
                ->route('admin.settings.edit', ['scan_cloud' => 1])
                ->withFragment('arvan-bucket-files')
                ->with('error', 'تنظیمات آروان کامل نیست.');
        }

        $path = ltrim(str_replace('\\', '/', trim($data['cloud_file'])), '/');
        if ($path === '' || str_contains($path, '..')) {
            return redirect()
                ->route('admin.settings.edit', ['scan_cloud' => 1])
                ->withFragment('arvan-bucket-files')
                ->with('error', 'نام فایل نامعتبر است.');
        }

        $settings = $this->cloudSettings();
        $url = $settings['publicUrl'].'/'.$path;

        try {
            if ($data['cloud_action'] === 'attach') {
                $target = (string) ($data['target_download'] ?? '');
                if (! isset(self::DOWNLOADS[$target])) {
                    return redirect()
                        ->route('admin.settings.edit', ['scan_cloud' => 1])
                        ->withFragment('arvan-bucket-files')
                        ->with('error', 'بخش مقصد نامعتبر است.');
                }

                Setting::put($target, $url);

                return redirect()
                    ->route('admin.settings.edit', ['scan_cloud' => 1])
                    ->withFragment('arvan-bucket-files')
                    ->with('success', 'فایل «'.$path.'» به «'.self::DOWNLOADS[$target]['title'].'» متصل شد.');
            }

            $this->cloudDisk(true)->delete($path);

            return redirect()
                ->route('admin.settings.edit', ['scan_cloud' => 1])
                ->withFragment('arvan-bucket-files')
                ->with('success', 'فایل «'.$path.'» از باکت آروان حذف شد.');
        } catch (Throwable $exception) {
            return redirect()
                ->route('admin.settings.edit', ['scan_cloud' => 1])
                ->withFragment('arvan-bucket-files')
                ->with('error', 'عملیات روی باکت آروان انجام نشد: '.$exception->getMessage());
        }
    }

    /**
     * @return array{scanned: bool, items: list<array{path: string, url: string, sizeLabel: string, linkedTo: list<string>, suggestedKey: string}>, error: ?string}
     */
    private function readCloudObjectsIfRequested(Request $request): array
    {
        if (! $request->boolean('scan_cloud')) {
            return ['scanned' => false, 'items' => [], 'error' => null];
        }

        if (! $this->cloudConfigured()) {
            return ['scanned' => true, 'items' => [], 'error' => 'تنظیمات آروان کامل نیست.'];
        }

        try {
            $settings = $this->cloudSettings();
            $disk = $this->cloudDisk(true);

            $linkedByUrl = [];
            foreach (self::DOWNLOADS as $urlKey => $config) {
                $currentUrl = Setting::get($urlKey);
                if (is_string($currentUrl) && $currentUrl !== '') {
                    $linkedByUrl[$currentUrl][] = $config['title'];
                }
            }

            $entries = [];
            $driver = method_exists($disk, 'getDriver') ? $disk->getDriver() : null;

            if ($driver !== null && method_exists($driver, 'listContents')) {
                foreach ($driver->listContents('', true) as $entry) {
                    if ($entry instanceof FileAttributes) {
                        $entries[] = [
                            'path' => $entry->path(),
                            'size' => $entry->fileSize(),
                        ];
                    }
                }
            } else {
                foreach ($disk->allFiles('') as $path) {
                    $entries[] = [
                        'path' => $path,
                        'size' => $disk->size($path),
                    ];
                }
            }

            $items = [];
            foreach ($entries as $entry) {
                $path = ltrim((string) $entry['path'], '/');
                if ($path === '') {
                    continue;
                }

                $url = $settings['publicUrl'].'/'.$path;
                $size = $entry['size'];

                $items[] = [
                    'path' => $path,
                    'url' => $url,
                    'sizeLabel' => is_int($size) ? UploadLimit::label($size) : 'نامشخص',
                    'linkedTo' => $linkedByUrl[$url] ?? [],
                    'suggestedKey' => $this->guessDownloadKey($path),
                ];
            }

            return ['scanned' => true, 'items' => $items, 'error' => null];
        } catch (Throwable $exception) {
            return [
                'scanned' => true,
                'items' => [],
                'error' => 'خواندن لیست باکت آروان انجام نشد: '.$exception->getMessage(),
            ];
        }
    }

    private function guessDownloadKey(string $path): string
    {
        $name = basename($path);
        $orderedKeys = [
            'download_macos_intel_url',
            'download_macos_url',
            'download_portable_url',
            'download_windows_url',
            'download_linux_url',
        ];

        foreach ($orderedKeys as $key) {
            if (str_starts_with($name, self::DOWNLOADS[$key]['prefix'].'-')) {
                return $key;
            }
        }

        return 'download_windows_url';
    }

    private function cloudEnabled(): bool
    {
        return Setting::get(self::CLOUD_ENABLED_KEY) === '1';
    }

    private function settingOrEnv(string $key, string $envKey): mixed
    {
        $stored = Setting::get($key);

        if ($stored !== null && trim((string) $stored) !== '') {
            return $stored;
        }

        // فال‌بک به config/arvan.php (سازگار با config:cache؛ env در کد app استفاده نمیشود)
        $configKey = strtolower(str_replace('ARVAN_', '', $envKey));

        return config('arvan.'.$configKey);
    }

    private function urlRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $value = trim((string) $value);

            if ($value === '') {
                return;
            }

            if (! preg_match('#^(https?://|/)#i', $value)) {
                $fail('نشانی باید با http:// یا https:// شروع شود یا نسبی باشد، مثل /downloads/app.exe');
            }
        };
    }

    private function storeDownload(UploadedFile $upload, string $prefix): string
    {
        if (! $upload->isValid()) {
            throw new RuntimeException($upload->getErrorMessage());
        }

        $disk = Storage::disk('downloads');
        $targetDir = $disk->path('');
        File::ensureDirectoryExists($targetDir);

        $extension = strtolower($upload->getClientOriginalExtension() ?: 'bin');
        $extension = preg_replace('/[^a-z0-9]/', '', $extension) ?: 'bin';

        $fileName = $prefix.'-'.now()->format('Ymd-His').'-'.Str::lower(Str::random(6)).'.'.$extension;
        $upload->move($targetDir, $fileName);

        if (! is_file($targetDir.DIRECTORY_SEPARATOR.$fileName)) {
            throw new RuntimeException('انتقال فایل آپلودشده کامل نشد.');
        }

        $this->deleteUploadsWithPrefix($prefix, $fileName);

        return $fileName;
    }

    private function deleteUploadsWithPrefix(string $prefix, ?string $keep = null): void
    {
        $disk = Storage::disk('downloads');

        foreach ($disk->files() as $file) {
            $name = basename($file);

            if ($name !== $keep && $this->matchesPrefix($name, $prefix)) {
                $disk->delete($file);
            }
        }
    }

    private function matchesPrefix(string $fileName, string $prefix): bool
    {
        if (! str_starts_with($fileName, $prefix.'-')) {
            return false;
        }

        foreach (self::DOWNLOADS as $config) {
            $other = $config['prefix'];
            if ($other !== $prefix && str_starts_with($other, $prefix.'-') && str_starts_with($fileName, $other.'-')) {
                return false;
            }
        }

        return true;
    }

    private function cloudConfigured(): bool
    {
        $settings = $this->cloudSettings();

        return filled($settings['bucket'])
            && filled($settings['key'])
            && filled($settings['secret'])
            && filled($settings['publicUrl']);
    }

    private function storedSecret(): string
    {
        $stored = Setting::get('arvan_secret_key');

        if ($stored === null || $stored === '') {
            return trim((string) config('arvan.secret_key'));
        }

        try {
            return Crypt::decryptString($stored);
        } catch (Throwable) {
            return trim((string) $stored);
        }
    }

    /**
     * @return array{key: string, secret: string, bucket: string, region: string, endpoint: string, publicUrl: string, pathStyle: bool}
     */
    private function cloudSettings(): array
    {
        $region = trim((string) $this->settingOrEnv('arvan_region', 'ARVAN_REGION')) ?: 'ir-central1';
        $endpoint = trim((string) $this->settingOrEnv('arvan_endpoint', 'ARVAN_ENDPOINT')) ?: 'https://s3.'.$region.'.arvanstorage.ir';
        $bucket = trim((string) $this->settingOrEnv('arvan_bucket', 'ARVAN_BUCKET'));
        $pathStyle = filter_var($this->settingOrEnv('arvan_path_style', 'ARVAN_PATH_STYLE'), FILTER_VALIDATE_BOOLEAN);
        $host = (string) (parse_url($endpoint, PHP_URL_HOST) ?: 's3.'.$region.'.arvanstorage.ir');
        $publicUrl = trim((string) $this->settingOrEnv('arvan_public_url', 'ARVAN_PUBLIC_URL'));

        if ($publicUrl === '') {
            $publicUrl = $pathStyle ? $endpoint.'/'.$bucket : 'https://'.$bucket.'.'.$host;
        }

        $secret = $this->storedSecret();

        return [
            'key' => trim((string) $this->settingOrEnv('arvan_access_key', 'ARVAN_ACCESS_KEY')),
            'secret' => $secret !== '' ? $secret : trim((string) config('arvan.secret_key')),
            'bucket' => $bucket,
            'region' => $region,
            'endpoint' => $endpoint,
            'publicUrl' => rtrim($publicUrl, '/'),
            'pathStyle' => $pathStyle,
        ];
    }

    private function cloudDisk(bool $throw = false): Filesystem
    {
        $settings = $this->cloudSettings();

        return Storage::build([
            'driver' => 's3',
            'key' => $settings['key'],
            'secret' => $settings['secret'],
            'region' => $settings['region'],
            'bucket' => $settings['bucket'],
            'endpoint' => $settings['endpoint'],
            'url' => $settings['publicUrl'],
            'use_path_style_endpoint' => $settings['pathStyle'],
            'visibility' => 'public',
            'throw' => $throw,
            'report' => false,
        ]);
    }

    private function storeDownloadCloud(UploadedFile $upload, string $prefix): string
    {
        if (! $this->cloudConfigured()) {
            throw new RuntimeException('فضای ابری فعال است ولی مقادیر آروان کامل نیست؛ کلید دسترسی، کلید مخفی، نام باکت و نشانی عمومی باکت را در همین فرم پر کنید.');
        }

        if (! $upload->isValid()) {
            throw new RuntimeException($upload->getErrorMessage());
        }

        $disk = $this->cloudDisk();
        $settings = $this->cloudSettings();

        $extension = strtolower($upload->getClientOriginalExtension() ?: 'bin');
        $extension = preg_replace('/[^a-z0-9]/', '', $extension) ?: 'bin';

        $fileName = $prefix.'-'.now()->format('Ymd-His').'-'.Str::lower(Str::random(6)).'.'.$extension;

        if ($disk->putFileAs('', $upload, $fileName) === false) {
            throw new RuntimeException('آپلود به فضای ابری آروان انجام نشد. کلیدها، نام باکت و دسترسی‌ها را بررسی کنید.');
        }

        $this->deleteUploadsWithPrefixCloud($prefix, $fileName, $disk);
        $this->deleteUploadsWithPrefix($prefix);

        return $settings['publicUrl'].'/'.$fileName;
    }

    private function deleteUploadsWithPrefixCloud(string $prefix, ?string $keep = null, ?Filesystem $disk = null): void
    {
        $disk ??= $this->cloudDisk();

        foreach ($disk->files('') as $file) {
            $name = basename($file);

            if ($name !== $keep && $this->matchesPrefix($name, $prefix)) {
                $disk->delete($file);
            }
        }
    }

    private function localSize(?string $url): ?int
    {
        if ($url === null || ! str_starts_with($url, '/downloads/')) {
            return null;
        }

        $path = basename($url);
        $disk = Storage::disk('downloads');

        return $disk->exists($path) ? $disk->size($path) : null;
    }
}
