<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\DocGroup;
use App\Models\DocPage;
use App\Models\Setting;
use App\Support\LandingMedia;
use Database\Seeders\DocsSeeder;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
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

        $response->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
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
        $response->assertDontSee('<loc>'.route('docs.search').'</loc>', false);
        $response->assertDontSee('<loc>'.route('admin.login').'</loc>', false);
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

        $this->get('/blog?q=test')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex,nofollow">', false);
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
            ->assertSee('<h1 id="landing-title">سایت وردپرسی‌تان را به اپلیکیشن موبایل تبدیل کنید</h1>', false)
            ->assertSeeText('وب‌ویو برای همهٔ سایت‌های وردپرسی')
            ->assertSeeText('نیتیو اختصاصی برای ووکامرس')
            ->assertSeeText('گوگل‌پلی (Google Play)')
            ->assertSeeText('اپ‌استور اپل (Apple App Store)')
            ->assertSeeText('سیب‌اپ (SibApp)')
            ->assertSeeText('کافه‌بازار (Cafe Bazaar)')
            ->assertSeeText('مایکت (Myket)')
            ->assertSeeText('فایل سیب‌اپ آمادهٔ ارسال به اپ‌استور اپل نیست')
            ->assertSee('/videos/store-demo.mp4', false)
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

    public function test_landing_json_ld_describes_the_product_and_matches_the_visible_faq(): void
    {
        $xpath = $this->xpath($this->get(route('home'))->assertOk());
        $schema = $this->structuredData($xpath);
        $this->assertSame(['WebSite', 'Organization', 'SoftwareApplication', 'FAQPage'], array_keys($schema));

        $software = $schema['SoftwareApplication'];
        $this->assertSame('DeveloperApplication', $software['applicationCategory']);
        $this->assertSame('Android, iOS, Windows, macOS, Linux', $software['operatingSystem']);
        $this->assertSame('fa-IR', $software['inLanguage']);
        $this->assertSame($schema['Organization']['@id'], $software['publisher']['@id']);
        $this->assertSame(route('home'), $schema['WebSite']['url']);
        $this->assertSame(asset('app-icon.png'), $schema['Organization']['logo']);
        $features = implode(' ', $software['featureList']);
        foreach (['WebView', 'Native', 'Android keystore', 'APK', 'AAB', 'IPA', 'Google Play', 'Apple App Store', 'SibApp', 'Cafe Bazaar', 'Myket', 'پرداخت درون‌برنامه‌ای کافه‌بازار', 'OTP SMS'] as $feature) {
            $this->assertStringContainsString($feature, $features);
        }

        $faq = $schema['FAQPage'];
        $this->assertSame('fa-IR', $faq['inLanguage']);
        $this->assertCount(5, $faq['mainEntity']);
        $visibleFaq = [];
        foreach ($xpath->query('//*[@aria-labelledby="landing-faq-title"]//*[@class="landing-faq-item"]') as $item) {
            $visibleFaq[] = [
                '@type' => 'Question',
                'name' => $xpath->evaluate('string(h3)', $item),
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $xpath->evaluate('string(p)', $item),
                ],
            ];
        }
        $this->assertSame($visibleFaq, $faq['mainEntity']);

        $partial = $this->get(route('home'), ['X-Docs-Partial' => '1'])->assertOk();
        $this->assertSame(array_values($schema), array_map(fn (string $node) => json_decode($node, true, flags: JSON_THROW_ON_ERROR), $partial->json('jsonld')));
    }

    public function test_public_metadata_is_complete_and_matches_soft_navigation(): void
    {
        $post = BlogPost::create([
            'title' => 'راهنمای انتشار در گوگل‌پلی',
            'slug' => 'google-play-guide',
            'summary' => 'آموزش انتشار اپلیکیشن اندروید',
            'content' => 'متن راهنما',
            'category' => 'انتشار',
            'cover_image' => '/images/docs/catalog.webp',
            'is_published' => true,
            'published_at' => now()->subDay(),
        ]);
        $fallback = asset('app-icon.png');
        $postUrl = route('blog.show', ['post' => $post->slug]);
        $coverUrl = url($post->cover_image);
        $categoryPage = route('blog.index', ['category' => $post->category, 'page' => 2]);
        $pages = [
            [route('home'), 'website', $fallback],
            [route('docs.page', ['group' => 'start', 'page' => 'introduction']), 'article', $fallback],
            [route('blog.index'), 'website', $fallback],
            [$categoryPage, 'website', $fallback],
            [$postUrl, 'article', $coverUrl],
            [route('changelog.index'), 'website', $fallback],
        ];

        foreach ($pages as [$url, $type, $image]) {
            $xpath = $this->xpath($this->get($url)->assertOk());
            $title = $xpath->evaluate('string(/html/head/title)');
            $description = $xpath->evaluate('string(//meta[@name="description"]/@content)');
            $this->assertNotSame('', $title, $url);
            $this->assertNotSame('', $description, $url);
            $this->assertSame($url, $xpath->evaluate('string(//link[@rel="canonical"]/@href)'));
            $this->assertSame($url, $xpath->evaluate('string(//meta[@property="og:url"]/@content)'));
            $this->assertSame($type, $xpath->evaluate('string(//meta[@property="og:type"]/@content)'));
            $this->assertSame('fa_IR', $xpath->evaluate('string(//meta[@property="og:locale"]/@content)'));
            $this->assertSame(config('docs.name'), $xpath->evaluate('string(//meta[@property="og:site_name"]/@content)'));
            $twitterCard = $image === $fallback ? 'summary' : 'summary_large_image';
            $this->assertSame($twitterCard, $xpath->evaluate('string(//meta[@name="twitter:card"]/@content)'));
            $this->assertSame($image, filter_var($image, FILTER_VALIDATE_URL));
            foreach (['title' => $title, 'description' => $description, 'image' => $image] as $suffix => $value) {
                $this->assertSame($value, $xpath->evaluate('string(//meta[@property="og:'.$suffix.'"]/@content)'));
                $this->assertSame($value, $xpath->evaluate('string(//meta[@name="twitter:'.$suffix.'"]/@content)'));
            }

            $this->get($url, ['X-Docs-Partial' => '1'])->assertOk()
                ->assertJsonPath('title', $title)
                ->assertJsonPath('description', $description)
                ->assertJsonPath('canonical', $url)
                ->assertJsonPath('og_type', $type)
                ->assertJsonPath('og_image', $image)
                ->assertJsonPath('twitter_card', $twitterCard);
        }

        $schema = $this->structuredData($this->xpath($this->get($postUrl)));
        $this->assertSame($coverUrl, $schema['BlogPosting']['image']);
        $post->update(['cover_image' => null]);
        $this->get($postUrl)->assertOk()->assertSee('<meta property="og:image" content="'.$fallback.'">', false);
    }

    public function test_landing_showcase_images_have_useful_distinct_alternatives(): void
    {
        LandingMedia::saveItem('captioned', ['kind' => 'image', 'source_url' => '/images/captioned.png', 'alt' => '  ', 'caption' => 'صفحهٔ سبد خرید اپ']);
        LandingMedia::saveItem('described', ['kind' => 'image', 'source_url' => '/images/described.png', 'alt' => 'نمای گزینه‌های ارسال در اپ']);
        LandingMedia::saveItem('first', ['kind' => 'image', 'source_url' => '/images/first.png']);
        LandingMedia::saveItem('second', ['kind' => 'image', 'source_url' => '/images/second.png']);
        Setting::put(LandingMedia::key('product'), '/images/custom.png');
        Setting::put(LandingMedia::altKey('product'), 'نمای محصول سفارشی و گزینه‌های رنگ');

        $xpath = $this->xpath($this->get(route('home'))->assertOk());
        $images = [];
        foreach ($xpath->query('//*[@id="app-preview"]//img') as $image) {
            $images[parse_url($image->getAttribute('data-image-src'), PHP_URL_PATH)] = $image->getAttribute('alt');
        }

        $this->assertCount(6, $images);
        $this->assertCount(6, array_unique($images));
        foreach ($images as $alt) {
            $this->assertMatchesRegularExpression('/\p{Arabic}/u', $alt);
        }
        $this->assertStringContainsString('فیلتر موجودی', $images['/images/docs/catalog.webp']);
        $this->assertSame('صفحهٔ سبد خرید اپ', $images['/images/captioned.png']);
        $this->assertSame('نمای گزینه‌های ارسال در اپ', $images['/images/described.png']);
        $this->assertSame('نمای محصول سفارشی و گزینه‌های رنگ', $images['/images/custom.png']);
        $this->assertNotSame($images['/images/first.png'], $images['/images/second.png']);

        $this->assertSame(1.0, $xpath->evaluate('count(//img[@class="brand-logo-image" and @alt="" and @aria-hidden="true"])'));
    }

    private function xpath(TestResponse $response): DOMXPath
    {
        $document = new DOMDocument;
        $document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

        return new DOMXPath($document);
    }

    private function structuredData(DOMXPath $xpath): array
    {
        $schema = [];
        foreach ($xpath->query('//script[@type="application/ld+json"]') as $script) {
            $node = json_decode($script->textContent, true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame('https://schema.org', $node['@context']);
            $this->assertArrayNotHasKey($node['@type'], $schema);
            $schema[$node['@type']] = $node;
        }

        return $schema;
    }
}
