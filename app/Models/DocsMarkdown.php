<?php

namespace App\Models;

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

        return $html;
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
                $headings[] = ['id' => 'sec-'.$n, 'text' => trim($text)];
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
