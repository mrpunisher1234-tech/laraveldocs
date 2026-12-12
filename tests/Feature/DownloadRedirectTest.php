<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DownloadRedirectTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('platforms')]
    public function test_guests_are_redirected_to_the_configured_installer(string $platform, string $setting, string $target): void
    {
        Setting::put($setting, $target);

        $path = '/download/'.$platform;
        $this->assertSame($path, route('downloads.redirect', ['platform' => $platform], absolute: false));

        $response = $this->get($path)
            ->assertFound()
            ->assertHeader('Location', $target)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        foreach (['no-store', 'no-cache', 'must-revalidate'] as $directive) {
            $this->assertTrue($response->headers->hasCacheControlDirective($directive), $directive);
        }

        $this->assertSame('0', $response->headers->getCacheControlDirective('max-age'));
    }

    public static function platforms(): array
    {
        return [
            'windows' => ['windows', 'download_windows_url', '/downloads/windows-release.exe'],
            'windows-portable' => ['windows-portable', 'download_portable_url', '/downloads/portable-release.zip'],
            'macos' => ['macos', 'download_macos_url', 'https://cdn.example.com/macos-release.dmg?version=2&download=1'],
            'macos-intel' => ['macos-intel', 'download_macos_intel_url', 'https://cdn.example.com/macos-intel-release.dmg'],
            'linux' => ['linux', 'download_linux_url', '/downloads/linux-release.appimage'],
        ];
    }

    public function test_stable_url_follows_admin_uploads_and_returns_not_found_after_unlinking(): void
    {
        Storage::fake('downloads');
        $admin = User::factory()->create();
        $path = route('downloads.redirect', ['platform' => 'windows']);
        $setting = 'download_windows_url';

        $this->get($path)->assertNotFound();

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'download_windows_file' => UploadedFile::fake()->create('setup.exe', 2048),
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.settings.edit'));

        $firstTarget = Setting::get($setting);
        $this->assertNotNull($firstTarget);
        $this->actingAsGuest()->get($path)->assertFound()->assertHeader('Location', $firstTarget);

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'download_windows_file' => UploadedFile::fake()->create('setup-new.exe', 2048),
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.settings.edit'));

        $secondTarget = Setting::get($setting);
        $this->assertNotNull($secondTarget);
        $this->assertNotSame($firstTarget, $secondTarget);
        $this->actingAsGuest()->get($path)->assertFound()->assertHeader('Location', $secondTarget);

        $this->actingAs($admin)->post(route('admin.downloads.unlink', ['download' => $setting]))
            ->assertRedirect(route('admin.settings.edit'));

        $this->actingAsGuest()->get($path)->assertNotFound();
    }

    public function test_unknown_platform_returns_not_found_even_when_a_setting_exists(): void
    {
        Setting::put('download_android_url', '/downloads/android-release.apk');

        $this->get('/download/android')->assertNotFound();
    }

    public function test_malformed_target_returns_not_found(): void
    {
        Setting::put('download_linux_url', 'https://');

        $this->get('/download/linux')->assertNotFound();
    }
}
