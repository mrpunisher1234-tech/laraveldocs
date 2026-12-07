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
        $this->seedHistoricalReleases();

        $response = $this->get(route('changelog.index'));

        $response->assertOk()
            ->assertSeeText('تغییرات نسخه')
            ->assertSeeText('مستندات')
            ->assertSeeText('۱.۰.۰')
            ->assertSeeText('۰.۹.۰')
            ->assertSeeText('۰.۸.۰')
            ->assertDontSeeText('۰.۶.۵');
    }

    public function test_changelog_page_keeps_right_sidebar_and_hides_left_toc(): void
    {
        $response = $this->get(route('changelog.index'));

        $response->assertSee('id="sidebar"', false)
            ->assertSee('class="sidebar"', false)
            ->assertSee('sidebar-mobile-nav', false)
            ->assertSee('changelog-route', false)
            ->assertDontSee('class="toc"', false);
    }

    public function test_changelog_page_is_rtl_and_centered(): void
    {
        $response = $this->get(route('changelog.index'));

        $response->assertSee('lang="fa" dir="rtl"', false)
            ->assertSee('changelog-page', false)
            ->assertSee('changelog-feed', false);
    }

    public function test_changelog_page_shows_persian_version_pill_date_and_download_dropdown_container(): void
    {
        $response = $this->get(route('changelog.index'));

        $response->assertSee('changelog-version-pill', false)
            ->assertSeeText('۱.۰.۰')
            ->assertSee('changelog-date', false)
            ->assertSee('data-changelog-download', false)
            ->assertSee('دانلود');
    }

    public function test_changelog_json_endpoint_returns_next_batch_and_has_more(): void
    {
        $this->seedHistoricalReleases();

        $response = $this->get(route('changelog.index', ['page' => 2]), [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json',
        ]);

        $response->assertOk();

        $data = $response->json();

        $this->assertArrayHasKey('html', $data);
        $this->assertArrayHasKey('next_page', $data);
        $this->assertArrayHasKey('has_more', $data);

        $this->assertStringContainsString('changelog-entry', $data['html']);
        $this->assertStringContainsString('0.6.5', $data['html']);
        $this->assertTrue($data['has_more']);
        $this->assertSame(3, $data['next_page']);

        $last = $this->get(route('changelog.index', ['page' => 3]), [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json',
        ])->json();

        $this->assertFalse($last['has_more']);
        $this->assertNull($last['next_page']);
        $this->assertStringContainsString('0.0.1', $last['html']);
    }

    public function test_changelog_partial_request_returns_fragment_for_soft_navigation(): void
    {
        $response = $this->get(route('changelog.index'), [
            'X-Docs-Partial' => '1',
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json',
        ]);

        $response->assertOk()
            ->assertJsonPath('is_changelog', true);

        $this->assertStringContainsString('changelog-feed', $response->json('html'));
    }

    public function test_api_search_includes_matching_changelog_releases_and_version_query_loads_target(): void
    {
        $this->seedHistoricalReleases();

        $search = $this->getJson(route('docs.api-search', ['q' => 'تایمر آزمایشی کمپین']))
            ->assertOk()
            ->json('results');

        $match = collect($search)->firstWhere('group', 'تغییرات نسخه');
        $this->assertNotNull($match);
        $this->assertStringContainsString('version=0.8.0', $match['url']);

        // باز کردن مستقیم صفحه با پارامتر version باید نسخه قدیمی‌تر (مثل 0.0.1) را هم در HTML داشته باشد
        $this->get(route('changelog.index', ['version' => '0.0.1', 'hl' => 'فلاتر']))
            ->assertOk()
            ->assertSeeText('۰.۰.۱');
    }

    public function test_unpublished_releases_are_not_shown(): void
    {
        Changelog::where('version', '1.0.0')->update(['is_published' => false]);

        // هدر خودش «نسخه ۱.۰.۰» را نشان می‌دهد، پس باید پیل نسخهٔ انتشار بررسی شود
        $this->get(route('changelog.index'))
            ->assertOk()
            ->assertDontSee('changelog-version-pill">۱.۰.۰', false);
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

        $this->actingAs($user)->get('/admin/changelogs/create')
            ->assertOk()
            ->assertSeeText('نسخه جدید')
            ->assertDontSee('name="download_url"', false);

        $this->actingAs($user)->post('/admin/changelogs', [
            'version' => '1.1.0',
            'title' => 'نسخه ۱.۱.۰',
            'released_at' => '2026-12-10',
            'content' => '## قابلیت‌های جدید',
            'is_published' => '1',
        ])->assertRedirect(route('admin.changelogs.index'));

        $created = Changelog::where('version', '1.1.0')->firstOrFail();

        $this->assertSame('نسخه ۱.۱.۰', $created->title);
        $this->assertTrue($created->is_published);
        $this->assertSame('2026-12-10', $created->released_at->toDateString());

        $this->actingAs($user)->put('/admin/changelogs/'.$created->id, [
            'version' => '1.1.1',
            'title' => 'نسخه ۱.۱.۱',
            'released_at' => '2026-12-15',
            'content' => '## اصلاحات',
            'is_published' => '1',
        ])->assertRedirect(route('admin.changelogs.index'));

        $this->assertSame('1.1.1', $created->fresh()->version);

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

    public function test_api_search_matches_full_sentences_with_bold_or_inline_code(): void
    {
        Changelog::where('version', '1.0.0')->update(['content' => <<<'MD'
انتشار **نسخه پایدار و رسمی** اپ ساز وردپرس برای ویندوز، مک و لینوکس

پشتیبانی کامل از ساخت خروجی نهایی `APK` و `AAB` آماده انتشار در کافه‌بازار، مایکت و گوگل‌پلی
MD]);

        $boldQuery = 'انتشار نسخه پایدار و رسمی اپ ساز وردپرس برای ویندوز، مک و لینوکس';
        $boldMatch = collect($this->getJson(route('docs.api-search', ['q' => $boldQuery]))->assertOk()->json('results'))
            ->firstWhere('group', 'تغییرات نسخه');
        $this->assertNotNull($boldMatch);

        $codeQuery = 'پشتیبانی کامل از ساخت خروجی نهایی APK و AAB آماده انتشار در کافه‌بازار، مایکت و گوگل‌پلی';
        $codeMatch = collect($this->getJson(route('docs.api-search', ['q' => $codeQuery]))->assertOk()->json('results'))
            ->firstWhere('group', 'تغییرات نسخه');
        $this->assertNotNull($codeMatch);
        $this->assertStringContainsString('version=1.0.0', $codeMatch['url']);
    }

    private function seedHistoricalReleases(): void
    {
        $releasedAt = Changelog::where('version', '1.0.0')->firstOrFail()->released_at->copy();

        foreach (['0.9.0', '0.8.0', '0.6.5', '0.3.2', '0.1.0', '0.0.1'] as $version) {
            Changelog::create([
                'version' => $version,
                'title' => 'نسخه '.$version,
                'released_at' => $releasedAt->subDay()->toDateString(),
                'content' => $version === '0.8.0' ? 'افزودن تایمر آزمایشی کمپین' : 'تغییرات نسخه '.$version,
                'is_published' => true,
            ]);
        }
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
