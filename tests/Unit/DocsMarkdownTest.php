<?php

namespace Tests\Unit;

use App\Models\DocsMarkdown;
use App\Support\Persian;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocsMarkdownTest extends TestCase
{
    public function test_markdown_adds_matching_heading_ids_and_strips_raw_html(): void
    {
        $html = DocsMarkdown::render("## بخش اول\n\nمتن\n\n## بخش دوم\n\n<script>alert('x')</script>");

        $this->assertStringContainsString('<h2 id="sec-1">بخش اول</h2>', $html);
        $this->assertStringContainsString('<h2 id="sec-2">بخش دوم</h2>', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }

    public function test_toc_ignores_headings_inside_code_fences(): void
    {
        $markdown = "## عنوان واقعی\n\n```md\n## نمونه کد\n```\n\n### عنوان فرعی";

        $this->assertSame([
            ['id' => 'sec-1', 'text' => 'عنوان واقعی'],
        ], DocsMarkdown::extractHeadings($markdown));
    }

    public function test_unsafe_links_are_not_rendered(): void
    {
        $html = DocsMarkdown::render('[کلیک](javascript:alert(1))');

        $this->assertStringNotContainsString('javascript:', $html);
    }

    public function test_tables_and_plain_images_keep_their_safe_layout(): void
    {
        $html = DocsMarkdown::render("| ستون | مقدار |\n|---|---|\n| الف | ۲ |\n\n![نمودار](/images/chart.png)");

        $this->assertStringContainsString('<div class="table-wrap"><table>', $html);
        $this->assertStringContainsString('class="doc-image"', $html);
        $this->assertStringContainsString('data-media-frame', $html);
        $this->assertStringContainsString('target="_blank"', $html);
        $this->assertStringContainsString('rel="noopener"', $html);
        $this->assertSame(1, substr_count($html, '<a href="/images/chart.png"'));
    }

    public function test_code_and_urls_keep_latin_digits(): void
    {
        $html = DocsMarkdown::render("متن 123\n\n`code 123`\n\n[لینک 123](https://example.com/a123)");

        $this->assertStringContainsString('متن ۱۲۳', $html);
        $this->assertStringContainsString('<code>code 123</code>', $html);
        $this->assertStringContainsString('https://example.com/a123', $html);
    }

    public function test_moved_local_videos_use_the_new_path_only_if_the_original_is_missing(): void
    {
        $publicPath = public_path();
        $disk = Storage::fake('public');
        $filename = '20261129-171600-abc123.mp4';
        $original = '/videos/'.$filename.'?v=1';
        $moved = '/videos/web/'.$filename.'?v=1';
        $markdown = '[ویدیو]('.$original.')';
        $disk->put('videos/web/'.$filename, 'moved video');

        $this->app->usePublicPath($disk->path(''));
        try {
            $html = DocsMarkdown::render($markdown);
            $this->assertStringContainsString('src="'.$moved.'"', $html);
            $this->assertStringContainsString('href="'.$moved.'" target="_blank"', $html);

            $disk->put('videos/'.$filename, 'existing video');
            $this->assertStringContainsString('src="'.$original.'"', DocsMarkdown::render($markdown));
        } finally {
            $this->app->usePublicPath($publicPath);
        }
    }

    public function test_dangerous_raw_html_is_removed(): void
    {
        $html = DocsMarkdown::render("<img src=x onerror=alert(1)>\n\n<iframe src=\"https://example.com\"></iframe>\n\n<script>alert('x')</script>");

        $this->assertStringNotContainsString('onerror', $html);
        $this->assertStringNotContainsString('<iframe', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }

    public function test_slug_supports_latin_and_persian_titles(): void
    {
        $this->assertSame('hello-world', DocsMarkdown::makeSlug('Hello World'));
        $this->assertSame('صفحه-آزمایشی', DocsMarkdown::makeSlug('صفحه آزمایشی'));
    }

    public function test_numbers_can_be_displayed_with_persian_digits(): void
    {
        $this->assertSame('۱۲۳ صفحه | ۲۰۲۶/۱۱/۲۶', Persian::digits('123 صفحه | 2026/11/26'));
    }
}
