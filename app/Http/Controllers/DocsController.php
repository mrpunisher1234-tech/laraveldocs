<?php

namespace App\Http\Controllers;

use App\Models\Changelog;
use App\Models\DocGroup;
use App\Support\Persian;
use App\Models\DocPage;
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

        // ناوبری بدون رفرش: فقط تکهٔ داخل #main-content برگردانده می‌شود.
        // درخواست‌های عادی (مرورگر، خزنده، بازکردن مستقیم نشانی) همان ویوی کامل را می‌گیرند.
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
                    // دادهٔ ساختاریافته هم مثل نسخهٔ کامل سرور، مخصوص همین صفحه برگردانده می‌شود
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

        if (mb_strlen($q) >= 2 && mb_strlen($q) <= 100) {
            $like = $this->searchPattern($q);

            $results = DocPage::published()
                ->with('group')
                ->where(fn ($query) => $query
                    ->where('title', 'like', $like)
                    ->orWhere('summary', 'like', $like)
                    ->orWhere('content', 'like', $like))
                ->orderBy('group_id')
                ->orderBy('sort_order')
                ->limit(30)
                ->get()
                ->map(fn (DocPage $page) => [
                    'page' => $page,
                    'url' => $this->resultUrl($page, $q),
                    'snippet' => $this->snippet($page->content, $q),
                ]);
        }

        return view('docs.search', [
            'nav' => $this->navigation(),
            'q' => $q,
            'results' => $results,
        ]);
    }

    public function apiSearch(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        if (mb_strlen($q) < 2 || mb_strlen($q) > 100) {
            return response()->json(['results' => []]);
        }

        $like = $this->searchPattern($q);

        $pages = DocPage::published()
            ->with('group:id,title,slug')
            ->where(fn ($query) => $query
                ->where('title', 'like', $like)
                ->orWhere('summary', 'like', $like)
                ->orWhere('content', 'like', $like))
            ->orderBy('group_id')
            ->orderBy('sort_order')
            ->limit(8)
            ->get();

        // جستجو در تغییرات نسخه هم انجام می‌شود (هم‌خوان با فرمت ارقام فارسی/لاتین)
        $latinQ = Persian::searchKey($q);
        $changelogLike = $this->searchPattern($latinQ);

        $changelogs = Changelog::published()
            ->where(fn ($query) => $query
                ->where('version', 'like', $changelogLike)
                ->orWhere('title', 'like', $like)
                ->orWhere('content', 'like', $like))
            ->orderByDesc('released_at')
            ->orderByDesc('id')
            ->limit(4)
            ->get()
            ->map(fn (Changelog $release) => [
                'title' => $release->title,
                'group' => 'تغییرات نسخه',
                'url' => route('changelog.index', [
                    'version' => $release->version,
                    'hl' => $q,
                ]),
                'snippet' => $this->snippet($release->content, $q),
            ]);

        return response()->json([
            'results' => $pages->map(fn (DocPage $page) => [
                'title' => $page->title,
                'group' => $page->group->title,
                'url' => $this->resultUrl($page, $q),
                'snippet' => $page->summary && mb_stripos($page->content, $q) === false
                    ? $page->summary
                    : $this->snippet($page->content, $q),
            ])->concat($changelogs)->take(8)->values(),
        ]);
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

    private function searchPattern(string $query): string
    {
        return '%'.str_replace(
            ['\\', '%', '_'],
            ['\\\\', '\\%', '\\_'],
            $query
        ).'%';
    }

    /**
     * نشانی صفحهٔ مقصدِ یک نتیجهٔ جستجو
     *
     * اگر عبارت داخل متن صفحه باشد، پارامتر hl به نشانی اضافه میشود تا صفحهٔ مقصد
     * خودش را تا همان بلوک اسکرول کند و آن را برای کاربر چشمک بزند. اگر عبارت فقط در
     * عنوان یا خلاصه آمده باشد، نشانی ساده برمیگردد تا پرش بیهدف رخ ندهد.
     */
    private function resultUrl(DocPage $page, string $query): string
    {
        $needle = $this->matchKey($query);

        if ($needle === '' || ! str_contains($this->matchKey($this->plainText($page->content)), $needle)) {
            return $page->url();
        }

        return $page->url().'?hl='.rawurlencode($query);
    }

    /**
     * کلید مقایسهٔ سهلگیرانه: مستقل از نیمفاصله، فاصلههای تکراری، نویسههای کنترلی
     * جهتدهی، بزرگی/کوچکی حروف و شکل ارقام.
     *
     * همان قاعدهای است که در public/js/docs.js با تابع normalizeSearchText تکرار شده؛
     * اگر یکی را تغییر دادید، دیگری را هم بهروز کنید.
     */
    private function matchKey(string $value): string
    {
        $key = Persian::searchKey($value);
        $key = preg_replace('/[\x{200b}-\x{200f}\x{202a}-\x{202e}]/u', '', $key) ?? $key;

        return mb_strtolower((string) preg_replace('/\s+/u', ' ', $key));
    }

    /**
     * متن سادهٔ صفحه: نشانههای مارکداون و بازماندهٔ محتوای قدیمی وردپرس پاک میشود
     * تا عبارتی که کاربر میبیند با متن خامِ ذخیرهشده قابل مقایسه باشد.
     */
    private function plainText(string $content): string
    {
        $plain = preg_replace('/```.*?```/s', ' ', $content) ?? $content;
        $plain = preg_replace('/\[([^\]]+)]\([^)]+\)/u', '$1', $plain) ?? $plain;
        $plain = preg_replace('/^\s*\|?(?:\s*:?-{2,}:?\s*\|?)+\s*$/m', ' ', $plain) ?? $plain;
        $plain = preg_replace('/[#*`>\[\]()|]/u', ' ', $plain) ?? $plain;
        // بازماندهٔ نشانههای اندازهٔ قلم و تراز از محتوای قدیمی: ckfs14Start، ckalrightEnd، ⟦fs:14px⟧
        $plain = preg_replace('/ckal(?:left|right|center|justify)End|ckfs\d{1,2}Start|ckfsEnd|⟦\/?[^⟧]*⟧/u', ' ', $plain) ?? $plain;

        return trim((string) preg_replace('/\s+/u', ' ', $plain));
    }

    private function snippet(string $content, string $query): string
    {
        $plain = $this->plainText($content);
        $position = mb_stripos(Persian::searchKey($plain), Persian::searchKey($query));

        if ($position === false) {
            return mb_substr($plain, 0, 180);
        }

        $start = max(0, $position - 60);
        $text = mb_substr($plain, $start, 180);

        // هماهنگ با نمایش صفحه، ارقام بخش برگزیده هم فارسی میشوند
        return ($start > 0 ? '...' : '').Persian::digits($text).(mb_strlen($plain) > $start + 180 ? '...' : '');
    }
}
