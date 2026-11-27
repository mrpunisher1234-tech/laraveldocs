<?php

namespace Tests\Unit;

use App\Models\DocsMarkdown;
use App\Support\Persian;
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
