<?php

namespace Tests\Feature;

use App\Models\DocGroup;
use App\Models\DocPage;
use Database\Seeders\DocsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Vite;
use Tests\TestCase;

class DocsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DocsSeeder::class);
    }

    public function test_docs_index_redirects_to_the_first_published_page(): void
    {
        $this->get('/docs')->assertRedirect(route('docs.page', ['group' => 'start', 'page' => 'introduction']));

        $this->get(route('docs.page', ['group' => 'start', 'page' => 'introduction']))
            ->assertOk()
            ->assertSee('lang="fa" dir="rtl"', false)
            ->assertSeeText('سایت وردپرس شما تبدیل به یک اپ موبایل همه‌کاره می‌شود.')
            ->assertSee('href="'.Vite::asset('resources/css/docs-site.css').'"', false)
            ->assertSee('href="'.Vite::asset('public/fonts/vazirmatn/Vazirmatn-Regular.woff2').'"', false)
            ->assertSee('src="'.Vite::asset('resources/js/docs-site.js').'"', false)
            ->assertDontSee('src="'.asset('js/docs.js').'?v=', false)
            ->assertDontSee('src="'.asset('js/shimmerforsite.js').'?v=', false)
            ->assertSee('/images/wordpress-app-architecture.png', false);
    }

    public function test_public_pages_fall_back_to_plain_assets_without_a_complete_vite_build(): void
    {
        $public = Storage::fake('docs-public');
        foreach (['css/docs.css', 'css/landing.css', 'css/shimmerforsite.css', 'js/docs.js', 'js/shimmerforsite.js', 'logo.svg'] as $path) {
            $public->put($path, file_get_contents(public_path($path)));
        }

        $publicPath = public_path();
        $this->app->usePublicPath($public->path(''));

        try {
            $manifests = [
                null,
                ['resources/css/app.css' => ['file' => 'assets/app-old.css']],
                [
                    'resources/css/docs-site.css' => ['file' => 'assets/docs-site-missing.css'],
                    'resources/js/docs-site.js' => ['file' => 'assets/docs-site-missing.js'],
                ],
            ];
            foreach ($manifests as $manifest) {
                if ($manifest !== null) {
                    $public->put('build/manifest.json', json_encode($manifest));
                }

                foreach (['/', '/docs/start/introduction'] as $url) {
                    $this->get($url)->assertOk()
                        ->assertSee('href="'.asset('css/docs.css').'?v=', false)
                        ->assertSee('href="'.asset('css/landing.css').'?v=', false)
                        ->assertSee('href="'.asset('css/shimmerforsite.css').'?v=', false)
                        ->assertSee('href="'.asset('fonts/vazirmatn/Vazirmatn-Regular.woff2').'"', false)
                        ->assertSeeInOrder(['src="'.asset('js/shimmerforsite.js').'?v=', 'src="'.asset('js/docs.js').'?v='], false)
                        ->assertDontSee('data-highlight-src=', false)
                        ->assertDontSee('data-docs-site', false);
                }
            }

            $public->put('hot', 'http://localhost:5173');
            $this->get('/')->assertOk()
                ->assertSee('href="http://localhost:5173/resources/css/docs-site.css"', false)
                ->assertSee('data-highlight-src="http://localhost:5173/resources/js/highlight.js"', false)
                ->assertSeeInOrder(['src="'.asset('js/shimmerforsite.js').'?v=', 'src="'.asset('js/docs.js').'?v='], false)
                ->assertDontSee('href="'.asset('css/docs.css').'?v=', false);
        } finally {
            $this->app->usePublicPath($publicPath);
        }
    }

    public function test_every_seeded_page_renders_successfully(): void
    {
        $pages = DocPage::with('group')->get();

        // این عدد آینهٔ تعداد صفحه‌های موجود در database/seeders/docs-content است
        // و با هر صفحه تازه باید به‌روز شود.
        $this->assertSame(74, $pages->count());

        foreach ($pages as $page) {
            $this->get($page->url())
                ->assertOk()
                ->assertSeeText($page->title)
                ->assertSeeText($page->group->title);
        }
    }

    public function test_pager_continues_from_one_group_to_the_next(): void
    {
        $lastStartPage = DocPage::where('slug', 'desktop-app')->firstOrFail();
        $nextPage = DocPage::where('slug', 'install')->firstOrFail();

        $this->get($lastStartPage->url())
            ->assertOk()
            ->assertSee($nextPage->url(), false);
    }

    public function test_search_finds_published_pages_in_html_and_json(): void
    {
        $this->get('/search?q='.urlencode('درگاه پرداخت'))
            ->assertOk()
            ->assertSeeText('تنظیم درگاه پرداخت');

        $this->getJson('/api/search?q='.urlencode('درگاه پرداخت'))
            ->assertOk()
            ->assertJsonFragment(['title' => 'تنظیم درگاه پرداخت']);
    }

    public function test_search_result_links_carry_the_highlight_target(): void
    {
        $page = DocPage::where('slug', 'introduction')->firstOrFail();
        $page->update([
            'content' => $page->content."\n\n## بخش آزمون جستجو\n\nعبارت یکتای آزمون جستجو در اینجا آمده است.",
        ]);

        $query = 'عبارت یکتای آزمون جستجو';
        $results = collect($this->getJson('/api/search?q='.urlencode($query))->assertOk()->json('results'));
        $result = $results->firstWhere('title', $page->title);

        $this->assertNotNull($result);
        $this->assertStringContainsString('?hl='.rawurlencode($query), $result['url']);
        $this->assertSame($page->url(), strtok($result['url'], '?'));

        // عبارتی که فقط در عنوان صفحه است نباید پارامتر پرش بیهدف بسازد
        $page->update(['title' => 'عنوان یکتای آزمون جستجو']);
        $results = collect($this->getJson('/api/search?q='.urlencode('عنوان یکتای آزمون جستجو'))->assertOk()->json('results'));

        $this->assertStringNotContainsString('?hl=', $results->firstWhere('title', 'عنوان یکتای آزمون جستجو')['url']);
    }

    public function test_partial_request_returns_fragment_payload_for_soft_navigation(): void
    {
        $response = $this->getJson('/docs/start/introduction', ['X-Docs-Partial' => '1']);

        $response->assertOk()
            ->assertJsonStructure([
                'html', 'title', 'description', 'robots', 'canonical',
                'page_title', 'page_url', 'page_id', 'jsonld',
            ])
            ->assertJsonPath('page_title', 'مقدمه')
            ->assertJsonPath('title', 'مقدمه | '.config('docs.name'));

        // فقط تکهٔ داخل main، نه سند کامل
        $html = $response->json('html');
        $this->assertStringContainsString('class="doc-article"', $html);
        $this->assertStringContainsString('class="toc"', $html);
        $this->assertStringNotContainsString('<html', $html);
        $this->assertStringNotContainsString('<head', $html);
    }

    public function test_unpublished_pages_are_not_public_or_searchable(): void
    {
        $page = DocPage::where('slug', 'introduction')->firstOrFail();
        $page->update([
            'content' => $page->content."\n\nQzxUniqueDraft",
            'is_published' => false,
        ]);

        $this->get($page->url())->assertNotFound();
        $this->get('/docs')->assertRedirect(route('docs.page', ['group' => 'start', 'page' => 'welcome']));

        $this->getJson('/api/search?q=QzxUniqueDraft')
            ->assertOk()
            ->assertExactJson(['results' => []]);
    }

    public function test_empty_documentation_has_a_working_empty_state(): void
    {
        DocPage::query()->delete();
        DocGroup::query()->delete();

        $this->get('/docs')
            ->assertOk()
            ->assertSeeText('هنوز صفحه‌ای منتشر نشده است');
    }

    public function test_long_search_queries_receive_a_clear_message(): void
    {
        $this->get('/search?q='.str_repeat('a', 101))
            ->assertOk()
            ->assertSeeText('عبارت جستجو باید حداکثر ۱۰۰ نویسه باشد.');
    }
}
