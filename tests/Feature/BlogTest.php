<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\User;
use Database\Seeders\DocsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DocsSeeder::class);
    }

    public function test_blog_index_lists_only_published_posts(): void
    {
        $published = $this->makePost([
            'title' => 'راهنمای انتشار در کافه‌بازار',
            'slug' => 'kafebazar-guide',
            'category' => 'انتشار',
        ]);

        $this->makePost([
            'title' => 'مقاله پیش‌نویس',
            'slug' => 'draft-post',
            'is_published' => false,
        ]);

        $this->get(route('blog.index'))
            ->assertOk()
            ->assertSeeText($published->title)
            ->assertSeeText('انتشار')
            ->assertDontSeeText('مقاله پیش‌نویس');
    }

    public function test_blog_index_filters_by_category_and_search(): void
    {
        $this->makePost([
            'title' => 'راهنمای گوگل‌پلی',
            'slug' => 'google-play',
            'category' => 'انتشار',
            'content' => 'راهنمای کامل انتشار در گوگل‌پلی',
        ]);

        $this->makePost([
            'title' => 'نکات فنی فلاتر',
            'slug' => 'flutter-notes',
            'category' => 'فنی',
            'content' => 'نکات فنی ساخت اپلیکیشن با فلاتر',
        ]);

        $this->get(route('blog.index', ['category' => 'انتشار']))
            ->assertOk()
            ->assertSeeText('راهنمای گوگل‌پلی')
            ->assertDontSeeText('نکات فنی فلاتر');

        $this->get(route('blog.index', ['q' => 'فلاتر']))
            ->assertOk()
            ->assertSeeText('نکات فنی فلاتر')
            ->assertDontSeeText('راهنمای گوگل‌پلی');
    }

    public function test_blog_show_renders_published_post_and_hides_draft(): void
    {
        $post = $this->makePost([
            'title' => 'مقاله نمایش',
            'slug' => 'show-post',
            'content' => "## تیتر مقاله\n\nمتن **تست** برای نمایش.",
        ]);

        $this->get(route('blog.show', ['post' => $post->slug]))
            ->assertOk()
            ->assertSeeText('مقاله نمایش')
            ->assertSee('تیتر مقاله', false);

        $draft = $this->makePost([
            'title' => 'پیش‌نویس مخفی',
            'slug' => 'hidden-draft',
            'is_published' => false,
        ]);

        $this->get(route('blog.show', ['post' => $draft->slug]))->assertNotFound();
    }

    public function test_sitemap_includes_blog_index_and_published_posts(): void
    {
        $post = $this->makePost([
            'title' => 'مقاله سئو',
            'slug' => 'seo-post',
        ]);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee(route('blog.index'), false)
            ->assertSee(route('blog.show', ['post' => $post->slug]), false);
    }

    public function test_api_and_search_page_include_blog_posts_with_blog_group(): void
    {
        $post = $this->makePost([
            'title' => 'راهنمای زامبی‌ها',
            'slug' => 'zombie-guide',
            'summary' => 'یک راهنمای اختصاصی وبلاگ',
            'content' => 'این عبارت فقط در وبلاگ وجود دارد: زامبی‌های مهربان.',
        ]);

        $this->getJson(route('docs.api-search', ['q' => 'زامبی‌های مهربان']))
            ->assertOk()
            ->assertJsonFragment([
                'title' => $post->title,
                'group' => 'وبلاگ',
            ]);

        $this->get(route('docs.search', ['q' => 'زامبی‌های مهربان']))
            ->assertOk()
            ->assertSeeText('مقالات وبلاگ')
            ->assertSeeText($post->title);
    }

    public function test_blog_index_pagination_renders(): void
    {
        for ($i = 1; $i <= 13; $i++) {
            $this->makePost([
                'title' => 'مقاله شماره '.$i,
                'slug' => 'post-'.$i,
            ]);
        }

        $this->get(route('blog.index'))
            ->assertOk()
            ->assertSee('blog-pagination-nav', false);

        $this->get(route('blog.index', ['page' => 2]))
            ->assertOk();
    }

    public function test_guests_cannot_manage_blog_posts(): void
    {
        $this->get(route('admin.blog.index'))->assertRedirect(route('login'));
        $this->post(route('admin.blog.store'), [])->assertRedirect(route('login'));
    }

    public function test_admin_can_create_update_and_delete_a_blog_post(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.blog.create'))
            ->assertOk()
            ->assertSeeText('مقاله جدید');

        $this->actingAs($user)
            ->post(route('admin.blog.store'), [
                'title' => 'مقاله تازه ادمین',
                'content' => 'متن مقاله تازه',
                'is_published' => '1',
            ])
            ->assertRedirect(route('admin.blog.index'));

        $post = BlogPost::query()->firstOrFail();

        $this->assertSame('مقاله-تازه-ادمین', $post->slug);
        $this->assertTrue($post->is_published);
        $this->assertNotNull($post->published_at);

        $this->actingAs($user)
            ->put(route('admin.blog.update', $post), [
                'title' => 'مقاله ویرایش‌شده',
                'slug' => 'edited-post',
                'content' => 'متن ویرایش‌شده',
                'category' => 'آموزش',
                'is_published' => '1',
            ])
            ->assertRedirect(route('admin.blog.index'));

        $post->refresh();
        $this->assertSame('edited-post', $post->slug);
        $this->assertSame('آموزش', $post->category);

        $this->actingAs($user)
            ->delete(route('admin.blog.destroy', $post))
            ->assertRedirect(route('admin.blog.index'));

        $this->assertDatabaseMissing('blog_posts', ['id' => $post->id]);
    }

    private function makePost(array $overrides = []): BlogPost
    {
        return BlogPost::create(array_merge([
            'title' => 'مقاله نمونه',
            'slug' => 'sample-post-'.uniqid(),
            'category' => 'آموزش',
            'summary' => 'خلاصه مقاله',
            'content' => 'متن نمونه مقاله',
            'is_published' => true,
            'published_at' => now()->subDay(),
        ], $overrides));
    }
}
