<?php

namespace Tests\Feature;

use App\Models\Changelog;
use App\Models\User;
use Database\Seeders\ChangelogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ChangelogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ChangelogSeeder::class);
    }

    public function test_changelog_page_renders_with_header_tabs_and_first_page(): void
    {
        $response = $this->get(route('changelog.index'));

        $response->assertOk()
            ->assertSeeText('تغییرات نسخه')
            ->assertSeeText('مستندات')
            // صفحهٔ اول: سه نسخهٔ جدیدتر
            ->assertSeeText('۴.۱.۲')
            ->assertSeeText('۴.۰.۰')
            ->assertSeeText('۳.۱۹.۱')
            // نسخه‌های صفحهٔ دوم نباید در رندر اولیه باشند
            ->assertDontSeeText('۳.۱۸.۲');
    }

    public function test_changelog_page_keeps_right_sidebar_and_hides_left_toc(): void
    {
        $response = $this->get(route('changelog.index'));

        // سایدبار راست سایت باید بماند
        $response->assertSee('id="sidebar"', false)
            ->assertSee('class="sidebar"', false);

        // ستون «در این صفحه» (سمت چپ) روی این مسیر حذف می‌شود
        $response->assertSee('changelog-route', false)
            ->assertDontSee('class="toc"', false);
    }

    public function test_changelog_page_is_rtl_and_centered(): void
    {
        $response = $this->get(route('changelog.index'));

        $response->assertSee('lang="fa" dir="rtl"', false)
            ->assertSee('changelog-page', false)
            ->assertSee('changelog-feed', false);
    }

    public function test_changelog_page_shows_version_pill_date_and_download_button(): void
    {
        $response = $this->get(route('changelog.index'));

        $response->assertSee('changelog-version-pill', false)
            ->assertSee('4.1.2', false)
            ->assertSee('changelog-date', false)
            ->assertSee('changelog-download-btn', false)
            ->assertSee('دانلود');
    }

    public function test_changelog_json_endpoint_returns_next_batch_and_has_more(): void
    {
        $response = $this->get(route('changelog.index', ['page' => 2]), [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json',
        ]);

        $response->assertOk();

        $data = $response->json();

        $this->assertArrayHasKey('html', $data);
        $this->assertArrayHasKey('next_page', $data);
        $this->assertArrayHasKey('has_more', $data);

        // صفحهٔ دوم هم باید نسخه‌های خودش را داشته باشد
        $this->assertStringContainsString('changelog-entry', $data['html']);
        $this->assertStringContainsString('3.18.2', $data['html']);

        // با ۸ نسخه و ۳ نسخه در هر صفحه، صفحهٔ سوم آخرین صفحه است
        $this->assertTrue($data['has_more']);
        $this->assertSame(3, $data['next_page']);

        $last = $this->get(route('changelog.index', ['page' => 3]), [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json',
        ])->json();

        $this->assertFalse($last['has_more']);
        $this->assertNull($last['next_page']);
        $this->assertStringContainsString('3.15.3', $last['html']);
    }

    public function test_unpublished_releases_are_not_shown(): void
    {
        Changelog::where('version', '4.1.2')->update(['is_published' => false]);

        $this->get(route('changelog.index'))->assertOk()->assertDontSeeText('۴.۱.۲');
    }

    public function test_admin_changelog_routes_require_authentication(): void
    {
        $this->get('/admin/changelogs')->assertRedirect(route('login'));
        $this->get('/admin/changelogs/create')->assertRedirect(route('login'));
        $this->post('/admin/changelogs', [])->assertRedirect(route('login'));
    }

    public function test_admin_can_create_update_and_delete_a_release(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->get('/admin/changelogs')->assertOk()->assertSeeText('نسخه‌ها');

        $this->actingAs($user)->get('/admin/changelogs/create')->assertOk()->assertSeeText('نسخه جدید');

        $this->actingAs($user)->post('/admin/changelogs', [
            'version' => '5.0.0',
            'title' => 'نسخه ۵.۰.۰',
            'released_at' => '2026-11-20',
            'content' => '## قابلیت‌های جدید',
            'is_published' => '1',
        ])->assertRedirect(route('admin.changelogs.index'));

        $created = Changelog::where('version', '5.0.0')->firstOrFail();

        $this->assertSame('نسخه ۵.۰.۰', $created->title);
        $this->assertTrue($created->is_published);
        $this->assertSame('2026-11-20', $created->released_at->toDateString());

        $this->actingAs($user)->put('/admin/changelogs/'.$created->id, [
            'version' => '5.0.1',
            'title' => 'نسخه ۵.۰.۱',
            'released_at' => '2026-11-25',
            'content' => '## اصلاحات',
            'is_published' => '1',
        ])->assertRedirect(route('admin.changelogs.index'));

        $this->assertSame('5.0.1', $created->fresh()->version);

        $this->actingAs($user)->delete('/admin/changelogs/'.$created->id)
            ->assertRedirect(route('admin.changelogs.index'));

        $this->assertNull(Changelog::find($created->id));
    }

    public function test_admin_changelog_form_validates_required_fields(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->post('/admin/changelogs', [])->assertSessionHasErrors([
            'version', 'title', 'released_at', 'content',
        ]);
    }

    private function makeUser(): User
    {
        return User::create([
            'name' => 'مدیر',
            'email' => 'owner@example.com',
            'password' => Hash::make('secret-password'),
        ]);
    }
}
