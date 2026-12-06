<?php

namespace Tests\Feature;

use App\Models\DocGroup;
use App\Models\DocPage;
use App\Models\Setting;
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
        $response->assertSee('Allow: /', false);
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
        $response->assertSee('<loc>'.route('home').'</loc>', false);
        $response->assertDontSee('<loc>'.route('docs.index').'</loc>', false);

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

    public function test_home_is_an_indexable_landing_page_on_the_public_domain(): void
    {
        $origin = 'https://wptoflutter.ir';

        $this->get($origin.'/')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.$origin.'">', false)
            ->assertSee('<meta property="og:type" content="website">', false)
            ->assertSee('<meta name="robots" content="index, follow,', false)
            ->assertSee('data-header-tab="home"', false)
            ->assertSee('aria-controls="sidebar"', false)
            ->assertSeeText('از اینجا شروع کنید')
            ->assertSeeText('فروشگاه وردپرسی‌تان را به اپلیکیشن تبدیل کنید')
            ->assertSee('/landing/store-demo.mp4', false)
            ->assertSee('href="'.$origin.'/docs"', false)
            ->assertDontSee('class="landing-banner"', false)
            ->assertDontSee('class="landing-eyebrow"', false)
            ->assertDontSee('class="landing-explore"', false)
            ->assertDontSee('class="toc"', false);

        $this->get($origin.'/robots.txt')
            ->assertOk()
            ->assertSee('Sitemap: '.$origin.'/sitemap.xml', false);

        $this->get($origin.'/sitemap.xml')
            ->assertOk()
            ->assertSee('<loc>'.$origin.'</loc>', false)
            ->assertSee('<loc>'.$origin.'/blog</loc>', false)
            ->assertSee('<loc>'.$origin.'/docs/start/introduction</loc>', false);
    }

    public function test_home_returns_a_sidebar_free_partial_for_soft_navigation(): void
    {
        $response = $this->get(route('home'), ['X-Docs-Partial' => '1'])
            ->assertOk()
            ->assertHeader('Vary', 'X-Docs-Partial')
            ->assertJsonPath('canonical', route('home'))
            ->assertJsonPath('og_type', 'website');

        $html = $response->json('html');
        $this->assertStringContainsString('class="landing-hero"', $html);
        $this->assertStringNotContainsString('id="sidebar"', $html);
        $this->assertStringNotContainsString('class="landing-banner"', $html);
    }

    public function test_home_purchase_button_uses_the_configured_promo_url(): void
    {
        $purchaseUrl = 'https://example.com/product';
        Setting::put('promo_banner_url', $purchaseUrl);

        $this->get(route('home'))->assertOk()
            ->assertSee('class="landing-primary" href="'.$purchaseUrl.'"', false)
            ->assertSeeText('مشاهده مستندات و آموزش');

        $html = $this->get(route('home'), ['X-Docs-Partial' => '1'])->assertOk()->json('html');
        $this->assertStringContainsString('href="'.$purchaseUrl.'"', $html);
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
