<?php

namespace App\Support;

use App\Models\Setting;

final class LandingMedia
{
    public const GALLERY_KEY = 'landing_media_gallery';
    private const ITEM_PREFIX = 'landing-gallery-item-';
    private const ORDER_KEY = 'landing_media_order';

    public const MIME_TYPES = [
        'image' => 'image/jpeg,image/png,image/webp,image/gif',
        'video' => 'video/mp4,video/webm',
    ];

    public const DEFAULT_CAPTIONS = [
        'catalog' => 'عکس اول',
        'video' => 'ویدیوی صفحه فلاتر',
        'product' => 'عکس دوم',
    ];

    public const SLOTS = [
        'catalog' => ['label' => 'تصویر فهرست محصولات', 'kind' => 'image', 'default' => '/landing/catalog.webp'],
        'video' => ['label' => 'ویدیوی نمونه', 'kind' => 'video', 'default' => '/landing/store-demo.mp4'],
        'product' => ['label' => 'تصویر جزئیات محصول', 'kind' => 'image', 'default' => '/landing/product.webp'],
    ];

    public static function key(string $slot): string
    {
        return 'landing_media_'.$slot;
    }

    public static function captionKey(string $slot): string
    {
        return self::key($slot).'_caption';
    }

    public static function linkKey(string $slot): string
    {
        return self::key($slot).'_link';
    }

    public static function hiddenKey(string $slot): string
    {
        return self::key($slot).'_hidden';
    }

    public static function slots(): array
    {
        $saved = Setting::query()->whereIn('key', [
            ...array_map(self::key(...), array_keys(self::SLOTS)),
            ...array_map(self::captionKey(...), array_keys(self::DEFAULT_CAPTIONS)),
            ...array_map(self::linkKey(...), array_keys(self::SLOTS)),
            ...array_map(self::hiddenKey(...), array_keys(self::SLOTS)),
        ])->pluck('value', 'key');
        $slots = self::SLOTS;

        foreach ($slots as $slot => $media) {
            $url = $saved->get(self::key($slot));
            $slots[$slot]['custom'] = filled($url);
            $slots[$slot]['hidden'] = $saved->get(self::hiddenKey($slot)) === '1';
            $slots[$slot]['url'] = $slots[$slot]['custom'] ? $url : $media['default'];
            $slots[$slot]['link'] = $saved->get(self::linkKey($slot));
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

        return $legacy;
    }

    public static function itemKey(string $id): string
    {
        return self::ITEM_PREFIX.$id;
    }

    public static function gallerySource(array $item): string
    {
        return $item['source_url'] ?? $item['image_url'] ?? $item['path'];
    }

    public static function saveItem(string $id, array $item): void
    {
        Setting::put(self::itemKey($id), json_encode($item, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    public static function importLegacyGallery(): void
    {
        $settings = Setting::query()->whereIn('key', [self::GALLERY_KEY, self::key('wide')])->lockForUpdate()->get()->keyBy('key');
        foreach (self::legacyGallery($settings->get(self::GALLERY_KEY)?->value, $settings->get(self::key('wide'))?->value) as $id => $item) {
            self::saveItem($id, $item);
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
            $items['wide'] = ['kind' => 'image', 'path' => $wide, 'alt' => 'نمای تکمیلی اپلیکیشن'];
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
            'slot-video' => $slots['video'] + ['alt' => 'ویدیوی نمونهٔ اپلیکیشن', 'poster' => $slots['video']['custom'] ? null : '/landing/store-demo.webp'],
            'slot-product' => $slots['product'] + ['alt' => $slots['product']['custom'] ? 'تصویر دوم از اپلیکیشن' : 'جزئیات کالا و محصولات مرتبط در اپ'],
        ];

        foreach ($gallery ?? self::gallery() as $id => $item) {
            $slides['gallery-'.$id] = [
                'kind' => $item['kind'],
                'url' => self::gallerySource($item),
                'link' => $item['link_url'] ?? null,
                'alt' => $item['alt'] ?? $item['caption'] ?? ($item['kind'] === 'video' ? 'ویدیوی اپلیکیشن' : 'تصویر تکمیلی اپلیکیشن'),
                'caption' => $item['caption'] ?? null,
                'poster' => null,
            ];
        }
        $slides['slot-catalog'] = $slots['catalog'] + ['alt' => $slots['catalog']['custom'] ? 'تصویر اول از اپلیکیشن' : 'فهرست محصولات و فیلتر دسته‌بندی در اپ'];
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
}
