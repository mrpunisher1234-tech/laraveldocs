<?php

namespace App\Models;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\Autolink\AutolinkExtension;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\Strikethrough\StrikethroughExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\Extension\TaskList\TaskListExtension;
use App\Support\Persian;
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

        // تصویرهای محتوا لینک به فایل کامل میشوند؛ اسکریپت همین لینک را به لایت‌باکس ارتقا میدهد
        // و بدون جاوااسکریپت هم کلیک روی تصویر، فایل اصلی را در تب تازه باز میکند.
        $html = preg_replace_callback('/<img\b[^>]*>/u', function ($m) {
            if (! preg_match('/\bsrc="([^"]+)"/', $m[0], $src)) {
                return $m[0];
            }

            return '<a href="'.$src[1].'" class="doc-image" target="_blank" rel="noopener">'.$m[0].'</a>';
        }, $html) ?? $html;

        // ارقام لاتین متن فارسی با ارقام فارسی نمایش داده میشوند؛ کد، مسیرها و
        // مشخصههای تگها دستنخورده میمانند (شمارهٔ فهرست ترتیبی هم در CSS فارسی است).
        $html = self::persianDigitsInProse($html);

        return $html;
    }

    /**
     * ارقام لاتین را فقط در متن ساده فارسی میکند
     *
     * بلوکهای کد (pre)، کد درون‌خطی (code)، نهادهای HTML مثل &#039; و خود تگها
     * (نشانیها و مشخصهها) دستنخورده میمانند تا مسیرها و کدها خراب نشوند.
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
