<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\DocGroup;
use App\Models\Setting;
use App\Support\PageSeo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $search = trim((string) $request->query('q', ''));
        $activeCategory = trim((string) $request->query('category', ''));

        $query = BlogPost::query()
            ->published()
            ->orderByDesc('published_at')
            ->orderByDesc('id');

        if ($activeCategory !== '') {
            $query->where('category', $activeCategory);
        }

        if ($search !== '') {
            $query->where(function ($query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where('title', 'like', $like)
                    ->orWhere('summary', 'like', $like)
                    ->orWhere('category', 'like', $like)
                    ->orWhere('content', 'like', $like);
            });
        }

        $posts = $query->paginate(12)->withQueryString();

        $categories = BlogPost::query()
            ->published()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $promoBannerUrl = Setting::get('promo_banner_url');

        $blogJsonLd = [
            '@context' => 'https://schema.org',
            '@type' => 'Blog',
            'name' => 'وبلاگ | '.config('docs.name'),
            'url' => route('blog.index'),
            'inLanguage' => 'fa-IR',
        ];

        $pageUrl = $request->fullUrl();
        $canonicalParameters = $activeCategory === '' ? [] : ['category' => $activeCategory];
        if ($posts->currentPage() > 1) {
            $canonicalParameters['page'] = $posts->currentPage();
        }

        $seo = PageSeo::make(
            'وبلاگ و راهنمای انتشار',
            'راهنمای ساخت اپلیکیشن وردپرس و انتشار در گوگل‌پلی، کافه‌بازار، مایکت و سیب‌اپ، همراه با آموزش تنظیمات اندروید و iOS.',
            route('blog.index', $canonicalParameters),
            jsonLd: [$blogJsonLd],
            robots: $search === '' ? null : 'noindex, nofollow',
        );

        if ($request->header('X-Docs-Partial') === '1') {
            return response()
                ->json($seo + [
                    'html' => view('blog.partials.index-fragment', [
                        'posts' => $posts,
                        'categories' => $categories,
                        'search' => $search,
                        'activeCategory' => $activeCategory,
                        'promoBannerUrl' => $promoBannerUrl,
                    ])->render(),
                    'page_title' => 'وبلاگ و راهنمای انتشار',
                    'page_url' => $pageUrl,
                    'is_blog' => true,
                    'is_changelog' => false,
                ])
                ->header('Vary', 'X-Docs-Partial');
        }

        return view('blog.index', [
            'posts' => $posts,
            'categories' => $categories,
            'search' => $search,
            'activeCategory' => $activeCategory,
            'promoBannerUrl' => $promoBannerUrl,
            'seo' => $seo,
            'nav' => $this->navigation(),
        ]);
    }

    public function show(Request $request, string $post): View|JsonResponse
    {
        $blogPost = BlogPost::query()
            ->where('slug', $post)
            ->firstOrFail();

        if (! $blogPost->is_published || ($blogPost->published_at !== null && $blogPost->published_at->isFuture())) {
            abort(404);
        }

        $prevPost = BlogPost::query()
            ->published()
            ->where('id', '<', $blogPost->id)
            ->orderByDesc('id')
            ->first();

        $nextPost = BlogPost::query()
            ->published()
            ->where('id', '>', $blogPost->id)
            ->orderBy('id')
            ->first();

        $promoBannerUrl = Setting::get('promo_banner_url');
        $postUrl = route('blog.show', ['post' => $blogPost->slug]);
        $metaDesc = $blogPost->summary ?: Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags($blogPost->renderedContent()))), 155);
        $coverImage = PageSeo::imageUrl($blogPost->cover_image);

        $postJsonLd = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => $blogPost->title,
            'description' => $metaDesc,
            'url' => $postUrl,
            'image' => $coverImage ?? asset('app-icon.png'),
            'datePublished' => ($blogPost->published_at ?? $blogPost->created_at)?->toAtomString(),
            'dateModified' => $blogPost->updated_at?->toAtomString(),
            'inLanguage' => 'fa-IR',
            'publisher' => [
                '@type' => 'Organization',
                'name' => config('docs.name'),
            ],
        ]);
        $seo = PageSeo::make($blogPost->title, $metaDesc, $postUrl, 'article', $coverImage, [$postJsonLd]);

        if ($request->header('X-Docs-Partial') === '1') {
            return response()
                ->json($seo + [
                    'html' => view('blog.partials.show-fragment', [
                        'post' => $blogPost,
                        'prevPost' => $prevPost,
                        'nextPost' => $nextPost,
                        'promoBannerUrl' => $promoBannerUrl,
                        'coverImage' => $coverImage,
                    ])->render(),
                    'page_title' => $blogPost->title,
                    'page_url' => $postUrl,
                    'is_blog' => true,
                    'is_changelog' => false,
                ])
                ->header('Vary', 'X-Docs-Partial');
        }

        return view('blog.show', [
            'post' => $blogPost,
            'prevPost' => $prevPost,
            'nextPost' => $nextPost,
            'promoBannerUrl' => $promoBannerUrl,
            'coverImage' => $coverImage,
            'seo' => $seo,
            'nav' => $this->navigation(),
        ]);
    }

    /**
     * @return array<int, array{title: string, slug: string, pages: \Illuminate\Support\Collection}>
     */
    private function navigation(): array
    {
        return DocGroup::whereHas('publishedPages')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->with('publishedPages:id,group_id,title,slug,sort_order')
            ->get()
            ->map(fn (DocGroup $group) => [
                'title' => $group->title,
                'slug' => $group->slug,
                'pages' => $group->publishedPages,
            ])
            ->all();
    }
}
