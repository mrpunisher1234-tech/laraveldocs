<?php

namespace App\Support;

use App\Models\Setting;

final class LandingMedia
{
    public const GALLERY_KEY = 'landing_media_gallery';
    private const ITEM_PREFIX = 'landing-gallery-item-';
    private const ORDER_KEY = 'landing_media_order';
    private const PORTRAIT_POSTER_PREFIX = 'landing-portrait-poster-';
    private const PORTRAIT_POSTER_LIMIT = 3;
    private const STAGE_VIDEO_RATIO = 1.912;
    private const SAMPLE_VIDEO_RATIO = 406 / 704;
    private const PORTRAIT_VIDEO_RATIO = 9 / 16;

    public const MIME_TYPES = [
        'image' => 'image/jpeg,image/png,image/webp,image/gif',
        'video' => 'video/mp4,video/webm',
    ];

    public const POSTER_SIDES = ['top', 'right', 'bottom', 'left'];
    public const STAGE_POSTER_SIZES = '(max-width: 640px) calc(100vw - 54px), 984px';

    public const DEFAULT_CAPTIONS = [
        'catalog' => 'عکس اول',
        'video' => 'ویدیوی صفحه فلاتر',
        'product' => 'عکس دوم',
    ];

    public const SLOTS = [
        'catalog' => ['label' => 'تصویر فهرست محصولات', 'kind' => 'image', 'default' => '/images/docs/catalog.webp'],
        'video' => ['label' => 'ویدیوی نمونه', 'kind' => 'video', 'default' => '/videos/store-demo.mp4'],
        'product' => ['label' => 'تصویر جزئیات محصول', 'kind' => 'image', 'default' => '/images/docs/product.webp'],
    ];

    private const LEGACY_SAMPLES = [
        '/landing/catalog.webp' => self::SLOTS['catalog']['default'],
        '/landing/store-demo.mp4' => self::SLOTS['video']['default'],
        '/landing/product.webp' => self::SLOTS['product']['default'],
    ];

    private const DEFAULT_ALT = [
        'catalog' => 'صفحهٔ دسته‌بندی اپ فروشگاهی نیتیو با فهرست کالاها، قیمت‌ها و فیلتر موجودی',
        'video' => 'ویدیوی مرور محصولات و ناوبری در اپ فروشگاهی نیتیو ووکامرس',
        'product' => 'صفحهٔ جزئیات اسپیکر در اپ فروشگاهی نیتیو با محصولات مرتبط و دکمهٔ افزودن به سبد خرید',
    ];

    public static function key(string $slot): string
    {
        return 'landing_media_'.$slot;
    }

    public static function captionKey(string $slot): string
    {
        return self::key($slot).'_caption';
    }

    public static function altKey(string $slot): string
    {
        return self::key($slot).'_alt';
    }

    public static function linkKey(string $slot): string
    {
        return self::key($slot).'_link';
    }

    public static function hiddenKey(string $slot): string
    {
        return self::key($slot).'_hidden';
    }

    public static function portraitVideoKey(string $slot): string
    {
        return self::key($slot).'_portrait_video';
    }

    public static function slots(): array
    {
        $saved = Setting::query()->whereIn('key', [
            ...array_map(self::key(...), array_keys(self::SLOTS)),
            ...array_map(self::captionKey(...), array_keys(self::DEFAULT_CAPTIONS)),
            ...array_map(self::altKey(...), array_keys(self::SLOTS)),
            ...array_map(self::linkKey(...), array_keys(self::SLOTS)),
            ...array_map(self::hiddenKey(...), array_keys(self::SLOTS)),
            ...array_map(self::portraitVideoKey(...), array_keys(self::SLOTS)),
        ])->pluck('value', 'key');
        $slots = self::SLOTS;

        foreach ($slots as $slot => $media) {
            $url = $saved->get(self::key($slot));
            $slots[$slot]['custom'] = filled($url);
            $slots[$slot]['hidden'] = $saved->get(self::hiddenKey($slot)) === '1';
            $slots[$slot]['portrait_video'] = filled($url) && $saved->get(self::portraitVideoKey($slot)) === '1';
            if ($slots[$slot]['portrait_video']) {
                $slots[$slot]['kind'] = 'video';
            }
            $slots[$slot]['url'] = $slots[$slot]['custom'] ? self::normalizeSource($url) : $media['default'];
            $slots[$slot]['link'] = $saved->get(self::linkKey($slot));
            $slots[$slot]['alt_override'] = $saved->get(self::altKey($slot));
            if (isset(self::DEFAULT_CAPTIONS[$slot])) {
                $slots[$slot]['caption_default'] = self::DEFAULT_CAPTIONS[$slot];
                $slots[$slot]['caption_override'] = $saved->get(self::captionKey($slot));
                $slots[$slot]['caption'] = $slots[$slot]['caption_override'] ?? self::DEFAULT_CAPTIONS[$slot];
            }
        }

        return $slots;
    }

    public static function gallery(): array
    {
        $legacy = self::legacyGallery(Setting::get(self::GALLERY_KEY), Setting::get(self::key('wide')));
        $items = Setting::query()->where('key', 'like', self::ITEM_PREFIX.'%')->orderBy('id')->pluck('value', 'key');

        foreach ($items as $key => $value) {
            $item = json_decode($value ?? '', true);
            if (is_array($item)) {
                $legacy[substr($key, strlen(self::ITEM_PREFIX))] = $item;
            }
        }

        return array_map(function (array $item): array {
            if (is_string($item['poster'] ?? null)) {
                $item['poster'] = self::normalizeSource($item['poster']);
            }

            return $item;
        }, $legacy);
    }

    public static function itemKey(string $id): string
    {
        return self::ITEM_PREFIX.$id;
    }

    public static function gallerySource(array $item): string
    {
        return self::normalizeSource($item['source_url'] ?? $item['image_url'] ?? $item['path']);
    }

    public static function localLandingMediaPath(string $source, ?string $siteRoot = null): string
    {
        $source = self::relativeLocalSource($source, $siteRoot);
        $path = rawurldecode(substr($source, 0, strcspn($source, '?#')));

        return self::LEGACY_SAMPLES[$path] ?? $path;
    }

    public static function normalizeSource(string $source): string
    {
        $relative = self::relativeLocalSource($source);
        $suffix = strcspn($relative, '?#');
        $replacement = self::LEGACY_SAMPLES[rawurldecode(substr($relative, 0, $suffix))] ?? null;

        return $replacement === null ? $source : $replacement.substr($relative, $suffix);
    }

    private static function relativeLocalSource(string $source, ?string $siteRoot = null): string
    {
        if (! str_starts_with($source, '/')) {
            foreach ([$siteRoot ?? request()->root(), rtrim(asset(''), '/'), rtrim((string) config('app.url'), '/')] as $root) {
                if ($root !== '' && str_starts_with($source, $root.'/')) {
                    return substr($source, strlen($root));
                }
            }
        }

        return $source;
    }

    public static function uploadedPoster(array $item): ?string
    {
        return ($item['kind'] ?? null) === 'video' && ($item['poster_uploaded'] ?? false) === true
            ? ($item['poster'] ?? null)
            : null;
    }

    public static function portraitPosterKey(string $id): string
    {
        return self::PORTRAIT_POSTER_PREFIX.$id;
    }

    public static function portraitPosters(?array $ids = null): array
    {
        return Setting::query()->where('key', 'like', self::PORTRAIT_POSTER_PREFIX.'%')
            ->when($ids !== null, fn ($query) => $query->whereIn('key', array_map(self::portraitPosterKey(...), $ids)))
            ->whereNotNull('value')->pluck('value', 'key')
            ->mapWithKeys(fn (string $poster, string $key) => [substr($key, strlen(self::PORTRAIT_POSTER_PREFIX)) => $poster])->all();
    }

    public static function portraitPosterSlides(array $portraitSlides): array
    {
        return array_slice($portraitSlides, 0, self::PORTRAIT_POSTER_LIMIT, true);
    }

    public static function posterLayout(array $input, array $saved): array
    {
        $layout = [];
        foreach (['poster_width', 'poster_height'] as $field) {
            $layout[$field] = self::posterPixels($input, $field, $saved[$field] ?? null);
        }
        foreach (['poster_padding', 'poster_margin'] as $field) {
            foreach (self::POSTER_SIDES as $side) {
                $layout[$field][$side] = self::posterPixels($input, $field.'_'.$side, $saved[$field][$side] ?? null);
            }
        }

        return $layout;
    }

    private static function posterPixels(array $input, string $field, mixed $saved): ?int
    {
        $value = array_key_exists($field, $input) ? $input[$field] : $saved;

        return $value === null ? null : (int) $value;
    }

    public static function saveItem(string $id, array $item): void
    {
        Setting::put(self::itemKey($id), json_encode($item, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    public static function importLegacyGallery(): void
    {
        $settings = Setting::query()->whereIn('key', [self::GALLERY_KEY, self::key('wide')])->lockForUpdate()->get()->keyBy('key');
        foreach (self::legacyGallery($settings->get(self::GALLERY_KEY)?->value, $settings->get(self::key('wide'))?->value) as $id => $item) {
            Setting::query()->firstOrCreate(
                ['key' => self::itemKey($id)],
                ['value' => json_encode($item, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)],
            );
        }
        foreach ($settings as $setting) {
            if ($setting->value !== null) {
                $setting->update(['value' => null]);
            }
        }
    }

    private static function legacyGallery(?string $json, ?string $wide): array
    {
        $items = json_decode($json ?? '', true);
        $items = is_array($items) ? $items : [];
        foreach ($items as $id => $item) {
            $items[$id] = $item + ['kind' => 'image'];
        }
        if (filled($wide)) {
            $items['wide'] = ['kind' => 'image', 'path' => $wide];
        }

        return $items;
    }

    public static function saveOrder(array $order): void
    {
        Setting::put(self::ORDER_KEY, json_encode($order, JSON_THROW_ON_ERROR));
    }

    public static function slides(array $slots, ?array $gallery = null): array
    {
        $slides = [
            'slot-video' => self::slotSlide('video', $slots['video']) + ['poster' => null],
            'slot-product' => self::slotSlide('product', $slots['product']),
        ];

        $galleryNumber = 0;
        foreach ($gallery ?? self::gallery() as $id => $item) {
            $source = self::gallerySource($item);
            $number = Persian::digits(++$galleryNumber);
            $kind = $item['kind'];
            $fallback = match (true) {
                $id === 'wide' => 'نمای عریض از گالری نمونهٔ اپلیکیشن',
                $kind === 'video' => 'ویدیوی شمارهٔ '.$number.' از گالری نمونهٔ اپلیکیشن',
                default => 'تصویر شمارهٔ '.$number.' از گالری نمونهٔ اپلیکیشن',
            };

            $slides['gallery-'.$id] = [
                'kind' => $kind,
                'portrait_video' => $kind === 'video' && ($item['portrait_video'] ?? false),
                'url' => $source,
                'link' => $item['link_url'] ?? null,
                'alt' => self::firstText($item['alt'] ?? null, $item['caption'] ?? null, self::defaultAlt($source)) ?? $fallback,
                'caption' => $item['caption'] ?? null,
                'poster' => null,
            ];
        }
        $slides['slot-catalog'] = self::slotSlide('catalog', $slots['catalog']);
        $slides = array_filter($slides, fn (array $slide) => ! ($slide['hidden'] ?? false));

        $saved = json_decode(Setting::get(self::ORDER_KEY, '[]'), true);
        $ordered = [];
        foreach (is_array($saved) ? $saved : [] as $id) {
            if (is_string($id) && isset($slides[$id])) {
                $ordered[$id] = $slides[$id];
            }
        }

        return $ordered + $slides;
    }

    public static function layout(array $slides): array
    {
        $ratios = $stage = $portrait = $portraitImages = [];
        foreach ($slides as $id => $slide) {
            $path = self::localLandingMediaPath($slide['url']);
            $isImage = $slide['kind'] === 'image';
            $ratios[$id] = match (true) {
                $isImage => self::localPreviewRatio($path),
                $slide['portrait_video'] => self::PORTRAIT_VIDEO_RATIO,
                $path === self::SLOTS['video']['default'] => self::SAMPLE_VIDEO_RATIO,
                default => self::STAGE_VIDEO_RATIO,
            };
            if ($isImage && str_starts_with($path, '/images/docs/')) {
                $portraitImages[$id] = true;
            }
            if (isset($portraitImages[$id]) || ($ratios[$id] !== null && $ratios[$id] < 1)) {
                $portrait[$id] = $slide;
            } else {
                $stage[$id] = $slide;
            }
        }

        return compact('ratios', 'stage', 'portrait', 'portraitImages');
    }

    public static function stagePosterSrcset(string $source): ?string
    {
        if (! preg_match('~\A(/images/docs/landing-poster-[a-f0-9-]{36})\.(?:jpe?g|png|webp)\z~', $source, $match)) {
            return null;
        }

        $small = $match[1].'-640.webp';
        if (! is_file(public_path(ltrim($small, '/')))) {
            return null;
        }

        $width = @getimagesize(public_path(ltrim($source, '/')))[0] ?? 0;

        return $width > 640 ? asset($small).' 640w, '.asset($source).' '.$width.'w' : null;
    }

    private static function localPreviewRatio(string $path): ?float
    {
        if (! str_starts_with($path, '/images/') || str_contains($path, "\0")) {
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

    private static function slotSlide(string $slot, array $media): array
    {
        $alt = $media['custom']
            ? self::firstText($media['alt_override'] ?? null, $media['caption_override'] ?? null, self::defaultAlt($media['url']))
                ?? $media['label'].' در گالری نمونهٔ اپلیکیشن'
            : self::DEFAULT_ALT[$slot];

        return $media + ['alt' => $alt];
    }

    private static function defaultAlt(string $source): ?string
    {
        $path = strtok($source, '?#');

        foreach (self::SLOTS as $slot => $media) {
            if ($path === $media['default'] || $path === asset($media['default'])) {
                return self::DEFAULT_ALT[$slot];
            }
        }

        return null;
    }

    private static function firstText(mixed ...$values): ?string
    {
        foreach ($values as $value) {
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }

        return null;
    }
}
