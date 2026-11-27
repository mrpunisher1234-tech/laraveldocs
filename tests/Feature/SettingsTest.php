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
            // رشتهٔ دقیق کلاس دکمهٔ هدر؛ دکمهٔ «گزارش مشکل» کلاسش
            // «download-btn report-open» است و نباید با این مقایسه تداخل کند.
            ->assertDontSee('class="download-btn"', false);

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

    private function makeUser(): User
    {
        return User::factory()->create([
            'email' => 'owner@example.com',
            'password' => 'secret-password',
        ]);
    }
}