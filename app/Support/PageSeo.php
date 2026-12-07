<?php

namespace App\Support;

final class PageSeo
{
    public static function make(
        string $title,
        string $description,
        string $canonical,
        string $type = 'website',
        ?string $image = null,
        array $jsonLd = [],
        ?string $robots = null,
    ): array {
        return [
            'title' => $title.' | '.config('docs.name'),
            'description' => $description,
            'canonical' => $canonical,
            'robots' => $robots ?? config('docs.robots'),
            'og_type' => $type,
            'og_image' => $image ?? asset('app-icon.png'),
            'twitter_card' => $image === null ? 'summary' : 'summary_large_image',
            'jsonld' => array_map(self::encode(...), $jsonLd),
        ];
    }

    public static function imageUrl(?string $source): ?string
    {
        $source = trim($source ?? '');
        $scheme = parse_url($source, PHP_URL_SCHEME);

        if ($source === '' || ($scheme !== null && ! preg_match('#^https?://#i', $source))) {
            return null;
        }

        $source = str_starts_with($source, '//') ? request()->getScheme().':'.$source : url($source);

        return preg_match('#^https?://#i', $source) && filter_var($source, FILTER_VALIDATE_URL)
            ? $source
            : null;
    }

    private static function encode(array $node): string
    {
        return json_encode($node, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
    }
}
