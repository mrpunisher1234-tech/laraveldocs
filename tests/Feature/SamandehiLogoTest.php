<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Support\SamandehiLogo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SamandehiLogoTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_upload_or_delete_the_logo(): void
    {
        $this->put(route('admin.settings.samandehi-logo.update'))->assertRedirect(route('login'));
        $this->delete(route('admin.settings.samandehi-logo.destroy'))->assertRedirect(route('login'));
    }

    public function test_logo_can_be_uploaded_replaced_and_deleted_from_public_storage(): void
    {
        $this->withoutVite()->actingAs(User::factory()->create());
        $media = route('admin.settings.landing-media.edit');
        $upload = route('admin.settings.samandehi-logo.update');
        $delete = route('admin.settings.samandehi-logo.destroy');
        $section = $media.'#samandehi-logo-settings';

        $this->get($media)->assertOk()->assertSee('id="samandehi-logo-settings"', false);
        $this->get(route('home'))->assertOk()->assertDontSee('class="site-samandehi-logo"', false);

        $publicPath = public_path();
        $disk = Storage::fake('samandehi-public');
        $this->app->usePublicPath($disk->path(''));

        try {
            $this->put($upload, ['samandehi_logo' => UploadedFile::fake()->image('logo.png', 150, 150)])
                ->assertSessionHasNoErrors()->assertRedirect($section);
            $firstPath = 'images/samandehi/'.Setting::get('samandehi_logo');
            $disk->assertExists($firstPath);
            $this->assertSame(asset($firstPath), SamandehiLogo::url());

            $this->from($media)->put($upload, ['samandehi_logo' => UploadedFile::fake()->create('file.txt', 1, 'text/plain')])
                ->assertRedirect($media)->assertSessionHasErrors('samandehi_logo');
            $disk->assertExists($firstPath);
            $this->assertSame(asset($firstPath), SamandehiLogo::url());

            $this->put($upload, ['samandehi_logo' => UploadedFile::fake()->image('replacement.jpg', 200, 200)])
                ->assertSessionHasNoErrors()->assertRedirect($section);
            $newPath = 'images/samandehi/'.Setting::get('samandehi_logo');
            $disk->assertMissing($firstPath);
            $disk->assertExists($newPath);
            $this->assertSame(asset($newPath), SamandehiLogo::url());

            $this->delete($delete)->assertSessionHasNoErrors()->assertRedirect($section);
            $disk->assertMissing($newPath);
            $this->assertNull(Setting::get('samandehi_logo'));
            $this->assertNull(SamandehiLogo::url());
        } finally {
            $this->app->usePublicPath($publicPath);
        }

        $this->get(route('home'))->assertOk()->assertDontSee('class="site-samandehi-logo"', false);
    }

    public function test_svg_is_sanitized_and_the_link_can_be_updated_without_replacing_it(): void
    {
        $this->actingAs(User::factory()->create());
        $media = route('admin.settings.landing-media.edit');
        $upload = route('admin.settings.samandehi-logo.update');
        $section = $media.'#samandehi-logo-settings';
        $link = 'https://example.test/verify?site=docs&badge=1';
        $svg = '<svg viewBox="0 0 40 30"><rect width="40" height="30"/><image href="https://example.test/artwork.png"/><foreignObject><div>Not artwork</div></foreignObject></svg>';

        $publicPath = public_path();
        $disk = Storage::fake('samandehi-public');
        $this->app->usePublicPath($disk->path(''));

        try {
            $this->put($upload, ['samandehi_logo_svg' => $svg, 'samandehi_logo_link' => $link])
                ->assertSessionHasNoErrors()->assertRedirect($section);
            $svgPath = 'images/samandehi/'.Setting::get('samandehi_logo');
            $this->assertStringEndsWith('.svg', $svgPath);
            $disk->assertExists($svgPath);
            $content = $disk->get($svgPath);
            $this->assertStringContainsString('xmlns="http://www.w3.org/2000/svg"', $content);
            $this->assertStringContainsString('<rect', $content);
            $this->assertStringNotContainsString('foreignObject', $content);
            $this->assertStringNotContainsString('https://example.test/artwork.png', $content);
            $this->assertSame($link, SamandehiLogo::link());

            $this->from($media)->put($upload, ['samandehi_logo_svg' => '<svg><g></svg>', 'samandehi_logo_link' => 'https://example.test/another'])
                ->assertSessionHasErrors('samandehi_logo_svg');
            $this->from($media)->put($upload, ['samandehi_logo_link' => 'ftp://example.test/verify'])
                ->assertSessionHasErrors('samandehi_logo_link');
            $this->from($media)->put($upload, ['samandehi_logo' => UploadedFile::fake()->image('logo.png'), 'samandehi_logo_svg' => $svg])
                ->assertSessionHasErrors('samandehi_logo_svg');
            $this->assertSame($link, SamandehiLogo::link());

            $replacementLink = 'https://example.test/updated';
            $this->put($upload, ['samandehi_logo_link' => $replacementLink])
                ->assertSessionHasNoErrors()->assertRedirect($section);
            $this->assertSame($replacementLink, SamandehiLogo::link());
            $this->assertSame(asset($svgPath), SamandehiLogo::url());
            $this->assertSame($content, $disk->get($svgPath));

            $this->put($upload, ['samandehi_logo_link' => ''])->assertSessionHasNoErrors();
            $this->assertNull(SamandehiLogo::link());
            $disk->assertExists($svgPath);
            $this->put($upload, ['samandehi_logo_link' => $link])->assertSessionHasNoErrors();

            $this->delete(route('admin.settings.samandehi-logo.destroy'))->assertRedirect($section);
            $disk->assertMissing($svgPath);
            $this->assertNull(SamandehiLogo::url());
            $this->assertNull(SamandehiLogo::link());
        } finally {
            $this->app->usePublicPath($publicPath);
        }
    }
}
