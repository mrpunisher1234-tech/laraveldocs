<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\LandingContent;
use App\Support\LandingMedia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Vite;
use Tests\TestCase;

class LandingContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_inlines_built_styles_in_gzip_responses_and_only_preloads_the_regular_font(): void
    {
        if (! function_exists('gzencode')) {
            $this->markTestSkipped('The gzip response requires PHP zlib.');
        }

        $font = Vite::asset('public/fonts/vazirmatn/Vazirmatn-Regular.woff2');
        $stylesheet = Vite::asset('resources/css/docs-site.css');

        $response = $this->get(route('home'), ['Accept-Encoding' => 'gzip, br'])->assertOk()
            ->assertHeader('Content-Encoding', 'gzip')
            ->assertHeader('Vary', 'X-Docs-Partial, Accept-Encoding');
        $html = gzdecode($response->getContent());

        $this->assertStringContainsString('<style data-docs-site', $html);
        $this->assertStringContainsString('href="'.$font.'" as="font"', $html);
        $this->assertStringNotContainsString('href="'.$stylesheet.'"', $html);
        $this->assertSame(1, substr_count($html, 'as="font"'));

        $this->get(route('home'), ['Accept-Encoding' => 'gzip;q=0'])->assertOk()
            ->assertHeaderMissing('Content-Encoding')
            ->assertSee('href="'.$stylesheet.'"', false)
            ->assertDontSee('<style data-docs-site', false);

        $this->get(route('home'), ['Accept-Encoding' => 'gzip', 'X-Docs-Partial' => '1'])->assertOk()
            ->assertHeaderMissing('Content-Encoding')
            ->assertJsonStructure(['html']);
    }

    public function test_home_preloads_only_the_current_landscape_poster(): void
    {
        $firstPoster = 'https://example.com/current.webp';
        $secondPoster = 'https://example.com/later.webp';
        foreach ([$firstPoster, $secondPoster] as $index => $poster) {
            LandingMedia::saveItem('stage-'.($index + 1), [
                'kind' => 'video',
                'source_url' => 'https://example.com/demo-'.($index + 1).'.mp4',
                'poster' => $poster,
            ]);
        }

        $this->get(route('home'))->assertOk()->assertSeeInOrder([
            '<link rel="preload" as="image" fetchpriority="high"',
            'href="'.$firstPoster.'"',
            '</head>',
            'data-gallery-position="current"',
            'class="landing-stage-poster-wrap"',
            '<img class="landing-stage-poster" src="'.$firstPoster.'"',
            'loading="eager"',
            'fetchpriority="high"',
            'data-gallery-position="offstage"',
            '<template data-gallery-poster>',
            '<img class="landing-stage-poster" src="'.$secondPoster.'"',
            'loading="lazy"',
        ], false)->assertDontSee('href="'.$secondPoster.'"', false)
            ->assertDontSee('<a data-gallery-link', false);
    }

    public function test_guests_cannot_edit_landing_content(): void
    {
        $this->get(route('admin.settings.landing-content.edit'))->assertRedirect(route('login'));
        $this->put(route('admin.settings.landing-content.update'), [])->assertRedirect(route('login'));
    }

    public function test_admin_can_edit_the_landing_panels_and_faq(): void
    {
        $this->withoutVite()->actingAs(User::factory()->create());
        $edit = route('admin.settings.landing-content.edit');

        $this->get(route('admin.settings.landing-media.edit'))->assertOk()
            ->assertSeeInOrder([route('admin.settings.landing-media.edit'), $edit]);
        $this->get($edit)->assertOk()
            ->assertSeeText('تنظیمات لندینگ پیج')
            ->assertSee('data-landing-editor', false)
            ->assertSee('آیا افزونه فقط برای ووکامرس است؟');

        $content = array_replace(LandingContent::get(), [
            'modes_title' => 'روش‌های جدید ساخت اپلیکیشن',
            'webview_body' => '**توضیحات به‌روز وب‌ویو**',
            'distribution_title' => 'انتشار نسخهٔ جدید',
            'distribution_stores' => "- **فروشگاه جدید**\n- دانلود مستقیم",
            'faq_title' => 'پرسش‌های محصول',
            'faq' => [
                2 => [
                    'question' => 'چطور شروع کنم؟',
                    'answer' => 'با **راهنمای نصب** در [مستندات](/docs) شروع کنید.',
                ],
                6 => [
                    'question' => 'آیا <strong>نمونه</strong> وجود دارد؟',
                    'answer' => '<span data-example="raw">بله، نمونه در دسترس است.</span>',
                ],
            ],
        ]);

        $this->put(route('admin.settings.landing-content.update'), $content)
            ->assertSessionHasNoErrors()->assertRedirect($edit);

        $this->get($edit)->assertOk()->assertSee('**توضیحات به‌روز وب‌ویو**')->assertSee('چطور شروع کنم؟');

        $this->get(route('home'))->assertOk()
            ->assertSee('<h2 id="landing-modes-title">روش‌های جدید ساخت اپلیکیشن</h2>', false)
            ->assertSee('<strong>توضیحات به‌روز وب‌ویو</strong>', false)
            ->assertSee('<h2 id="landing-distribution-title">انتشار نسخهٔ جدید</h2>', false)
            ->assertSee('<li><strong>فروشگاه جدید</strong></li>', false)
            ->assertSee('<h2 id="landing-faq-title">پرسش‌های محصول</h2>', false)
            ->assertSee('<h3>چطور شروع کنم؟</h3>', false)
            ->assertSee('با <strong>راهنمای نصب</strong> در <a href="/docs">مستندات</a> شروع کنید.', false)
            ->assertSee('آیا &lt;strong&gt;نمونه&lt;/strong&gt; وجود دارد؟', false)
            ->assertDontSee('data-example="raw"', false)
            ->assertDontSee('آیا افزونه فقط برای ووکامرس است؟');

        $partial = $this->get(route('home'), ['X-Docs-Partial' => '1'])->assertOk();
        $this->assertStringContainsString('<h3>چطور شروع کنم؟</h3>', $partial->json('html'));
        $faq = json_decode($partial->json('jsonld.3'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('FAQPage', $faq['@type']);
        $this->assertSame(['چطور شروع کنم؟', 'آیا <strong>نمونه</strong> وجود دارد؟'], array_column($faq['mainEntity'], 'name'));
        $this->assertSame('با راهنمای نصب در مستندات شروع کنید.', $faq['mainEntity'][0]['acceptedAnswer']['text']);
    }

    public function test_incomplete_faq_does_not_overwrite_saved_content(): void
    {
        $this->withoutVite()->actingAs(User::factory()->create());
        $edit = route('admin.settings.landing-content.edit');
        $defaults = LandingContent::get();
        $content = array_replace($defaults, ['faq' => [['question' => 'سوال جدید', 'answer' => '']]]);

        $this->from($edit)->put(route('admin.settings.landing-content.update'), $content)
            ->assertRedirect($edit)->assertSessionHasErrors('faq.0.answer');

        $this->assertSame($defaults, LandingContent::get());
        $this->get($edit)->assertOk()->assertSee('سوال جدید');
    }

    public function test_admin_can_remove_all_faq_entries_and_optional_notes(): void
    {
        $this->actingAs(User::factory()->create());
        $content = array_replace(LandingContent::get(), ['modes_note' => '', 'distribution_note' => '']);
        unset($content['faq']);

        $this->put(route('admin.settings.landing-content.update'), $content)->assertSessionHasNoErrors();

        $this->get(route('home'))->assertOk()
            ->assertDontSee('id="landing-faq-title"', false)
            ->assertDontSee('landing-info-note', false)
            ->assertDontSee('"@type":"FAQPage"', false);
    }
}
