<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_manage_download_settings(): void
    {
        $this->get(route('admin.settings.edit'))->assertRedirect(route('login'));
        $this->put(route('admin.settings.update'), [])->assertRedirect(route('login'));
    }

    public function test_admin_can_save_and_clear_download_urls(): void
    {
        $this->actingAs($this->makeUser());

        $this->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSeeText('تنظیمات دانلود');

        $this->put(route('admin.settings.update'), [
            'download_windows_url' => 'https://cdn.example.com/app-setup.exe',
            'download_portable_url' => '/downloads/app-portable.zip',
        ])->assertRedirect(route('admin.settings.edit'));

        $this->assertSame('https://cdn.example.com/app-setup.exe', Setting::get('download_windows_url'));
        $this->assertSame('/downloads/app-portable.zip', Setting::get('download_portable_url'));

        $this->put(route('admin.settings.update'), [
            'download_windows_url' => '',
            'download_portable_url' => '',
        ]);

        $this->assertNull(Setting::get('download_windows_url'));
        $this->assertNull(Setting::get('download_portable_url'));
    }

    public function test_broken_url_is_rejected(): void
    {
        $this->actingAs($this->makeUser());

        $this->put(route('admin.settings.update'), [
            'download_windows_url' => 'javascript:alert(1)',
        ])->assertSessionHasErrors('download_windows_url');
    }

    public function test_upload_stores_the_file_and_replaces_the_previous_one(): void
    {
        Storage::fake('downloads');
        $this->actingAs($this->makeUser());

        $this->put(route('admin.settings.update'), [
            'download_windows_file' => UploadedFile::fake()->create('setup.exe', 2048),
        ])->assertRedirect(route('admin.settings.edit'));

        $first = Setting::get('download_windows_url');

        $this->assertNotNull($first);
        $this->assertStringStartsWith('/downloads/windows-', $first);
        Storage::disk('downloads')->assertExists(basename($first));

        $this->put(route('admin.settings.update'), [
            'download_windows_file' => UploadedFile::fake()->create('setup-new.exe', 2048),
        ]);

        $second = Setting::get('download_windows_url');

        $this->assertNotSame($first, $second);
        Storage::disk('downloads')->assertExists(basename($second));
        Storage::disk('downloads')->assertMissing(basename($first));
    }

    public function test_header_shows_download_buttons_only_when_configured(): void
    {
        $this->seed(\Database\Seeders\DocsSeeder::class);

        $this->get(route('docs.page', ['group' => 'start', 'page' => 'welcome']))
            ->assertOk()
            // رشتهٔ دقیق دکمهٔ دانلود هدر؛ دکمهٔ «گزارش مشکل» و «وبلاگ» فوتر
            // کلاس مشترک download-btn دارند و نباید با این مقایسه تداخل کنند.
            ->assertDontSee('download-group-trigger', false);

        Setting::put('download_windows_url', '/downloads/app-setup.exe');

        $this->get(route('docs.page', ['group' => 'start', 'page' => 'welcome']))
            ->assertOk()
            ->assertSee('/downloads/app-setup.exe', false)
            ->assertSeeText('دانلود برنامه دسکتاپ (ویندوز)')
            ->assertDontSeeText('نسخه پرتابل');
    }

    public function test_admin_can_save_the_promo_banner_url(): void
    {
        $this->actingAs($this->makeUser());

        $this->put(route('admin.settings.update'), [
            'promo_banner_url' => 'https://raschin.ir/product/app-builder',
        ])->assertRedirect(route('admin.settings.edit'));

        $this->assertSame('https://raschin.ir/product/app-builder', Setting::get('promo_banner_url'));

        $this->put(route('admin.settings.update'), [
            'promo_banner_url' => 'javascript:alert(1)',
        ])->assertSessionHasErrors('promo_banner_url');
    }

    public function test_promo_banner_is_a_link_only_when_its_url_is_set(): void
    {
        $this->seed(\Database\Seeders\DocsSeeder::class);
        $url = route('docs.page', ['group' => 'start', 'page' => 'welcome']);

        // بدون نشانی: بنر دیده می‌شود ولی کلیک‌شدنی نیست
        $this->get($url)
            ->assertOk()
            ->assertSee('promo-banner-bg', false)
            ->assertSeeText('خرید افزونه وردپرس به اپلیکیشن موبایل از سایت راست‌چین')
            ->assertDontSee('target="_blank"', false);

        Setting::put('promo_banner_url', 'https://raschin.ir/product/app-builder');

        // با نشانی: لینک بیرونی با rel امن
        $this->get($url)
            ->assertOk()
            ->assertSee('https://raschin.ir/product/app-builder', false)
            ->assertSee('target="_blank"', false)
            ->assertSee('rel="noopener noreferrer"', false);
    }

    public function test_landing_purchase_link_is_optional_and_independent(): void
    {
        $url = 'https://www.rtl-theme.com/sample-product/';

        Setting::put('promo_banner_url', 'https://example.com/docs-banner');
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<div class="landing-banner"', false)
            ->assertDontSee('https://example.com/docs-banner', false);

        $this->actingAs($this->makeUser())
            ->put(route('admin.settings.update'), [
                'promo_banner_url' => 'https://example.com/docs-banner',
                'landing_banner_url' => $url,
            ])->assertRedirect(route('admin.settings.edit'));

        $this->assertSame('https://example.com/docs-banner', Setting::get('promo_banner_url'));
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<a class="landing-banner"', false)
            ->assertSee('href="'.$url.'" target="_blank" rel="noopener noreferrer"', false);

        $this->put(route('admin.settings.update'), ['landing_banner_url' => 'javascript:alert(1)'])
            ->assertSessionHasErrors('landing_banner_url');

        $this->put(route('admin.settings.update'), ['landing_banner_url' => ''])
            ->assertRedirect(route('admin.settings.edit'));
        $this->assertNull(Setting::get('landing_banner_url'));
    }

    public function test_admin_can_save_cookie_banner_and_ga_settings(): void
    {
        $this->actingAs($this->makeUser());

        $this->put(route('admin.settings.update'), [
            'cookie_banner_enabled' => '1',
            'ga_enabled' => '1',
            'ga_measurement_id' => 'g-abc123xyz9',
        ])->assertRedirect(route('admin.settings.edit'));

        $this->assertSame('1', Setting::get('cookie_banner_enabled'));
        $this->assertSame('1', Setting::get('ga_enabled'));
        $this->assertSame('G-ABC123XYZ9', Setting::get('ga_measurement_id'));

        $this->put(route('admin.settings.update'), [
            'ga_enabled' => '1',
            'ga_measurement_id' => '',
        ])->assertSessionHasErrors('ga_measurement_id');
    }

    public function test_ga_and_cookie_banner_render_when_enabled(): void
    {
        $this->seed(\Database\Seeders\DocsSeeder::class);

        Setting::put('ga_enabled', '1');
        Setting::put('ga_measurement_id', 'G-ABC123XYZ9');
        Setting::put('cookie_banner_enabled', '1');

        $this->get(route('docs.page', ['group' => 'start', 'page' => 'welcome']))
            ->assertOk()
            ->assertSee('googletagmanager.com/gtag/js?id=G-ABC123XYZ9', false)
            ->assertSee('cookie-banner', false)
            ->assertSee('wptf_cookie_consent', false)
            ->assertSee('class="download-btn" id="cookieAccept"', false)
            ->assertSee('class="download-btn" id="cookieDecline"', false)
            ->assertSee('border: 1px solid var(--border-important, #27272a);', false);
    }

    private function makeUser(): User
    {
        return User::factory()->create([
            'email' => 'owner@example.com',
            'password' => 'secret-password',
        ]);
    }
}
