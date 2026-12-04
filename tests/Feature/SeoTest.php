<?php

namespace Tests\Feature;

use App\Models\DocGroup;
use App\Models\DocPage;
use Database\Seeders\DocsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DocsSeeder::class);
    }

    public function test_robots_txt_blocks_admin_login_search_and_points_to_sitemap(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertOk();
        $this->assertStringContainsString('Disallow: /admin', $response->getContent());
        $this->assertStringContainsString('Disallow: /admin/', $response->getContent());
        $this->assertStringContainsString('Disallow: /login', $response->getContent());
        $this->assertStringContainsString('Disallow: /search', $response->getContent());
        $this->assertStringContainsString('Disallow: /api/', $response->getContent());
        $this->assertStringContainsString('Sitemap: '.route('sitemap'), $response->getContent());
    }

    public function test_sitemap_lists_home_and_all_published_pages(): void
    {
        $pages = DocPage::query()->published()->with('group')->orderBy('sort_order')->get();

        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $this->assertStringContainsString('xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"', $response->getContent());

        foreach ($pages as $page) {
            $response->assertSee(route('docs.page', ['group' => $page->group->slug, 'page' => $page->slug]), false);
        }

        $response->assertSee(route('changelog.index'), false);
    }

    public function test_sitemap_ignores_unpublished_pages(): void
    {
        DocPage::query()->where('slug', 'introduction')->update(['is_published' => false]);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertDontSee('/docs/start/introduction', false);
    }

    public function test_search_page_is_noindex_nofollow(): void
    {
        $this->get('/search?q=test')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_doc_pages_are_index_follow(): void
    {
        $this->get(route('docs.page', ['group' => 'start', 'page' => 'introduction']))
            ->assertOk()
            ->assertSee('<meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">', false);
    }

    public function test_doc_pages_render_tech_article_and_breadcrumb_json_ld(): void
    {
        $page = route('docs.page', ['group' => 'start', 'page' => 'introduction']);

        $response = $this->get($page);

        $response->assertOk();
        $this->assertStringContainsString('"@type":"TechArticle"', $response->getContent());
        $this->assertStringContainsString('"@type":"BreadcrumbList"', $response->getContent());
        $this->assertStringContainsString('"inLanguage":"fa-IR"', $response->getContent());
    }

    public function test_layout_renders_website_and_software_application_json_ld(): void
    {
        $this->get(route('docs.page', ['group' => 'start', 'page' => 'introduction']))
            ->assertOk()
            ->assertSee('"@type":"WebSite"', false)
            ->assertSee('"@type":"SoftwareApplication"', false)
            ->assertSee('"applicationCategory":"DeveloperApplication"', false);
    }
}
