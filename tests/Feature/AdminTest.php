<?php

namespace Tests\Feature;

use App\Models\DocGroup;
use App\Models\DocPage;
use App\Models\User;
use Database\Seeders\DocsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DocsSeeder::class);
    }

    public function test_guests_cannot_open_the_admin_panel(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/admin/pages')->assertRedirect(route('login'));
        $this->get('/admin/groups')->assertRedirect(route('login'));
        $this->get('/admin/login')->assertOk()->assertSeeText('پنل مدیریت مستندات');
    }

    public function test_admin_can_log_in_and_log_out(): void
    {
        $user = $this->makeUser();

        $this->post('/admin/login', [
            'email' => 'owner@example.com',
            'password' => 'secret-password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->get('/admin')->assertOk()->assertSeeText('داشبورد');

        $this->post('/admin/logout')->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_admin_header_uses_the_site_logo_and_keeps_the_tab_icon(): void
    {
        $logoUrl = asset('logo.svg').'?v='.filemtime(public_path('logo.svg'));

        $this->actingAs($this->makeUser())
            ->get('/admin')
            ->assertOk()
            ->assertSee('src="'.$logoUrl.'" class="admin-logo-image"', false)
            ->assertSee('<link rel="icon" href="'.asset('favicon.svg').'" type="image/svg+xml">', false);
    }

    public function test_invalid_credentials_show_the_persian_error(): void
    {
        $this->makeUser();

        $this->from('/admin/login')->post('/admin/login', [
            'email' => 'owner@example.com',
            'password' => 'wrong-password',
        ])->assertRedirect('/admin/login')->assertSessionHasErrors('email');

        $this->get('/admin/login')->assertSeeText('ایمیل یا رمز عبور درست نیست');
    }

    public function test_admin_can_create_update_publish_and_delete_content(): void
    {
        $this->actingAs($this->makeUser());

        $this->post('/admin/groups', [
            'title' => 'بخش آزمایشی',
            'slug' => 'test-group',
            'sort_order' => 99,
        ])->assertRedirect(route('admin.groups.index'));

        $group = DocGroup::where('slug', 'test-group')->firstOrFail();

        $this->post('/admin/pages', [
            'group_id' => $group->id,
            'title' => 'صفحه آزمایشی',
            'slug' => 'test-page',
            'summary' => 'خلاصه آزمایشی',
            'content' => "## عنوان داخلی\n\nمتن آزمایشی",
            'sort_order' => 10,
            'is_published' => '1',
        ])->assertRedirect(route('admin.pages.index'));

        $page = DocPage::where('slug', 'test-page')->firstOrFail();
        $this->get($page->url())->assertOk()->assertSeeText('عنوان داخلی');

        $this->put('/admin/pages/'.$page->id, [
            'group_id' => $group->id,
            'title' => 'صفحه ویرایش‌شده',
            'slug' => 'test-page',
            'summary' => 'پیش‌نویس',
            'content' => 'متن تازه',
            'sort_order' => 20,
        ])->assertRedirect(route('admin.pages.index'));

        $page->refresh();
        $this->assertFalse($page->is_published);
        $this->assertSame('صفحه ویرایش‌شده', $page->title);
        $this->get($page->url())->assertNotFound();
        $this->get('/admin/pages/'.$page->id.'/edit')->assertDontSeeText('مشاهده در سایت');

        $this->delete('/admin/pages/'.$page->id)->assertRedirect(route('admin.pages.index'));
        $this->assertDatabaseMissing('doc_pages', ['id' => $page->id]);

        $this->delete('/admin/groups/'.$group->id)->assertRedirect(route('admin.groups.index'));
        $this->assertDatabaseMissing('doc_groups', ['id' => $group->id]);
    }

    public function test_invalid_slug_is_rejected(): void
    {
        $this->actingAs($this->makeUser());
        $group = DocGroup::firstOrFail();

        $this->from('/admin/pages/create')->post('/admin/pages', [
            'group_id' => $group->id,
            'title' => 'عنوان معتبر',
            'slug' => 'bad slug!',
            'content' => 'متن',
            'is_published' => '1',
        ])->assertRedirect('/admin/pages/create')->assertSessionHasErrors('slug');
    }

    public function test_first_page_requires_a_group(): void
    {
        $this->actingAs($this->makeUser());
        DocPage::query()->delete();
        DocGroup::query()->delete();

        $this->get('/admin/pages/create')
            ->assertRedirect(route('admin.groups.create'))
            ->assertSessionHas('success');
    }

    public function test_editor_assets_load_only_on_page_forms(): void
    {
        $this->actingAs($this->makeUser());

        $this->get('/admin/pages/create')
            ->assertOk()
            ->assertSee('admin-editor-', false);

        $this->get('/admin/pages')
            ->assertOk()
            ->assertDontSee('admin-editor-', false);

        $this->get('/admin')
            ->assertOk()
            ->assertDontSee('admin-editor-', false);
    }

    public function test_cards_and_selected_guides_require_local_media_uploads(): void
    {
        $this->actingAs($this->makeUser());
        $cards = DocGroup::where('slug', 'cards')->firstOrFail();
        $start = DocGroup::where('slug', 'start')->firstOrFail();

        foreach ([
            [$cards, 'card-01-example', 'true'],
            [$cards, 'card-30-example', 'true'],
            [$cards, 'card-31-example', 'false'],
            [$start, 'card-03-example', 'false'],
        ] as [$group, $slug, $localOnly]) {
            $page = DocPage::create([
                'group_id' => $group->id,
                'slug' => $slug,
                'title' => 'Media storage check',
                'content' => 'Example content',
            ]);

            $this->get(route('admin.pages.edit', $page))
                ->assertOk()
                ->assertSee('data-media-local-only="'.$localOnly.'"', false);
        }

        foreach (['two-modes', 'search', 'cart', 'gateways', 'desktop-guide', 'faq', 'routes-overview'] as $slug) {
            $page = DocPage::where('slug', $slug)->firstOrFail();
            $this->get(route('admin.pages.edit', $page))
                ->assertOk()
                ->assertSee('data-media-local-only="true"', false);
        }

        $page = DocPage::where('slug', 'identity')->firstOrFail();
        $this->get(route('admin.pages.edit', $page))
            ->assertOk()
            ->assertSee('data-media-local-only="false"', false);

        $this->get(route('admin.pages.create'))
            ->assertOk()
            ->assertSee('data-media-local-only="false"', false);
    }

    public function test_markdown_survives_storage_and_dangerous_html_is_stripped(): void
    {
        $this->actingAs($this->makeUser());
        $group = DocGroup::firstOrFail();
        $markdown = "## تیتر آزمون\n\n**متن پررنگ**\n\n| سطر | مقدار |\n|---|---|\n| ۱ | ۲ |\n\n<script>alert('x')</script>";

        $this->post('/admin/pages', [
            'group_id' => $group->id,
            'title' => 'صفحه ادیتور',
            'slug' => 'editor-page',
            'summary' => 'آزمون Markdown',
            'content' => $markdown,
            'sort_order' => 10,
            'is_published' => '1',
        ])->assertRedirect(route('admin.pages.index'));

        $this->assertDatabaseHas('doc_pages', [
            'slug' => 'editor-page',
            'content' => $markdown,
        ]);

        $page = DocPage::where('slug', 'editor-page')->firstOrFail();
        $this->get($page->url())
            ->assertOk()
            ->assertSeeText('تیتر آزمون')
            ->assertDontSee('<script>', false);
    }

    public function test_validation_error_preserves_markdown_in_the_form(): void
    {
        $this->actingAs($this->makeUser());
        $group = DocGroup::firstOrFail();
        $markdown = "## بازیابی\n\n**متن باقی‌مانده**";

        $this->from('/admin/pages/create')->post('/admin/pages', [
            'group_id' => $group->id,
            'title' => 'عنوان معتبر',
            'slug' => 'bad slug!',
            'content' => $markdown,
        ])->assertRedirect('/admin/pages/create')->assertSessionHasErrors('slug');

        $this->get('/admin/pages/create')
            ->assertOk()
            ->assertSeeText('## بازیابی')
            ->assertSeeText('**متن باقی‌مانده**');
    }

    private function makeUser(): User
    {
        return User::factory()->create([
            'email' => 'owner@example.com',
            'password' => Hash::make('secret-password'),
        ]);
    }
}
