<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Support\LandingMedia;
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

    public function test_admin_can_change_the_homepage_purchase_url_independently_of_the_docs_banner(): void
    {
        $this->seed(\Database\Seeders\DocsSeeder::class);
        $settings = route('admin.settings.edit');
        $update = route('admin.settings.update');
        $home = route('home');
        $purchaseUrl = 'https://www.rtl-theme.com/app-builder/';
        $bannerUrl = 'https://example.com/docs-banner';
        $homepageLink = 'class="landing-primary" href="'.$purchaseUrl.'" target="_blank" rel="noopener noreferrer"';

        $this->actingAs($this->makeUser())->get($settings)->assertOk()
            ->assertSeeInOrder(['بنر بالای مستندات', 'name="landing_purchase_url"', 'name="promo_banner_url"'], false);

        $this->put($update, [
            'landing_purchase_url' => $purchaseUrl,
            'promo_banner_url' => $bannerUrl,
        ])->assertRedirect($settings)->assertSessionHasNoErrors();
        $this->get($settings)->assertOk()->assertSee('value="'.$purchaseUrl.'"', false);
        $this->get($home)->assertOk()->assertSee($homepageLink, false);
        $fragment = $this->get($home, ['X-Docs-Partial' => '1'])->assertOk()->json('html');
        $this->assertStringContainsString($homepageLink, $fragment);
        $this->get(route('docs.page', ['group' => 'start', 'page' => 'welcome']))->assertOk()
            ->assertSee('href="'.$bannerUrl.'"', false)->assertDontSee($purchaseUrl, false);

        $this->put($update, ['landing_purchase_url' => 'javascript:alert(1)'])->assertSessionHasErrors('landing_purchase_url');
        $this->assertSame($purchaseUrl, Setting::get('landing_purchase_url'));

        $this->put($update, [
            'landing_purchase_url' => '',
            'promo_banner_url' => $bannerUrl,
        ])->assertRedirect($settings)->assertSessionHasNoErrors();
        $this->get($home)->assertOk()->assertSee('class="landing-primary" href="'.$bannerUrl.'"', false);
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

    public function test_landing_uploads_are_local_independent_and_used_by_both_home_responses(): void
    {
        $endpoint = route('admin.settings.landing-media.update');
        $tab = route('admin.settings.landing-media.edit');
        $this->get($tab)->assertRedirect(route('login'));
        $this->put($endpoint)->assertRedirect(route('login'));
        $this->actingAs($this->makeUser());
        $this->get(route('admin.settings.edit'))->assertOk()->assertSee($tab)->assertDontSee('id="landing-media-order"', false);
        $this->get($tab)->assertOk()->assertSee('id="landing-media-order"', false);

        Setting::put('promo_banner_url', 'https://example.com/docs-banner');
        Setting::put('download_windows_url', '/downloads/windows.exe');
        $path = public_path();
        $disk = Storage::fake('public');
        $files = array_map(function (array $media) use ($disk, $path): UploadedFile {
            $name = basename($media['default']);
            $fixture = 'fixtures/'.$name;
            $disk->put($fixture, file_get_contents($path.$media['default']));

            return new UploadedFile($disk->path($fixture), $name, test: true);
        }, LandingMedia::SLOTS);

        $this->app->usePublicPath($disk->path(''));
        try {
            $this->put($endpoint, ['landing_media' => $files])
                ->assertSessionHasNoErrors()
                ->assertRedirect($tab.'#landing-media-order');
        } finally {
            $this->app->usePublicPath($path);
        }

        $page = $this->get(route('home'))->assertOk()
            ->assertDontSee('class="landing-wide-image"', false)
            ->assertSee('data-image-lightbox aria-haspopup="dialog"', false);
        $partial = $this->get(route('home'), ['X-Docs-Partial' => '1'])->assertOk()->json('html');
        foreach (array_keys($files) as $slot) {
            $url = Setting::get('landing_media_'.$slot);
            $directory = $slot === 'video' ? '/videos/' : '/images/docs/';
            $this->assertStringStartsWith($directory.'landing-'.$slot.'-', $url);
            $disk->assertExists(ltrim($url, '/'));
            $page->assertSee($url, false);
            $this->assertStringContainsString($url, $partial);
        }
        $this->assertSame('https://example.com/docs-banner', Setting::get('promo_banner_url'));
        $this->assertSame('/downloads/windows.exe', Setting::get('download_windows_url'));
    }

    public function test_landing_uploads_reject_unsupported_media_and_wrong_slot_types(): void
    {
        $this->actingAs($this->makeUser());
        $this->put(route('admin.settings.landing-media.update'), ['landing_media' => [
            'video' => UploadedFile::fake()->create('not-a-video.webp'),
            'catalog' => UploadedFile::fake()->create('unsupported.svg'),
        ]])->assertSessionHasErrors(['landing_media.video', 'landing_media.catalog']);

        $this->assertNull(Setting::get('landing_media_video'));
        $this->assertNull(Setting::get('landing_media_catalog'));
    }

    public function test_landing_captions_can_be_edited_independently_of_media_uploads(): void
    {
        $this->actingAs($this->makeUser());
        $endpoint = route('admin.settings.landing-media.update');
        $this->get(route('home'))->assertOk()
            ->assertSee('dir="auto">ویدیوی صفحه فلاتر</p>', false)
            ->assertDontSee('class="landing-modes"', false)
            ->assertDontSee('data-gallery-count', false);

        Setting::put(LandingMedia::key('video'), '/videos/existing.mp4');
        $this->put($endpoint, [
            'landing_caption' => ['catalog' => 'عکس صفحه نخست', 'video' => 'راهنمای Flutter & WooCommerce'],
            'landing_alt' => ['video' => 'ویدیوی مرور دسته‌بندی‌ها و سبد خرید'],
        ])
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.settings.landing-media.edit').'#landing-media-order');

        $this->get(route('admin.settings.landing-media.edit'))->assertOk()
            ->assertSee('name="landing_caption[video]"', false)
            ->assertSee('value="راهنمای Flutter &amp; WooCommerce"', false);
        $this->get(route('home'))->assertOk()
            ->assertSee('dir="auto">راهنمای Flutter &amp; WooCommerce</p>', false)
            ->assertSee('data-caption="عکس صفحه نخست"', false)
            ->assertSee('aria-label="ویدیوی مرور دسته‌بندی‌ها و سبد خرید"', false)
            ->assertSee('/videos/existing.mp4', false);
        $partial = $this->get(route('home'), ['X-Docs-Partial' => '1'])->assertOk()->json('html');
        $this->assertStringContainsString('dir="auto">راهنمای Flutter &amp; WooCommerce</p>', $partial);
        $this->assertStringNotContainsString('class="landing-modes"', $partial);

        $this->put($endpoint, ['landing_caption' => ['video' => str_repeat('ط', 161)]])
            ->assertSessionHasErrors('landing_caption.video');
        $this->assertSame('راهنمای Flutter & WooCommerce', Setting::get(LandingMedia::captionKey('video')));

        $this->put($endpoint, ['landing_caption' => ['video' => '']])->assertSessionHasNoErrors();
        $this->assertSame('/videos/existing.mp4', Setting::get(LandingMedia::key('video')));
        $this->assertSame('عکس صفحه نخست', Setting::get(LandingMedia::captionKey('catalog')));
        $this->get(route('home'))->assertOk()->assertSee('dir="auto">ویدیوی صفحه فلاتر</p>', false);
    }

    public function test_landing_gallery_manages_multiple_images_and_videos_independently(): void
    {
        $this->actingAs($this->makeUser());
        $endpoint = route('admin.settings.landing-media.update');
        $publicPath = public_path();
        $disk = Storage::fake('public');
        $upload = function (string $fixture, string $name) use ($disk, $publicPath): UploadedFile {
            $disk->put($name, file_get_contents($publicPath.$fixture));

            return new UploadedFile($disk->path($name), $name, test: true);
        };
        $externalUrl = 'https://example.com/gallery/image.webp';
        $destination = 'https://example.com/gallery/details';
        Setting::put(LandingMedia::key('catalog'), '/images/docs/existing.webp');
        Setting::put('downloads_cloud_enabled', '1');

        $this->app->usePublicPath($disk->path(''));
        try {
            $this->put($endpoint, [
                'landing_gallery_complete' => '1',
                'landing_gallery' => [
                    ['file' => $upload('/images/docs/catalog.webp', 'one.webp'), 'alt' => 'نمای فروشگاه', 'caption' => 'عکس راهنمای خرید'],
                    ['file' => $upload('/images/docs/product.webp', 'two.webp'), 'caption' => 'عکس دوم'],
                    ['image_url' => $externalUrl, 'link_url' => $destination],
                ],
            ])->assertSessionHasNoErrors()->assertRedirect(route('admin.settings.landing-media.edit').'#landing-media-order');
            $this->post($endpoint, [
                '_method' => 'PUT',
                'landing_kind' => 'video',
                'landing_gallery_complete' => '1',
                'landing_gallery' => [
                    ['kind' => 'video', 'file' => $upload('/videos/store-demo.mp4', 'first.mp4'), 'caption' => 'فیلم خرید اول'],
                    ['kind' => 'video', 'file' => $upload('/videos/store-demo.mp4', 'second.mp4'), 'caption' => 'فیلم خرید دوم'],
                ],
            ])->assertSessionHasNoErrors()->assertRedirect(route('admin.settings.landing-media.edit').'#landing-media-order');
        } finally {
            $this->app->usePublicPath($publicPath);
        }

        $gallery = LandingMedia::gallery();
        $this->assertCount(5, $gallery);
        [$firstId, $secondId, $linkedId, $videoId, $secondVideoId] = array_keys($gallery);
        $uploadedUrl = $gallery[$firstId]['path'];
        $videoUrl = $gallery[$videoId]['path'];
        $this->assertStringStartsWith('/images/docs/landing-gallery-', $uploadedUrl);
        $this->assertStringStartsWith('/videos/landing-gallery-', $videoUrl);
        $disk->assertExists(ltrim($uploadedUrl, '/'));

        $home = $this->get(route('home'))->assertOk()
            ->assertSee('data-link="'.$destination.'"', false)
            ->assertSee('href="'.$externalUrl.'" data-image-lightbox', false)
            ->assertSee('alt="نمای فروشگاه"', false)
            ->assertSee('data-caption="عکس راهنمای خرید"', false)
            ->assertSee('data-caption="فیلم خرید دوم"', false);
        $this->assertLandingSlideOrder($home->getContent(), ['/videos/store-demo.mp4', '/images/docs/product.webp', $uploadedUrl, $externalUrl, $videoUrl, '/images/docs/existing.webp']);
        $partial = $this->get(route('home'), ['X-Docs-Partial' => '1'])->assertOk()->json('html');
        $this->assertStringContainsString($uploadedUrl, $partial);
        $this->assertStringContainsString($externalUrl, $partial);
        $this->assertStringContainsString($videoUrl, $partial);
        $this->assertStringContainsString('data-caption="عکس راهنمای خرید"', $partial);

        $this->get(route('admin.settings.landing-media.edit'))->assertOk()
            ->assertSee($uploadedUrl, false)->assertSee($externalUrl, false)
            ->assertSee('value="عکس راهنمای خرید"', false)
            ->assertSee('id="landing-gallery-image"', false)
            ->assertSee('id="landing-gallery-video"', false)
            ->assertSee('href="'.asset($videoUrl).'" target="_blank"', false)
            ->assertSee('id="landing-source-gallery-'.$videoId.'"', false)
            ->assertSee(route('admin.settings.landing-media.destroy', ['item' => $videoId]), false)
            ->assertDontSee('id="landing-media-wide"', false);
        $this->put($endpoint, [])->assertSessionHasNoErrors();
        $this->assertSame($gallery, LandingMedia::gallery());

        $this->put($endpoint, [
            'landing_gallery_complete' => '1',
            'landing_gallery' => [$firstId => ['alt' => 'نمای به‌روز فروشگاه']],
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.settings.landing-media.edit').'#landing-media-row-gallery-'.$firstId);
        $this->assertSame($uploadedUrl, LandingMedia::gallery()[$firstId]['path']);
        $this->put($endpoint, ['landing_gallery_complete' => '1'])->assertSessionHasNoErrors();
        $this->assertCount(5, LandingMedia::gallery());

        $this->app->usePublicPath($disk->path(''));
        try {
            foreach ([$firstId, $videoId, $linkedId] as $id) {
                $this->delete(route('admin.settings.landing-media.destroy', ['item' => $id]))
                    ->assertRedirect(route('admin.settings.landing-media.edit').'#landing-media-order');
            }
        } finally {
            $this->app->usePublicPath($publicPath);
        }
        $this->assertSame([$secondId, $secondVideoId], array_keys(LandingMedia::gallery()));
        $disk->assertMissing(ltrim($uploadedUrl, '/'));
        $disk->assertMissing(ltrim($videoUrl, '/'));
        foreach (LandingMedia::gallery() as $remaining) {
            $disk->assertExists(ltrim($remaining['path'], '/'));
        }
        $this->assertSame('1', Setting::get('downloads_cloud_enabled'));
        $this->assertSame('/images/docs/existing.webp', Setting::get(LandingMedia::key('catalog')));
    }

    public function test_landing_media_replacement_and_reset_delete_superseded_uploads(): void
    {
        $this->actingAs($this->makeUser());
        $endpoint = route('admin.settings.landing-media.update');
        $publicPath = public_path();
        $disk = Storage::fake('public');
        $existingVideo = '/videos/existing.mp4';
        $disk->put(ltrim($existingVideo, '/'), 'linked video');
        $this->app->usePublicPath($disk->path(''));

        try {
            $this->put($endpoint, [
                'landing_media' => ['catalog' => UploadedFile::fake()->image('catalog.png')],
                'landing_gallery_complete' => '1',
                'landing_gallery' => ['new-1' => ['kind' => 'video', 'file' => UploadedFile::fake()->create('demo.mp4', 2, 'video/mp4')]],
            ])->assertSessionHasNoErrors()->assertSessionHas('success');
            $originalImage = Setting::get(LandingMedia::key('catalog'));
            $gallery = LandingMedia::gallery();
            $id = array_key_first($gallery);
            $originalVideo = LandingMedia::gallerySource($gallery[$id]);
            $disk->assertExists([ltrim($originalImage, '/'), ltrim($originalVideo, '/')]);

            $this->put($endpoint, [
                'landing_media' => ['catalog' => UploadedFile::fake()->image('updated.png')],
                'landing_gallery_complete' => '1',
                'landing_gallery' => [$id => ['file' => UploadedFile::fake()->create('updated.mp4', 2, 'video/mp4')]],
            ])->assertSessionHasNoErrors()->assertSessionHas('success');
            $updatedImage = Setting::get(LandingMedia::key('catalog'));
            $updatedVideo = LandingMedia::gallerySource(LandingMedia::gallery()[$id]);
            $disk->assertMissing([ltrim($originalImage, '/'), ltrim($originalVideo, '/')]);
            $disk->assertExists([ltrim($updatedImage, '/'), ltrim($updatedVideo, '/')]);

            $this->put($endpoint, [
                'landing_reset' => ['catalog' => '1'],
                'landing_gallery_complete' => '1',
                'landing_gallery' => [$id => ['source_url' => $existingVideo]],
            ])->assertSessionHasNoErrors()->assertSessionHas('success');
            $this->assertNull(Setting::get(LandingMedia::key('catalog')));
            $this->assertSame($existingVideo, LandingMedia::gallerySource(LandingMedia::gallery()[$id]));
            $disk->assertMissing([ltrim($updatedImage, '/'), ltrim($updatedVideo, '/')]);
            $disk->assertExists(ltrim($existingVideo, '/'));

            $this->delete(route('admin.settings.landing-media.destroy', ['item' => $id]))->assertSessionHas('success');
            $disk->assertExists(ltrim($existingVideo, '/'));
        } finally {
            $this->app->usePublicPath($publicPath);
        }
    }

    public function test_admin_can_delete_custom_landing_slots_and_unshared_uploads(): void
    {
        $this->actingAs($this->makeUser());
        $image = '/images/docs/landing-catalog-66b5d6ee-a9b8-423b-9841-4e146134b7f2.webp';
        $video = '/videos/landing-video-66b5d6ee-a9b8-423b-9841-4e146134b7f2.mp4';
        $galleryId = 'ea303cc5-f566-4ad4-a90c-50fcbd854e34';
        $edit = route('admin.settings.landing-media.edit');
        $publicPath = public_path();
        $disk = Storage::fake('public');
        $disk->put(ltrim($image, '/'), 'custom image');
        $disk->put(ltrim($video, '/'), 'custom video');
        Setting::put(LandingMedia::key('catalog'), $image);
        Setting::put(LandingMedia::key('video'), $video);
        LandingMedia::saveItem($galleryId, ['kind' => 'image', 'source_url' => url($image).'?v=1']);

        $this->app->usePublicPath($disk->path(''));
        try {
            foreach (['catalog', 'video'] as $slot) {
                $this->delete(route('admin.settings.landing-media.slot.destroy', ['slot' => $slot]))
                    ->assertRedirect($edit.'#landing-media-order')->assertSessionHas('success');
                $this->assertNull(Setting::get(LandingMedia::key($slot)));
                $this->assertArrayNotHasKey('slot-'.$slot, LandingMedia::slides(LandingMedia::slots()));
            }
            $disk->assertMissing(ltrim($video, '/'));
            $disk->assertExists(ltrim($image, '/'));

            $this->delete(route('admin.settings.landing-media.destroy', ['item' => $galleryId]))
                ->assertRedirect($edit.'#landing-media-order')->assertSessionHas('success');
            $disk->assertMissing(ltrim($image, '/'));
        } finally {
            $this->app->usePublicPath($publicPath);
        }
    }

    public function test_bundled_landing_slides_can_be_removed_and_restored_without_deleting_samples(): void
    {
        $delete = fn (string $slot) => route('admin.settings.landing-media.slot.destroy', ['slot' => $slot]);
        $this->delete($delete('catalog'))->assertRedirect(route('login'));
        $this->actingAs($this->makeUser());
        $this->delete($delete('missing'))->assertNotFound();

        foreach (LandingMedia::SLOTS as $slot => $media) {
            $this->delete($delete($slot))->assertSessionHas('success');
            $this->assertFileExists(public_path(ltrim($media['default'], '/')));
        }

        $this->get(route('home'))->assertOk()->assertDontSee('id="app-preview"', false);
        $this->get(route('admin.settings.landing-media.edit'))->assertOk()->assertSee('name="landing_reset[catalog]"', false);

        $this->put(route('admin.settings.landing-media.update'), ['landing_reset' => ['catalog' => '1']])
            ->assertSessionHasNoErrors();
        $this->get(route('home'))->assertOk()->assertSee('/images/docs/catalog.webp', false);
        $this->assertSame(['slot-catalog'], array_keys(LandingMedia::slides(LandingMedia::slots())));
    }

    public function test_legacy_sample_paths_resolve_to_moved_files_for_home_and_admin(): void
    {
        Setting::put(LandingMedia::key('catalog'), url('/landing/catalog.webp').'?preview=1');
        Setting::put(LandingMedia::key('video'), '/landing/store-demo.mp4');
        LandingMedia::saveItem('c903e3b5-44b8-4bda-ad90-ceec2cb28feb', ['kind' => 'image', 'path' => '/landing/product.webp?gallery=1']);

        $this->assertSame('/images/docs/catalog.webp', LandingMedia::localLandingMediaPath(url('/landing/catalog.webp').'?preview=1'));
        $this->assertSame('https://example.org/landing/catalog.webp', LandingMedia::normalizeSource('https://example.org/landing/catalog.webp'));
        $this->get(route('home'))->assertOk()
            ->assertSee('/images/docs/catalog.webp?preview=1', false)
            ->assertSee('/images/docs/product.webp?gallery=1', false)
            ->assertSee('/videos/store-demo.mp4', false)
            ->assertDontSee('/landing/store-demo.webp', false);

        $this->actingAs($this->makeUser());
        $this->get(route('admin.settings.landing-media.edit'))->assertOk()
            ->assertSee('/images/docs/catalog.webp?preview=1', false)
            ->assertSee('/images/docs/product.webp?gallery=1', false)
            ->assertSee('/videos/store-demo.mp4', false);
        $this->put(route('admin.settings.landing-media.update'), ['landing_source' => ['video' => '/landing/store-demo.mp4']])
            ->assertSessionHasNoErrors();
        $this->assertSame('/videos/store-demo.mp4', Setting::get(LandingMedia::key('video')));
    }

    public function test_docs_gallery_import_preserves_order_and_skips_existing_images_on_rerun(): void
    {
        $public = public_path();
        $disk = Storage::fake('public');
        $sample = file_get_contents(public_path('images/docs/catalog.webp'));
        $adminUpload = 'landing-gallery-62a5f2c1-87c2-4c17-bd34-536c606c820b.webp';
        foreach (['image10.webp', 'image2.webp', 'catalog.webp', 'landing-poster-unused.webp', $adminUpload] as $file) {
            $disk->put('images/docs/'.$file, $sample);
        }
        $disk->put('images/docs/not-an-image.png', 'invalid image');
        $legacyId = 'fb6b6a81-adfc-4d5b-9ff6-5505496051ba';
        $uploadId = 'fff4d85f-8653-45f8-af16-ffb404871a2b';
        Setting::put(LandingMedia::GALLERY_KEY, json_encode([$legacyId => ['path' => '/landing/catalog.webp']]));
        LandingMedia::saveItem($uploadId, ['kind' => 'image', 'source_url' => url('/images/docs/'.$adminUpload).'?preview=1']);
        $order = ['gallery-'.$uploadId, 'slot-product', 'gallery-'.$legacyId, 'slot-video', 'slot-catalog'];
        LandingMedia::saveOrder($order);

        $this->app->usePublicPath($disk->path(''));
        try {
            $this->artisan('landing:import-docs-images')->expectsOutput('Imported 2 docs gallery images.')->assertSuccessful();
            $items = array_diff_key(LandingMedia::gallery(), array_flip([$legacyId, $uploadId]));
            $this->assertSame(['/images/docs/image2.webp', '/images/docs/image10.webp'], array_column($items, 'path'));
            $this->assertSame(['عکس ۱', 'عکس ۲'], array_column($items, 'caption'));
            $stored = json_decode(Setting::get(LandingMedia::GALLERY_KEY), true);
            foreach ($items as $id => $item) {
                $this->assertSame($item, $stored[$id]);
                $this->assertSame($item, json_decode(Setting::get(LandingMedia::itemKey($id)), true));
                $order[] = 'gallery-'.$id;
            }
            $this->assertSame($order, array_keys(LandingMedia::slides(LandingMedia::slots())));
            $this->artisan('landing:import-docs-images')->expectsOutput('No new docs gallery images to import.')->assertSuccessful();
            $this->assertCount(4, LandingMedia::gallery());

            $disk->put('images/docs/image12.webp', $sample);
            $this->artisan('landing:import-docs-images')->expectsOutput('Imported 1 docs gallery images.')->assertSuccessful();
            $this->assertContains('عکس ۳', array_column(LandingMedia::gallery(), 'caption'));

            $id = array_key_first($items);
            $this->actingAs($this->makeUser())->delete(route('admin.settings.landing-media.destroy', ['item' => $id]))->assertRedirect();
            $this->assertArrayNotHasKey($id, LandingMedia::gallery());
            $this->assertTrue($disk->exists('images/docs/image2.webp'));
        } finally {
            $this->app->usePublicPath($public);
        }
    }

    public function test_legacy_media_is_not_lost_and_unowned_files_are_not_deleted(): void
    {
        $legacyId = 'ea303cc5-f566-4ad4-a90c-50fcbd854e34';
        $delete = route('admin.settings.landing-media.destroy', ['item' => $legacyId]);
        $this->delete($delete)->assertRedirect(route('login'));
        $this->actingAs($this->makeUser());
        $unownedPath = '/images/docs/docs-image.webp';
        $legacyWide = '/images/docs/landing-wide-66b5d6ee-a9b8-423b-9841-4e146134b7f2.webp';
        Setting::put(LandingMedia::GALLERY_KEY, json_encode([$legacyId => ['path' => $unownedPath, 'caption' => 'تصویر قبلی']]));
        Setting::put(LandingMedia::key('wide'), $legacyWide);

        $this->assertSame([$legacyId, 'wide'], array_keys(LandingMedia::gallery()));
        $this->get(route('home'))->assertOk()->assertSee($legacyWide, false)->assertSee($unownedPath, false);
        $this->get(route('admin.settings.landing-media.edit'))->assertOk()->assertSee($legacyWide, false)->assertSee($unownedPath, false);

        $publicPath = public_path();
        $disk = Storage::fake('public');
        $disk->put(ltrim($unownedPath, '/'), 'not owned by the gallery');
        $disk->put(ltrim($legacyWide, '/'), 'former wide slot');
        $this->app->usePublicPath($disk->path(''));
        try {
            $this->delete($delete)->assertRedirect(route('admin.settings.landing-media.edit').'#landing-media-order');
            $this->assertSame(['wide'], array_keys(LandingMedia::gallery()));
            $this->delete(route('admin.settings.landing-media.destroy', ['item' => 'wide']))->assertRedirect();
        } finally {
            $this->app->usePublicPath($publicPath);
        }
        $this->delete($delete)->assertNotFound();
        $disk->assertExists(ltrim($unownedPath, '/'));
        $disk->assertMissing(ltrim($legacyWide, '/'));
        $this->assertSame([], LandingMedia::gallery());
    }

    public function test_landing_media_can_reuse_local_files_without_uploading_or_owning_them(): void
    {
        $this->actingAs($this->makeUser());
        $endpoint = route('admin.settings.landing-media.update');
        $publicPath = public_path();
        $disk = Storage::fake('public');
        $image = '/images/docs/existing.webp';
        $video = '/videos/existing-video.mp4';
        $destination = 'https://example.com/details';
        $disk->put(ltrim($image, '/'), 'existing image');
        $disk->put(ltrim($video, '/'), 'existing video');

        $this->app->usePublicPath($disk->path(''));
        try {
            $this->put($endpoint, [
                'landing_source' => ['catalog' => $image, 'video' => url($video)],
                'landing_caption' => ['video' => 'متن ویدیوی وسط'],
                'landing_link' => ['video' => $destination],
                'landing_gallery_complete' => '1',
                'landing_gallery' => [
                    ['kind' => 'image', 'source_url' => $image, 'caption' => 'تصویر موجود', 'link_url' => $destination],
                    ['kind' => 'video', 'source_url' => $video, 'caption' => 'ویدیوی موجود', 'link_url' => $destination],
                ],
            ])->assertSessionHasNoErrors();
            $this->assertSame($image, Setting::get(LandingMedia::key('catalog')));
            $this->assertSame($video, Setting::get(LandingMedia::key('video')));
            $gallery = LandingMedia::gallery();
            $this->assertSame([$image, $video], array_values(array_map(LandingMedia::gallerySource(...), $gallery)));
            foreach ($gallery as $item) {
                $this->assertNull($item['path']);
                $this->assertSame($destination, $item['link_url']);
            }
            $this->assertCount(2, $disk->allFiles());
        } finally {
            $this->app->usePublicPath($publicPath);
        }

        $this->get(route('home'))->assertOk()
            ->assertSee('href="'.$destination.'"', false)
            ->assertSee('data-caption="ویدیوی موجود"', false);
        $partial = $this->get(route('home'), ['X-Docs-Partial' => '1'])->assertOk()->json('html');
        $this->assertStringContainsString('data-caption="تصویر موجود"', $partial);
        $this->assertStringContainsString($video, $partial);

        $this->app->usePublicPath($disk->path(''));
        try {
            foreach (array_keys($gallery) as $id) {
                $this->delete(route('admin.settings.landing-media.destroy', ['item' => $id]))->assertRedirect();
            }
            $disk->assertExists([ltrim($image, '/'), ltrim($video, '/')]);
        } finally {
            $this->app->usePublicPath($publicPath);
        }
    }

    public function test_saving_landing_metadata_preserves_unchanged_source_addresses(): void
    {
        $this->actingAs($this->makeUser());
        $slotSource = '/videos/missing-slot-video.mp4';
        $gallerySource = '/videos/missing-gallery-video.mp4';
        $itemId = 'ad18a192-7c20-40cc-a18a-93acc864699e';
        Setting::put(LandingMedia::key('video'), $slotSource);
        LandingMedia::saveItem($itemId, [
            'kind' => 'video',
            'path' => $gallerySource,
            'link_url' => 'https://example.com/details',
        ]);

        $this->put(route('admin.settings.landing-media.update'), [
            'landing_source' => ['video' => $slotSource, 'product' => LandingMedia::SLOTS['product']['default']],
            'landing_caption' => ['video' => 'متن جدید'],
            'landing_gallery_complete' => '1',
            'landing_gallery' => [$itemId => ['source_url' => $gallerySource, 'link_url' => '']],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $item = LandingMedia::gallery()[$itemId];
        $this->assertSame($slotSource, Setting::get(LandingMedia::key('video')));
        $this->assertNull(Setting::get(LandingMedia::key('product')));
        $this->assertSame('متن جدید', Setting::get(LandingMedia::captionKey('video')));
        $this->assertSame($gallerySource, $item['path']);
        $this->assertNull($item['source_url']);
        $this->assertNull($item['link_url']);
    }

    public function test_editing_gallery_portrait_video_metadata_preserves_portrait_placement(): void
    {
        $this->actingAs($this->makeUser());
        $itemId = 'ad18a192-7c20-40cc-a18a-93acc864699e';
        $slideId = 'gallery-'.$itemId;
        $source = '/videos/custom-portrait.mp4';
        $caption = 'Updated portrait video';
        $link = 'https://example.com/new-details';
        LandingMedia::saveItem($itemId, [
            'kind' => 'video',
            'source_url' => $source,
            'portrait_video' => true,
            'caption' => 'Original portrait video',
            'link_url' => 'https://example.com/old-details',
        ]);

        $this->put(route('admin.settings.landing-media.update'), [
            'landing_gallery_complete' => '1',
            'landing_gallery' => [$itemId => ['kind' => 'video', 'source_url' => $source, 'caption' => $caption, 'link_url' => $link]],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertTrue(LandingMedia::gallery()[$itemId]['portrait_video'] ?? false);
        $this->get(route('home'))->assertOk()
            ->assertViewHas('landingPortraitSlides', fn (array $slides) => isset($slides[$slideId]))
            ->assertViewHas('landingStageSlides', fn (array $slides) => ! isset($slides[$slideId]))
            ->assertSeeInOrder(['data-portrait-track>', 'data-caption="'.$caption.'"', 'src="'.asset($source).'"', 'href="'.$link.'"'], false);
    }

    public function test_gallery_caption_reindex_uses_saved_order_and_preserves_media(): void
    {
        $legacyId = '66b5d6ee-a9b8-423b-9841-4e146134b7f2';
        $imageId = 'bd18a192-7c20-40f3-9641-3c0f3dc27484';
        $videoId = 'ad18a192-7c20-40cc-a18a-93acc864699e';
        $legacy = ['path' => '/images/docs/catalog.webp', 'caption' => 'عکس اول'];
        $image = ['kind' => 'image', 'source_url' => '/images/docs/product.webp', 'alt' => 'توضیح تصویر', 'link_url' => 'https://example.com/details'];
        $video = ['kind' => 'video', 'source_url' => '/videos/other.mp4', 'poster' => '/images/docs/catalog.webp', 'caption' => 'ویدیوی دیگر'];
        Setting::put(LandingMedia::GALLERY_KEY, json_encode([$legacyId => $legacy, $imageId => $legacy], JSON_THROW_ON_ERROR));
        LandingMedia::saveItem($imageId, $image);
        LandingMedia::saveItem($videoId, $video);
        $order = ['slot-video', 'gallery-'.$imageId, 'slot-catalog', 'gallery-'.$legacyId, 'gallery-'.$videoId, 'slot-product'];
        LandingMedia::saveOrder($order);

        $this->artisan('landing:reindex-gallery-captions')
            ->expectsOutput('Gallery captions reindexed (images: 4, sample videos: 1).')
            ->assertSuccessful();

        $items = LandingMedia::gallery();
        $this->assertSame($image + ['caption' => 'عکس ۱'], $items[$imageId]);
        $this->assertSame(array_replace($legacy, ['caption' => 'عکس ۳', 'kind' => 'image']), $items[$legacyId]);
        $this->assertSame($video, $items[$videoId]);
        $slides = LandingMedia::slides(LandingMedia::slots(), $items);
        $this->assertSame($order, array_keys($slides));
        $captions = ['ویدیوی اول', 'عکس ۱', 'عکس ۲', 'عکس ۳', 'ویدیوی دیگر', 'عکس ۴'];
        $this->assertSame($captions, array_column($slides, 'caption'));

        $this->artisan('landing:reindex-gallery-captions')->assertSuccessful();
        $this->assertSame($slides, LandingMedia::slides(LandingMedia::slots()));
        $home = $this->get(route('home'))->assertOk()->getContent();
        $this->assertLandingSlideOrder($home, array_map(fn ($caption) => 'data-caption="'.$caption.'"', $captions));
        $this->actingAs($this->makeUser())->get(route('admin.settings.landing-media.edit'))->assertOk()
            ->assertSee('value="ویدیوی اول"', false)
            ->assertSee('value="عکس ۳"', false);
    }

    public function test_landscape_docs_images_render_in_the_lower_gallery(): void
    {
        $publicPath = public_path();
        $disk = Storage::fake('public');
        $file = UploadedFile::fake()->image('landscape.jpg', 640, 360);
        $disk->put('images/docs/landscape.jpg', $file->getContent());
        $disk->put('images/stage.jpg', $file->getContent());
        LandingMedia::saveItem('wide-docs', ['kind' => 'image', 'path' => '/images/docs/landscape.jpg', 'caption' => 'تصویر عریض گالری']);
        LandingMedia::saveItem('wide-stage', ['kind' => 'image', 'path' => '/images/stage.jpg', 'caption' => 'تصویر عریض دمو']);

        $this->app->usePublicPath($disk->path(''));
        try {
            $html = $this->get(route('home'), ['X-Docs-Partial' => '1'])->assertOk()->json('html');
            $this->assertMatchesRegularExpression('/class="landing-media-stage".*?data-caption="تصویر عریض دمو".*?data-portrait-track>.*?<figure class="landing-slide is-landscape"[^>]*data-caption="تصویر عریض گالری"[^>]*data-gallery-ratio="1\.77\d+"/s', $html);
        } finally {
            $this->app->usePublicPath($publicPath);
        }
    }

    public function test_admin_can_order_default_and_gallery_slides_together(): void
    {
        $endpoint = route('admin.settings.landing-media.order');
        $tab = route('admin.settings.landing-media.edit');
        $this->put($endpoint)->assertRedirect(route('login'));
        $this->actingAs($this->makeUser());

        $image = '66b5d6ee-a9b8-423b-9841-4e146134b7f2';
        $video = 'ad18a192-7c20-40cc-a18a-93acc864699e';
        LandingMedia::saveItem($image, [
            'kind' => 'image',
            'source_url' => '/images/docs/catalog.webp',
            'caption' => 'تصویر گالری',
            'link_url' => 'https://example.com/details',
        ]);
        LandingMedia::saveItem($video, ['kind' => 'video', 'source_url' => '/videos/store-demo.mp4', 'caption' => 'ویدیوی گالری']);

        $this->assertLandingSlideOrder($this->get(route('home'))->assertOk()->getContent(), ['data-caption="ویدیوی صفحه فلاتر"', 'data-caption="عکس دوم"']);

        $order = ['gallery-'.$image, 'gallery-'.$video, 'slot-catalog', 'slot-product', 'slot-video'];
        $this->from($tab)->put($endpoint, ['landing_order' => array_slice($order, 1)])
            ->assertRedirect($tab)->assertSessionHasErrors('landing_order');
        $this->put($endpoint, ['landing_order' => ['slot-video', ...$order]])
            ->assertSessionHasErrors('landing_order.0');
        $this->put($endpoint, ['landing_order' => $order])->assertRedirect($tab.'#landing-media-order')->assertSessionHasNoErrors();
        $admin = $this->get($tab)
            ->assertSeeInOrder(array_map(fn ($id) => 'data-media-order-item="'.$id.'"', $order), false)
            ->assertSee('۵ رسانه (۳ تصویر و ۲ ویدیو)')
            ->assertSee('name="landing_order[]" value="slot-video" form="landing-media-order-form"', false);
        $this->assertSame(1, substr_count($admin->getContent(), 'ویدیوی گالری</strong>'));
        $this->assertSame(1, substr_count($admin->getContent(), 'تصویر گالری</strong>'));

        $home = $this->get(route('home'))->assertOk()
            ->assertSeeInOrder(['data-portrait-track', 'data-caption="تصویر گالری"'], false)
            ->assertSee('href="https://example.com/details"', false);
        $this->assertLandingSlideOrder($home->getContent(), ['data-caption="تصویر گالری"', 'data-caption="ویدیوی گالری"', 'data-caption="عکس اول"']);
        $partial = $this->get(route('home'), ['X-Docs-Partial' => '1'])->assertOk()->json('html');
        $this->assertLandingSlideOrder($partial, ['data-caption="تصویر گالری"', 'data-caption="ویدیوی گالری"', 'data-caption="عکس اول"']);

        $this->delete(route('admin.settings.landing-media.destroy', ['item' => $image]))->assertRedirect();
        $newImage = 'bd18a192-7c20-40cc-a18a-93acc864699e';
        LandingMedia::saveItem($newImage, ['kind' => 'image', 'source_url' => '/images/docs/product.webp']);
        $this->assertSame([...array_slice($order, 1), 'gallery-'.$newImage], array_keys(LandingMedia::slides(LandingMedia::slots())));
        $this->assertLandingSlideOrder($this->get(route('home'))->assertOk()->getContent(), ['data-caption="ویدیوی گالری"', 'data-caption="عکس اول"']);
    }

    public function test_portrait_thumbnail_upload_replacement_and_deletion_preserve_the_video(): void
    {
        $slide = 'slot-video';
        $endpoint = route('admin.settings.landing-media.portrait-poster', ['slide' => $slide]);
        $tab = route('admin.settings.landing-media.edit');
        $anchor = $tab.'#landing-media-row-'.$slide;
        $this->put($endpoint)->assertRedirect(route('login'));
        $this->delete($endpoint)->assertRedirect(route('login'));
        $this->actingAs($this->makeUser());

        $disk = Storage::fake('public');
        $publicPath = public_path();
        $video = LandingMedia::SLOTS['video']['default'];
        $disk->put(ltrim($video, '/'), file_get_contents($publicPath.$video));
        $upload = fn (UploadedFile $file) => $this->from($tab)->put($endpoint, ['portrait_poster_file' => [$slide => $file]]);

        $this->app->usePublicPath($disk->path(''));
        try {
            $upload(UploadedFile::fake()->image('portrait.png', 90, 160))->assertRedirect($anchor)->assertSessionHasNoErrors();
            $poster = LandingMedia::portraitPosters()[$slide];
            $this->assertStringStartsWith('/images/docs/landing-poster-', $poster);
            $disk->assertExists(ltrim($poster, '/'));
            $upload(UploadedFile::fake()->create('not-an-image.mp4', 2, 'video/mp4'))->assertSessionHasErrors('portrait_poster_file.'.$slide);
            $this->assertSame($poster, LandingMedia::portraitPosters()[$slide]);
            $disk->assertExists(ltrim($poster, '/'));

            $this->app->usePublicPath($publicPath);
            $this->get($tab)->assertOk()->assertSee('src="'.asset($poster).'"', false)->assertSee('حذف تصویر بندانگشتی');
            $home = $this->get('/')->assertOk()->getContent();
            $attribute = 'data-video-poster="'.asset($poster).'"';
            $this->assertMatchesRegularExpression('/data-portrait-track>.*?<video[^>]*'.preg_quote($attribute, '/').'/s', $home);
            $this->assertStringNotContainsString(' poster="', $home);
            $this->assertStringContainsString($attribute, $this->get('/', ['X-Docs-Partial' => '1'])->assertOk()->json('html'));
            $this->app->usePublicPath($disk->path(''));

            $upload(UploadedFile::fake()->image('replacement.jpg'))->assertRedirect($anchor)->assertSessionHasNoErrors();
            $replacement = LandingMedia::portraitPosters()[$slide];
            $this->assertNotSame($poster, $replacement);
            $disk->assertMissing(ltrim($poster, '/'));
            $disk->assertExists(ltrim($replacement, '/'));

            $this->delete($endpoint)->assertRedirect($anchor)->assertSessionHas('success');
            $disk->assertMissing(ltrim($replacement, '/'));
            $disk->assertExists(ltrim($video, '/'));
            $this->assertSame([], LandingMedia::portraitPosters());
        } finally {
            $this->app->usePublicPath($publicPath);
        }
        $this->get('/')->assertOk()->assertDontSee('data-video-poster', false)->assertSee($video, false);
    }

    public function test_only_the_first_three_portraits_support_thumbnails_even_when_they_are_images(): void
    {
        $this->actingAs($this->makeUser());
        $tab = route('admin.settings.landing-media.edit');
        $update = route('admin.settings.landing-media.update');
        $landscape = 'c82fa67b-87ab-463b-bc62-be16ca1b459b';
        $image = '14be5033-dda1-4da8-9f2b-3fb367e4d13f';
        $later = 'cc2dc8fd-12c9-4d8a-a555-e90a79986950';
        $posterRoute = fn (string $id) => route('admin.settings.landing-media.portrait-poster', ['slide' => $id]);
        $upload = fn (string $id, array $headers = []) => $this->put($posterRoute($id), [
            'portrait_poster_file' => [$id => UploadedFile::fake()->image('portrait.jpg')],
        ], $headers);

        LandingMedia::saveItem($landscape, ['kind' => 'video', 'source_url' => 'https://example.test/landscape.mp4']);
        LandingMedia::saveItem($image, ['kind' => 'image', 'source_url' => '/images/docs/catalog.webp', 'caption' => 'Indexed portrait']);
        LandingMedia::saveItem($later, ['kind' => 'video', 'source_url' => '/videos/store-demo.mp4']);
        $order = ['gallery-'.$landscape, 'slot-video', 'slot-product', 'gallery-'.$image, 'gallery-'.$later, 'slot-catalog'];
        LandingMedia::saveOrder($order);

        $admin = $this->get($tab)->assertOk()->getContent();
        $this->assertSame(3, substr_count($admin, 'name="portrait_poster_file['));
        foreach (array_slice($order, 1, 3) as $id) {
            $this->assertStringContainsString('name="portrait_poster_file['.$id.']"', $admin);
        }

        $disk = Storage::fake('public');
        $publicPath = public_path();
        $this->app->usePublicPath($disk->path(''));
        try {
            foreach (['gallery-'.$landscape, 'gallery-'.$later, 'slot-catalog'] as $id) {
                $upload($id, ['Accept' => 'application/json'])->assertNotFound();
                $this->delete($posterRoute($id), [], ['Accept' => 'application/json'])->assertNotFound();
            }
            $this->put($update, ['landing_portrait_video' => 'slot-catalog'])->assertSessionHasErrors('landing_portrait_video');
            $upload('slot-product')->assertSessionHas('success');
            $upload('gallery-'.$image)->assertSessionHas('success');
            $posters = LandingMedia::portraitPosters();
            $this->assertCount(2, $posters);
            $html = $this->get('/', ['X-Docs-Partial' => '1'])->assertOk()->json('html');
            $this->assertStringContainsString('data-image-src="'.asset('/images/docs/product.webp').'"', $html);
            $this->assertStringNotContainsString('data-video-poster', $html);
            foreach ($posters as $poster) {
                $this->assertStringNotContainsString($poster, $html);
                $disk->assertExists(ltrim($poster, '/'));
            }

            $this->put($update, [
                'landing_portrait_video' => 'slot-product',
                'landing_source' => ['product' => '/images/docs/product.webp'],
            ])->assertSessionHasErrors('landing_portrait_video');
            $this->put($update, [
                'landing_portrait_video' => 'slot-product',
                'landing_media' => ['product' => UploadedFile::fake()->create('portrait.mp4', 2, 'video/mp4')],
            ])->assertSessionHasNoErrors();
            $this->put($update, [
                'landing_portrait_video' => 'gallery-'.$image,
                'landing_gallery_complete' => '1',
                'landing_gallery' => [$image => ['kind' => 'image', 'file' => UploadedFile::fake()->create('portrait.webm', 2, 'video/webm')]],
            ])->assertSessionHasNoErrors();

            $portraitHtml = $this->get('/', ['X-Docs-Partial' => '1'])->assertOk()->json('html');
            $this->assertSame(2, substr_count($portraitHtml, 'data-portrait-video'));
            foreach ($posters as $poster) {
                $this->assertStringContainsString('data-video-poster="'.asset($poster).'"', $portraitHtml);
            }

            $this->put(route('admin.settings.landing-media.order'), ['landing_order' => [$order[0], $order[1], $order[2], $order[4], $order[3], $order[5]]])
                ->assertSessionHasNoErrors();
            $reordered = $this->get('/', ['X-Docs-Partial' => '1'])->assertOk()->json('html');
            $this->assertStringNotContainsString($posters['gallery-'.$image], $reordered);
            $disk->assertExists(ltrim($posters['gallery-'.$image], '/'));

            $galleryVideo = LandingMedia::gallerySource(LandingMedia::gallery()[$image]);
            $slotVideo = LandingMedia::slots()['product']['url'];
            $this->delete(route('admin.settings.landing-media.destroy', ['item' => $image]))->assertSessionHas('success');
            $this->delete(route('admin.settings.landing-media.slot.destroy', ['slot' => 'product']))->assertSessionHas('success');
            $disk->assertMissing(array_map(fn (string $path) => ltrim($path, '/'), [...array_values($posters), $galleryVideo, $slotVideo]));
            $this->assertSame([], LandingMedia::portraitPosters());
        } finally {
            $this->app->usePublicPath($publicPath);
        }
    }

    public function test_portrait_thumbnail_cleanup_never_deletes_shared_or_preset_assets(): void
    {
        $this->actingAs($this->makeUser());
        $disk = Storage::fake('public');
        $publicPath = public_path();
        $preset = LandingMedia::SLOTS['catalog']['default'];
        $disk->put(ltrim($preset, '/'), file_get_contents($publicPath.$preset));
        $slide = 'slot-video';
        $endpoint = route('admin.settings.landing-media.portrait-poster', ['slide' => $slide]);
        $this->app->usePublicPath($disk->path(''));
        try {
            Setting::put(LandingMedia::portraitPosterKey($slide), $preset);
            $this->put($endpoint, ['portrait_poster_file' => [$slide => UploadedFile::fake()->image('portrait.png')]])->assertSessionHas('success');
            $disk->assertExists(ltrim($preset, '/'));

            $poster = LandingMedia::portraitPosters()[$slide];
            LandingMedia::saveItem('c82fa67b-87ab-463b-bc62-be16ca1b459b', [
                'kind' => 'video', 'source_url' => 'https://example.test/landscape.mp4', 'poster' => $poster,
            ]);
            $this->delete($endpoint)->assertSessionHas('success');
            $disk->assertExists(ltrim($poster, '/'));
            $this->assertSame([], LandingMedia::portraitPosters());
        } finally {
            $this->app->usePublicPath($publicPath);
        }
    }

    public function test_gallery_video_thumbnail_upload_preserves_video_and_cleans_up_replaced_files(): void
    {
        $this->actingAs($this->makeUser());
        $publicPath = public_path();
        $disk = Storage::fake('public');
        $this->app->usePublicPath($disk->path(''));
        $save = fn (string $id, array $row) => $this->put(route('admin.settings.landing-media.update'), [
            'landing_gallery_complete' => '1',
            'landing_gallery' => [$id => $row],
        ])->assertRedirect()->assertSessionHasNoErrors();

        try {
            $save('new-1', [
                'kind' => 'video',
                'file' => UploadedFile::fake()->create('demo.mp4', 2, 'video/mp4'),
                'poster_file' => UploadedFile::fake()->image('poster.png', 300, 2600),
                'poster_width' => '300',
                'poster_height' => '600',
                'poster_padding_top' => '12',
                'poster_padding_right' => '0',
                'poster_margin_top' => '-45',
                'poster_margin_left' => '16',
            ]);
            $gallery = LandingMedia::gallery();
            $id = array_key_first($gallery);
            $item = $gallery[$id];
            $video = LandingMedia::gallerySource($item);
            $poster = $item['poster'];
            $this->assertStringStartsWith('/images/docs/landing-poster-', $poster);
            $disk->assertExists(ltrim($poster, '/'));
            $this->assertSame(300, $item['poster_width']);
            $this->assertSame(600, $item['poster_height']);
            $this->assertSame(['top' => 12, 'right' => 0, 'bottom' => null, 'left' => null], $item['poster_padding']);
            $this->assertSame(['top' => -45, 'right' => null, 'bottom' => null, 'left' => 16], $item['poster_margin']);

            $this->app->usePublicPath($publicPath);
            $this->get(route('admin.settings.landing-media.edit'))->assertOk()
                ->assertSee('name="landing_gallery[__row__][poster_file]"', false)
                ->assertSee('name="landing_gallery['.$id.'][poster_clear]" value="1"', false)
                ->assertSee('src="'.asset($poster).'"', false);
            $this->app->usePublicPath($disk->path(''));

            $save($id, ['caption' => 'Updated', 'poster_url' => '']);
            $this->assertSame(array_replace($item, ['caption' => 'Updated']), LandingMedia::gallery()[$id]);

            $save($id, ['poster_file' => UploadedFile::fake()->image('replacement.png'), 'poster_margin_right' => '20']);
            $updated = LandingMedia::gallery()[$id];
            $replacement = $updated['poster'];
            $disk->assertMissing(ltrim($poster, '/'));
            $disk->assertExists(ltrim($replacement, '/'));
            $this->assertSame($video, LandingMedia::gallerySource($updated));
            $this->assertSame(600, $updated['poster_height']);
            $this->assertSame(['top' => -45, 'right' => 20, 'bottom' => null, 'left' => 16], $updated['poster_margin']);

            $save($id, ['poster_clear' => '1', 'poster_width' => '300']);
            $cleared = LandingMedia::gallery()[$id];
            $disk->assertMissing(ltrim($replacement, '/'));
            $this->assertNull($cleared['poster']);
            $this->assertNull($cleared['poster_width']);
            $this->assertSame($video, LandingMedia::gallerySource($cleared));

            $save($id, ['poster_file' => UploadedFile::fake()->image('delete.png')]);
            $finalPoster = LandingMedia::gallery()[$id]['poster'];
            $this->delete(route('admin.settings.landing-media.destroy', ['item' => $id]))->assertSessionHas('success');
            $disk->assertMissing([ltrim($finalPoster, '/'), ltrim($video, '/')]);
            $this->assertSame([], LandingMedia::gallery());
        } finally {
            $this->app->usePublicPath($publicPath);
        }
    }

    public function test_gallery_thumbnail_urls_are_validated_and_never_owned(): void
    {
        $this->actingAs($this->makeUser());
        $publicPath = public_path();
        $disk = Storage::fake('public');
        $local = '/images/docs/landing-poster-66b5d6ee-a9b8-423b-9841-4e146134b7f2.png';
        $remote = 'http://example.com/video-thumbnail.png';
        $disk->put(ltrim($local, '/'), 'existing file');
        $this->app->usePublicPath($disk->path(''));
        $save = fn (string $id, array $row) => $this->put(route('admin.settings.landing-media.update'), [
            'landing_gallery_complete' => '1',
            'landing_gallery' => [$id => $row],
        ]);

        try {
            $save('new-1', ['kind' => 'video', 'source_url' => 'https://example.com/demo.mp4', 'poster_url' => url($local)])
                ->assertSessionHasNoErrors();
            $id = array_key_first(LandingMedia::gallery());
            $this->assertSame($local, LandingMedia::gallery()[$id]['poster']);

            $save($id, ['poster_url' => 'javascript:alert(1)'])->assertSessionHasErrors('landing_gallery.'.$id.'.poster_url');
            $save($id, ['poster_width' => '2401', 'poster_padding_left' => '-1', 'poster_margin_bottom' => '-501'])
                ->assertSessionHasErrors(['landing_gallery.'.$id.'.poster_width', 'landing_gallery.'.$id.'.poster_padding_left', 'landing_gallery.'.$id.'.poster_margin_bottom']);
            $save('new-2', ['kind' => 'image', 'poster_url' => $local])->assertSessionHasErrors('landing_gallery.new-2.poster_url');

            $save($id, ['poster_url' => $remote])->assertSessionHasNoErrors();
            $this->assertSame($remote, LandingMedia::gallery()[$id]['poster']);
            $disk->assertExists(ltrim($local, '/'));
            $save($id, ['poster_url' => $local])->assertSessionHasNoErrors();
            $this->delete(route('admin.settings.landing-media.destroy', ['item' => $id]))->assertSessionHas('success');
            $disk->assertExists(ltrim($local, '/'));
        } finally {
            $this->app->usePublicPath($publicPath);
        }
    }

    public function test_landing_gallery_rejects_incomplete_or_invalid_rows(): void
    {
        $this->actingAs($this->makeUser());
        $endpoint = route('admin.settings.landing-media.update');

        $this->put($endpoint, [
            'landing_gallery_complete' => '1',
            'landing_gallery' => [
                ['file' => UploadedFile::fake()->create('unsupported.svg', 2, 'image/svg+xml')],
                ['image_url' => 'http://example.com/image.webp', 'link_url' => 'ftp://example.com/details'],
            ],
        ])->assertSessionHasErrors(['landing_gallery.0.file', 'landing_gallery.1.image_url', 'landing_gallery.1.link_url']);
        $this->put($endpoint, [
            'landing_gallery_complete' => '1',
            'landing_gallery' => [['alt' => 'تصویر']],
        ])->assertSessionHasErrors('landing_gallery.0.file');
        $this->put($endpoint, [
            'landing_gallery' => [['image_url' => 'https://example.com/image.webp']],
        ])->assertSessionHasErrors('landing_gallery_complete');
        $this->put($endpoint, [
            'landing_gallery_complete' => '1',
            'landing_gallery' => [['kind' => 'video', 'file' => UploadedFile::fake()->create('not-video.webp', 2, 'image/webp')]],
        ])->assertSessionHasErrors('landing_gallery.0.file');
        $this->put($endpoint, [
            'landing_gallery_complete' => '1',
            'landing_gallery' => [['kind' => 'video', 'image_url' => 'https://example.com/video.mp4']],
        ])->assertSessionHasErrors('landing_gallery.0.image_url');

        $this->put($endpoint, ['landing_link' => ['video' => 'javascript:alert(1)']])
            ->assertSessionHasErrors('landing_link.video');
        foreach (['//example.com/video.mp4', '/videos/%2e%2e/images/docs/catalog.webp', '/images/docs/catalog.webp', '/videos/missing.mp4'] as $source) {
            $this->put($endpoint, ['landing_source' => ['video' => $source]])
                ->assertSessionHasErrors('landing_source.video');
        }

        $this->assertSame([], LandingMedia::gallery());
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

    private function assertLandingSlideOrder(string $html, array $expected): void
    {
        preg_match_all('/<figure class="landing-slide"[^>]*data-gallery-order="(\d+)"[^>]*>.*?<\/figure>/s', $html, $matches, PREG_SET_ORDER);
        $slides = array_column($matches, 0, 1);
        ksort($slides);
        $ordered = implode("\n", $slides);

        $offset = 0;
        foreach ($expected as $fragment) {
            $position = strpos($ordered, $fragment, $offset);
            $this->assertNotFalse($position, 'Expected landing slide fragment in order: '.$fragment);
            $offset = $position + strlen($fragment);
        }
    }

    private function makeUser(): User
    {
        return User::factory()->create([
            'email' => 'owner@example.com',
            'password' => 'secret-password',
        ]);
    }
}
