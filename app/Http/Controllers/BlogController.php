<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\DocGroup;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BlogController extends Controller
{
    private const JSON_FLAGS = JSON_UNESCAPED_UNICODE
        | JSON_UNESCAPED_SLASHES
        | JSON_HEX_TAG
        | JSON_HEX_APOS
        | JSON_HEX_AMP
        | JSON_HEX_QUOT;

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
        $canonical = $activeCategory !== ''
            ? route('blog.index', ['category' => $activeCategory])
            : route('blog.index');

        if ($request->header('X-Docs-Partial') === '1') {
            return response()
                ->json([
                    'html' => view('blog.partials.index-fragment', [
                        'posts' => $posts,
                        'categories' => $categories,
                        'search' => $search,
                        'activeCategory' => $activeCategory,
                        'promoBannerUrl' => $promoBannerUrl,
                    ])->render(),
                    'title' => 'وبلاگ و راهنمای انتشار | '.config('docs.name'),
                    'description' => 'مقالات آموزشی، تجربه‌های واقعی انتشار در گوگل‌پلی، اپ‌استور، کافه‌بازار و نکات ساخت اپلیکیشن وردپرس',
                    'robots' => config('docs.robots'),
                    'canonical' => $canonical,
                    'page_title' => 'وبلاگ و راهنمای انتشار',
                    'page_url' => $pageUrl,
                    'is_blog' => true,
                    'is_changelog' => false,
                    'jsonld' => [
                        json_encode($blogJsonLd, self::JSON_FLAGS),
                    ],
                ])
                ->header('Vary', 'X-Docs-Partial');
        }

        return view('blog.index', [
            'posts' => $posts,
            'categories' => $categories,
            'search' => $search,
            'activeCategory' => $activeCategory,
            'promoBannerUrl' => $promoBannerUrl,
            'blogJsonLd' => $blogJsonLd,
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

        $postJsonLd = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => $blogPost->title,
            'description' => $metaDesc,
            'url' => $postUrl,
            'image' => $blogPost->cover_image
                ? (preg_match('#^https?://#i', $blogPost->cover_image) ? $blogPost->cover_image : url($blogPost->cover_image))
                : asset('app-icon.png'),
            'datePublished' => ($blogPost->published_at ?? $blogPost->created_at)?->toAtomString(),
            'dateModified' => $blogPost->updated_at?->toAtomString(),
            'inLanguage' => 'fa-IR',
            'publisher' => [
                '@type' => 'Organization',
                'name' => config('docs.name'),
            ],
        ]);

        if ($request->header('X-Docs-Partial') === '1') {
            return response()
                ->json([
                    'html' => view('blog.partials.show-fragment', [
                        'post' => $blogPost,
                        'prevPost' => $prevPost,
                        'nextPost' => $nextPost,
                        'promoBannerUrl' => $promoBannerUrl,
                    ])->render(),
                    'title' => $blogPost->title.' | '.config('docs.name'),
                    'description' => $metaDesc,
                    'robots' => config('docs.robots'),
                    'canonical' => $postUrl,
                    'page_title' => $blogPost->title,
                    'page_url' => $postUrl,
                    'is_blog' => true,
                    'is_changelog' => false,
                    'jsonld' => [
                        json_encode($postJsonLd, self::JSON_FLAGS),
                    ],
                ])
                ->header('Vary', 'X-Docs-Partial');
        }

        return view('blog.show', [
            'post' => $blogPost,
            'prevPost' => $prevPost,
            'nextPost' => $nextPost,
            'promoBannerUrl' => $promoBannerUrl,
            'metaDesc' => $metaDesc,
            'postJsonLd' => $postJsonLd,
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
