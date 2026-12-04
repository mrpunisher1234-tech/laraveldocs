<?php

namespace App\Models;

use App\Support\Persian;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\Autolink\AutolinkExtension;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\Strikethrough\StrikethroughExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\Extension\TaskList\TaskListExtension;
use League\CommonMark\MarkdownConverter;

/**
 * رندر مارک‌داون مستندات با تنظیمات مشترک
 *
 * تیترهای سطح دو شناسهٔ sec-N می‌گیرند تا فهرست «در این صفحه» با همان شناسه‌ها ساخته شود
 */
class DocsMarkdown
{
    private static ?MarkdownConverter $converter = null;

    public static function render(string $markdown): string
    {
        if (self::$converter === null) {
            $environment = new Environment([
                'html_input' => 'strip',
                'allow_unsafe_links' => false,
                'max_nesting_level' => 20,
            ]);

            $environment->addExtension(new CommonMarkCoreExtension);
            $environment->addExtension(new AutolinkExtension);
            $environment->addExtension(new StrikethroughExtension);
            $environment->addExtension(new TableExtension);
            $environment->addExtension(new TaskListExtension);

            self::$converter = new MarkdownConverter($environment);
        }

        $html = (string) self::$converter->convert($markdown);

        // شناسه‌گذاری تیترهای سطح دو به ترتیب سند
        $n = 0;
        $html = preg_replace_callback('/<h2>(.*?)<\/h2>/s', function ($m) use (&$n) {
            $n++;

            return '<h2 id="sec-'.$n.'">'.$m[1].'</h2>';
        }, $html) ?? $html;

        // جدول‌ها داخل قاب اسکرول افقی برای موبایل
        $html = preg_replace('/<table>(.*?)<\/table>/s', '<div class="table-wrap"><table>$1</table></div>', $html) ?? $html;

        // لینک‌های مستقل ویدیو در یک پاراگراف به پلیر HTML5 همراه با دکمه پخش مستطیلی وسط تبدیل می‌شوند
        $hasVideo = false;
        $html = preg_replace_callback(
            '/<p>\s*<a\b[^>]*\bhref="([^"]+\.(mp4|webm|ogg|m4v)(?:\?[^"]*)?)"[^>]*>.*?<\/a>\s*<\/p>/iu',
            function ($m) use (&$hasVideo) {
                $hasVideo = true;
                $url = $m[1];
                $ext = strtolower($m[2]);
                $mime = match ($ext) {
                    'webm' => 'video/webm',
                    'ogg' => 'video/ogg',
                    default => 'video/mp4',
                };

                return '<div class="doc-video">'
                    .'<video controls preload="metadata" playsinline>'
                    .'<source src="'.$url.'" type="'.$mime.'">'
                    .'<a href="'.$url.'" target="_blank" rel="noopener">دانلود ویدیو</a>'
                    .'</video>'
                    .'<button type="button" class="doc-video-play" aria-label="پخش ویدیو">'
                    .'<svg viewBox="0 0 24 24" aria-hidden="true">'
                    .'<path d="M5.6 6c0-1.05 1.14-1.7 2.05-1.16l10.1 6c.88.52.88 1.8 0 2.32l-10.1 6c-.91.54-2.05-.11-2.05-1.16V6z"/>'
                    .'</svg>'
                    .'</button>'
                    .'</div>';
            },
            $html,
        ) ?? $html;

        // اعمال چینش متن (راست، وسط، چپ، تراز) روی بلوک‌ها بدون نیاز به باز گذاشتن HTML خام
        $html = preg_replace_callback(
            '/<(h[1-6]|p|li|blockquote)([^>]*)>\s*(?:ckal(left|right|center|justify)End ?|⟦align:(left|right|center|justify)⟧)/u',
            function ($m) {
                $tag = $m[1];
                $attrs = $m[2];
                $align = $m[3] !== '' ? $m[3] : $m[4];

                if (str_contains($attrs, 'style=')) {
                    $attrs = preg_replace('/style="([^"]*)"/', 'style="$1;text-align:'.$align.';"', $attrs, 1) ?? $attrs;
                } else {
                    $attrs .= ' style="text-align:'.$align.';"';
                }

                return '<'.$tag.$attrs.'>';
            },
            $html,
        ) ?? $html;

        // اعمال سایز فونت امن (۱۰ تا ۷۲ پیکسل)
        $html = preg_replace_callback(
            '/ckfs(\d{1,2})Start(.*?)ckfsEnd|⟦fs:(\d{1,2})px⟧(.*?)⟦\/fs⟧/su',
            function ($m) {
                $pxRaw = $m[1] !== '' ? $m[1] : $m[3];
                $inner = $m[1] !== '' ? $m[2] : $m[4];
                $px = max(10, min(72, (int) $pxRaw));

                return '<span style="font-size:'.$px.'px;">'.$inner.'</span>';
            },
            $html,
        ) ?? $html;

        // تصویرهای محتوا لینک به فایل کامل می‌شوند و ابعادشان برای جلوگیری از Layout Shift ثبت می‌شود
        $hasImage = false;
        $html = preg_replace_callback('/<img\b[^>]*>/u', function ($m) use (&$hasImage) {
            if (! preg_match('/\bsrc="([^"]+)"/', $m[0], $src)) {
                return $m[0];
            }

            $hasImage = true;
            $imgTag = $m[0];
            $srcUrl = $src[1];
            [$width, $height] = self::resolveImageDimensions($srcUrl);

            $hasExistingDims = preg_match('/\bwidth=/i', $imgTag) && preg_match('/\bheight=/i', $imgTag);
            $extraAttrs = ' decoding="async"';

            if (! $hasExistingDims && $width > 0 && $height > 0) {
                $extraAttrs = ' width="'.$width.'" height="'.$height.'" decoding="async"';
                $hasExistingDims = true;
            }

            $imgTag = preg_replace('/\s*\/?>$/', $extraAttrs.'$0', $imgTag, 1) ?? $imgTag;

            // همه تصاویر محتوا داخل قاب ۱۶:۹ نمایش داده می‌شوند (حتی وقتی ابعاد فایل معلوم است).
            $ratioAttr = ' data-no-size="1"';

            return '<a href="'.$srcUrl.'" class="doc-image"'.$ratioAttr.' target="_blank" rel="noopener">'.$imgTag.'</a>';
        }, $html) ?? $html;

        // ارقام لاتین متن فارسی با ارقام فارسی نمایش داده می‌شوند
        $html = self::persianDigitsInProse($html);

        if ($hasVideo || $hasImage) {
            $html = self::mediaStyles($hasVideo, $hasImage).$html.self::mediaScript($hasVideo, $hasImage);
        }

        return $html;
    }

    /**
     * استخراج ابعاد واقعی عکس (اول از روی نام فایل -WxH، وگرنه از فایل محلی در public/)
     *
     * @return array{0: int, 1: int}
     */
    private static function resolveImageDimensions(string $src): array
    {
        $path = (string) (parse_url($src, PHP_URL_PATH) ?? '');

        if ($path !== '' && preg_match('/-(\d{2,5})x(\d{2,5})\.[a-z0-9]+$/i', $path, $m)) {
            return [(int) $m[1], (int) $m[2]];
        }

        if ($path !== '' && str_starts_with($src, '/') && ! str_starts_with($src, '//')) {
            $fullPath = public_path(ltrim($path, '/'));
            if (is_file($fullPath)) {
                $size = @getimagesize($fullPath);
                if (is_array($size) && ($size[0] ?? 0) > 0 && ($size[1] ?? 0) > 0) {
                    return [(int) $size[0], (int) $size[1]];
                }
            }
        }

        return [0, 0];
    }

    private static function mediaStyles(bool $hasVideo, bool $hasImage): string
    {
        $css = "<style>\n";

        if ($hasVideo) {
            $css .= <<<'CSS'
.doc-video {
    position: relative;
    width: 100%;
    aspect-ratio: 16 / 9;
    margin: 22px 0;
    border-radius: 14px;
    overflow: hidden;
    background: #0d0d11;
    box-shadow: 0 12px 32px -8px rgba(0, 0, 0, 0.35), 0 0 0 1px rgba(255, 255, 255, 0.06);
    isolation: isolate;
}
.doc-video::before {
    content: "";
    position: absolute;
    inset: 0;
    background: linear-gradient(
        90deg,
        transparent 0%,
        rgba(255, 255, 255, 0.025) 30%,
        rgba(255, 255, 255, 0.07) 50%,
        rgba(255, 255, 255, 0.025) 70%,
        transparent 100%
    );
    transform: translateX(100%);
    animation: docMediaShimmerRTL 1.7s ease-in-out infinite;
    z-index: 1;
    pointer-events: none;
    transition: opacity 0.35s ease;
}
.doc-video.is-loaded::before,
.doc-video.is-playing::before {
    opacity: 0;
    animation: none;
}
.doc-video video {
    width: 100%;
    height: 100%;
    max-width: 100%;
    display: block;
    object-fit: contain;
    background: transparent;
    opacity: 0;
    transition: opacity 0.35s ease;
}
.doc-video.is-loaded video,
.doc-video.is-playing video {
    opacity: 1;
}
.doc-video-play {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 78px;
    height: 52px;
    border: 1px solid rgba(255, 255, 255, 0.22);
    border-radius: 15px;
    background: linear-gradient(145deg, #ff3131 0%, #e11d48 55%, #be123c 100%);
    color: #ffffff;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow:
        0 14px 30px -4px rgba(225, 29, 72, 0.55),
        0 6px 16px rgba(0, 0, 0, 0.5),
        inset 0 1px 1px rgba(255, 255, 255, 0.38);
    transition:
        transform 0.24s cubic-bezier(0.34, 1.56, 0.64, 1),
        box-shadow 0.24s ease,
        opacity 0.2s ease,
        filter 0.2s ease;
    z-index: 2;
    padding: 0;
    outline: none;
}
.doc-video-play:hover {
    transform: translate(-50%, -50%) scale(1.09);
    filter: brightness(1.08);
    box-shadow:
        0 18px 38px -2px rgba(244, 63, 94, 0.72),
        0 8px 20px rgba(0, 0, 0, 0.55),
        inset 0 1px 2px rgba(255, 255, 255, 0.5);
}
.doc-video-play:active {
    transform: translate(-50%, -50%) scale(0.95);
}
.doc-video-play:focus-visible {
    box-shadow:
        0 0 0 3px rgba(255, 255, 255, 0.85),
        0 14px 30px -4px rgba(225, 29, 72, 0.7);
}
.doc-video-play svg {
    width: 28px;
    height: 28px;
    display: block;
    fill: currentColor;
    filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.25));
}
.doc-video.is-playing .doc-video-play {
    opacity: 0;
    pointer-events: none;
    transform: translate(-50%, -50%) scale(0.85);
}
@media (max-width: 640px) {
    .doc-video {
        border-radius: 12px;
    }
    .doc-video-play {
        width: 66px;
        height: 44px;
        border-radius: 13px;
    }
    .doc-video-play svg {
        width: 24px;
        height: 24px;
    }
}

CSS;
        }

        if ($hasImage) {
            $css .= <<<'CSS'
.doc-image {
    position: relative;
    display: inline-block;
    max-width: 100%;
    border: 1px solid var(--border-important, #27272a);
    border-radius: var(--radius, 8px);
    overflow: hidden;
    vertical-align: middle;
    background: rgba(148, 163, 184, 0.14);
}
.doc-image[data-no-size="1"] {
    display: block;
    width: 100%;
    aspect-ratio: 16 / 9;
}
.doc-image::before {
    content: "";
    position: absolute;
    inset: 0;
    background: linear-gradient(
        90deg,
        transparent 0%,
        rgba(255, 255, 255, 0.12) 30%,
        rgba(255, 255, 255, 0.32) 50%,
        rgba(255, 255, 255, 0.12) 70%,
        transparent 100%
    );
    transform: translateX(100%);
    animation: docMediaShimmerRTL 1.7s ease-in-out infinite;
    pointer-events: none;
    z-index: 1;
}
.doc-image.is-loaded {
    background: transparent;
}
.doc-image.is-loaded::before {
    opacity: 0;
    animation: none;
}
.doc-image img {
    display: block;
    max-width: 100%;
    height: auto;
    position: relative;
    z-index: 2;
    border: 0;
    border-radius: 0;
    opacity: 0;
    transition: opacity 0.35s ease;
    animation: docImageReveal 0.01s linear 5s forwards;
}
.doc-image.is-loaded img {
    opacity: 1;
    animation: none;
}
.doc-image[data-no-size="1"] img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

CSS;
        }

        $css .= <<<'CSS'
@keyframes docMediaShimmerRTL {
    0% {
        transform: translateX(100%);
    }
    100% {
        transform: translateX(-100%);
    }
}
@keyframes docImageReveal {
    to {
        opacity: 1;
    }
}
</style>
CSS;

        return $css;
    }

    private static function mediaScript(bool $hasVideo, bool $hasImage): string
    {
        $js = "<script>\n(function () {\n";

        if ($hasVideo) {
            $js .= <<<'JS'
    document.querySelectorAll('.doc-video').forEach(function (wrap) {
        if (wrap.dataset.videoReady) return;
        wrap.dataset.videoReady = '1';
        var video = wrap.querySelector('video');
        var btn = wrap.querySelector('.doc-video-play');
        if (!video || !btn) return;

        function markLoaded() {
            wrap.classList.add('is-loaded');
        }

        if (video.readyState >= 1) {
            markLoaded();
        } else {
            video.addEventListener('loadedmetadata', markLoaded, { once: true });
            video.addEventListener('loadeddata', markLoaded, { once: true });
            video.addEventListener('error', markLoaded, { once: true });
        }

        btn.addEventListener('click', function () {
            video.play();
        });

        video.addEventListener('play', function () {
            wrap.classList.add('is-playing', 'is-loaded');
        });

        video.addEventListener('pause', function () {
            if (!video.seeking) {
                wrap.classList.remove('is-playing');
            }
        });

        video.addEventListener('ended', function () {
            wrap.classList.remove('is-playing');
        });
    });

JS;
        }

        if ($hasImage) {
            $js .= <<<'JS'
    document.querySelectorAll('.doc-image').forEach(function (wrap) {
        if (wrap.dataset.imageReady) return;
        wrap.dataset.imageReady = '1';
        var img = wrap.querySelector('img');
        if (!img) return;

        function markImageLoaded() {
            wrap.classList.add('is-loaded');
        }

        if (img.complete && img.naturalWidth > 0) {
            markImageLoaded();
        } else {
            img.addEventListener('load', markImageLoaded, { once: true });
            img.addEventListener('error', markImageLoaded, { once: true });
        }
    });

JS;
        }

        $js .= "})();\n</script>";

        return $js;
    }

    /**
     * ارقام لاتین را فقط در متن ساده فارسی می‌کند
     */
    private static function persianDigitsInProse(string $html): string
    {
        return (string) preg_replace_callback(
            '/<pre\b[^>]*>.*?<\/pre>|<code\b[^>]*>.*?<\/code>|&#\d+;|<[^>]*>|[^<]+/s',
            function ($m) {
                if ($m[0][0] === '<') {
                    return $m[0];
                }

                if (str_starts_with($m[0], '&#')) {
                    return $m[0];
                }

                return Persian::digits($m[0]);
            },
            $html,
        );
    }

    /**
     * فهرست تیترهای سطح دو، هم‌ترتیب با شناسه‌های رندر
     *
     * @return array<int, array{id: string, text: string}>
     */
    public static function extractHeadings(string $markdown): array
    {
        $headings = [];
        $n = 0;

        $insideCode = false;

        foreach (preg_split('/\r\n|\r|\n/', $markdown) ?: [] as $line) {
            if (preg_match('/^\s*(```|~~~)/', $line)) {
                $insideCode = ! $insideCode;

                continue;
            }

            if ($insideCode) {
                continue;
            }

            if (preg_match('/^##\s+(.+?)\s*$/', $line, $m)) {
                $n++;
                $text = trim($m[1]);
                $text = preg_replace('/ckal(?:left|right|center|justify)End ?|ckfs\d{1,2}Start|ckfsEnd|⟦align:(?:left|right|center|justify)⟧|⟦\/?fs(?::\d{1,2}px)?⟧/u', '', $text) ?? $text;
                $text = preg_replace('/\[([^\]]+)]\([^)]+\)/', '$1', $text) ?? $text;
                $text = preg_replace('/`([^`]*)`/', '$1', $text) ?? $text;
                $text = preg_replace('/[*_~]/', '', $text) ?? $text;
                $headings[] = ['id' => 'sec-'.$n, 'text' => Persian::digits(trim($text))];
            }
        }

        return $headings;
    }

    /**
     * تبدیل عنوان فارسی به اسلاگ قابل استفاده در نشانی
     */
    public static function makeSlug(string $title): string
    {
        $slug = mb_strtolower(trim($title), 'UTF-8');
        $slug = preg_replace('/[\s\x{200c}]+/u', '-', $slug) ?? $slug;
        $slug = preg_replace('/[^\p{L}\p{Nd}\-]+/u', '', $slug) ?? $slug;
        $slug = trim($slug, '-');
        $slug = preg_replace('/-{2,}/', '-', $slug) ?? $slug;

        if ($slug === '') {
            $slug = 'page-'.substr(md5($title.microtime()), 0, 6);
        }

        return $slug;
    }
}