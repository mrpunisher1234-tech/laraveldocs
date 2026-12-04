<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\Changelog;
use App\Models\DocGroup;
use App\Models\DocPage;
use App\Support\Persian;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DocsController extends Controller
{
    public function index(): View|RedirectResponse
    {
        $group = DocGroup::whereHas('publishedPages')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->first();

        if ($group === null) {
            return view('docs.empty', ['nav' => []]);
        }

        $page = $group->publishedPages()->firstOrFail();

        return redirect()->route('docs.page', [
            'group' => $group->slug,
            'page' => $page->slug,
        ]);
    }

    public function show(Request $request, string $groupSlug, string $pageSlug): View|JsonResponse
    {
        $group = DocGroup::where('slug', $groupSlug)->firstOrFail();
        $page = $group->publishedPages()->where('slug', $pageSlug)->firstOrFail();
        $nav = $this->navigation();

        $pages = collect($nav)->flatMap(fn (array $section) => $section['pages'])->values();
        $index = $pages->search(fn (DocPage $item) => $item->id === $page->id);

        $prev = $index !== false && $index > 0 ? $pages[$index - 1] : null;
        $next = $index !== false && $index < $pages->count() - 1 ? $pages[$index + 1] : null;

        $pageUrl = route('docs.page', ['group' => $group->slug, 'page' => $page->slug]);

        $techArticle = [
            '@context' => 'https://schema.org',
            '@type' => 'TechArticle',
            'headline' => $page->title,
            'description' => $page->summary ?: $page->title,
            'url' => $pageUrl,
            'inLanguage' => 'fa-IR',
            'dateModified' => $page->updated_at?->toAtomString(),
            'author' => ['@type' => 'Organization', 'name' => config('docs.name')],
            'publisher' => ['@type' => 'Organization', 'name' => config('docs.name')],
        ];

        $breadcrumb = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => config('docs.name'), 'item' => route('docs.index')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $group->title],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $page->title, 'item' => $pageUrl],
            ],
        ];

        if ($request->header('X-Docs-Partial') === '1') {
            return response()
                ->json([
                    'html' => view('docs.partials.page-fragment', [
                        'group' => $group,
                        'page' => $page,
                        'prev' => $prev,
                        'next' => $next,
                    ])->render(),
                    'title' => $page->title.' | '.config('docs.name'),
                    'description' => $page->summary ?: $page->title.' | راهنمای '.config('docs.name'),
                    'robots' => config('docs.robots'),
                    'canonical' => $pageUrl,
                    'page_title' => $page->title,
                    'page_url' => $pageUrl,
                    'page_id' => $page->id,
                    'jsonld' => [
                        json_encode($techArticle, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT),
                        json_encode($breadcrumb, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT),
                    ],
                ])
                ->header('Vary', 'X-Docs-Partial');
        }

        return view('docs.page', [
            'nav' => $nav,
            'group' => $group,
            'page' => $page,
            'techArticle' => $techArticle,
            'breadcrumb' => $breadcrumb,
            'prev' => $prev,
            'next' => $next,
        ]);
    }

    public function search(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $results = collect();
        $blogResults = collect();
        $needle = $this->matchKey($q);

        if (mb_strlen($q) >= 2 && mb_strlen($q) <= 100 && $needle !== '') {
            $results = DocPage::published()
                ->with('group')
                ->orderBy('group_id')
                ->orderBy('sort_order')
                ->get()
                ->filter(fn (DocPage $page) => $this->pageMatches($page, $needle))
                ->take(30)
                ->values()
                ->map(fn (DocPage $page) => [
                    'page' => $page,
                    'url' => $this->resultUrl($page, $q),
                    'snippet' => $this->snippet($page->content, $q),
                ]);

            $blogResults = BlogPost::query()
                ->published()
                ->orderByDesc('published_at')
                ->orderByDesc('id')
                ->get()
                ->filter(fn (BlogPost $post) => $this->blogPostMatches($post, $needle))
                ->take(10)
                ->values()
                ->map(fn (BlogPost $post) => [
                    'post' => $post,
                    'url' => route('blog.show', ['post' => $post->slug]),
                    'snippet' => $this->snippet($post->content, $q),
                ]);
        }

        return view('docs.search', [
            'nav' => $this->navigation(),
            'q' => $q,
            'results' => $results,
            'blogResults' => $blogResults,
        ]);
    }

    public function apiSearch(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        if (mb_strlen($q) < 2 || mb_strlen($q) > 100) {
            return response()->json(['results' => []]);
        }

        $needle = $this->matchKey($q);

        if ($needle === '') {
            return response()->json(['results' => []]);
        }

        $pages = DocPage::published()
            ->with('group:id,title,slug')
            ->orderBy('group_id')
            ->orderBy('sort_order')
            ->get()
            ->filter(fn (DocPage $page) => $this->pageMatches($page, $needle))
            ->values()
            ->map(function (DocPage $page) use ($q, $needle) {
                $inContent = str_contains($this->matchKey($this->plainText($page->content)), $needle);

                return [
                    'title' => $page->title,
                    'group' => $page->group?->title ?? '',
                    'type' => 'docs',
                    'url' => $this->resultUrl($page, $q),
                    'snippet' => $page->summary && ! $inContent
                        ? $page->summary
                        : $this->snippet($page->content, $q),
                ];
            });

        $changelogs = Changelog::published()
            ->orderByDesc('released_at')
            ->orderByDesc('id')
            ->get()
            ->filter(fn (Changelog $release) => $this->changelogMatches($release, $needle))
            ->values()
            ->map(fn (Changelog $release) => [
                'title' => $release->title,
                'group' => 'تغییرات نسخه',
                'type' => 'docs',
                'url' => route('changelog.index', [
                    'version' => $release->version,
                    'hl' => $q,
                ]),
                'snippet' => $this->snippet($release->content, $q),
            ]);

        $blogs = BlogPost::query()
            ->published()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get()
            ->filter(fn (BlogPost $post) => $this->blogPostMatches($post, $needle))
            ->values()
            ->map(fn (BlogPost $post) => [
                'title' => $post->title,
                'group' => 'وبلاگ',
                'type' => 'blog',
                'url' => route('blog.show', ['post' => $post->slug]),
                'snippet' => $post->summary ?: $this->snippet($post->content, $q),
            ]);

        $pickedPages = $pages->take(6);
        $pickedChangelogs = $changelogs->take(max(0, 6 - $pickedPages->count()));
        $docsItems = $pickedPages->concat($pickedChangelogs);

        $pickedBlogs = $docsItems->isEmpty()
            ? $blogs->take(6)
            : $blogs->take(min(3, max(2, 8 - $docsItems->count())));

        $finalDocs = $docsItems->take(max(0, 8 - $pickedBlogs->count()));

        return response()->json([
            'results' => $finalDocs->concat($pickedBlogs)->values(),
        ]);
    }

    private function pageMatches(DocPage $page, string $needle): bool
    {
        return str_contains($this->matchKey($page->title), $needle)
            || str_contains($this->matchKey((string) $page->summary), $needle)
            || str_contains($this->matchKey($this->plainText($page->content)), $needle);
    }

    private function changelogMatches(Changelog $release, string $needle): bool
    {
        return str_contains($this->matchKey($release->version), $needle)
            || str_contains($this->matchKey($release->title), $needle)
            || str_contains($this->matchKey($this->plainText($release->content)), $needle);
    }

    private function blogPostMatches(BlogPost $post, string $needle): bool
    {
        return str_contains($this->matchKey($post->title), $needle)
            || str_contains($this->matchKey((string) $post->summary), $needle)
            || str_contains($this->matchKey((string) $post->category), $needle)
            || str_contains($this->matchKey($this->plainText((string) $post->content)), $needle);
    }

    /**
     * @return array<int, array{title: string, slug: string, pages: Collection}>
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

    private function resultUrl(DocPage $page, string $query): string
    {
        $needle = $this->matchKey($query);

        if ($needle === '' || ! str_contains($this->matchKey($this->plainText($page->content)), $needle)) {
            return $page->url();
        }

        return $page->url().'?hl='.rawurlencode($query);
    }

    private function matchKey(string $value): string
    {
        $key = Persian::searchKey($value);
        $key = str_replace("\u{00A0}", ' ', $key);
        $key = preg_replace('/[\x{200b}-\x{200f}\x{202a}-\x{202e}]/u', '', $key) ?? $key;

        return trim(mb_strtolower((string) preg_replace('/\s+/u', ' ', $key)));
    }

    /**
     * متن سادهٔ صفحه بدون نشانه‌های مارک‌داون؛
     * نشانه‌های درون‌خطی (**بولد** و `کد`) بدون فاصلهٔ اضافه حذف می‌شوند تا کپی مستقیم جمله کار کند.
     */
    private function plainText(string $content): string
    {
        $plain = html_entity_decode($content, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = str_replace("\u{00A0}", ' ', $plain);
        $plain = preg_replace('/^\s*```.*$/m', ' ', $plain) ?? $plain;
        $plain = preg_replace('/\[([^\]]+)]\([^)]+\)/u', '$1', $plain) ?? $plain;
        $plain = preg_replace('/^\s*\|?(?:\s*:?-{2,}:?\s*\|?)+\s*$/m', ' ', $plain) ?? $plain;
        $plain = preg_replace('/[*`~]/u', '', $plain) ?? $plain;
        $plain = preg_replace('/^\s*(?:#{1,6}\s*|>\s*|[-+]\s+|\d+[.)]\s+)/m', ' ', $plain) ?? $plain;
        $plain = str_replace('|', ' ', $plain);
        $plain = preg_replace('/ckal(?:left|right|center|justify)End|ckfs\d{1,2}Start|ckfsEnd|⟦\/?[^⟧]*⟧/u', ' ', $plain) ?? $plain;

        return trim((string) preg_replace('/\s+/u', ' ', $plain));
    }

    private function snippet(string $content, string $query): string
    {
        $plain = $this->plainText($content);
        $normalizedQuery = trim((string) preg_replace('/\s+/u', ' ', Persian::searchKey($query)));
        $position = $normalizedQuery !== ''
            ? mb_stripos(Persian::searchKey($plain), $normalizedQuery)
            : false;

        if ($position === false) {
            return mb_substr($plain, 0, 180);
        }

        $start = max(0, $position - 60);
        $text = mb_substr($plain, $start, 180);

        return ($start > 0 ? '...' : '').Persian::digits($text).(mb_strlen($plain) > $start + 180 ? '...' : '');
    }
}
