<?php

namespace App\Http\Controllers;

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

    public function show(string $groupSlug, string $pageSlug): View
    {
        $group = DocGroup::where('slug', $groupSlug)->firstOrFail();
        $page = $group->publishedPages()->where('slug', $pageSlug)->firstOrFail();
        $nav = $this->navigation();

        $pages = collect($nav)->flatMap(fn (array $section) => $section['pages'])->values();
        $index = $pages->search(fn (DocPage $item) => $item->id === $page->id);

        return view('docs.page', [
            'nav' => $nav,
            'group' => $group,
            'page' => $page,
            'prev' => $index !== false && $index > 0 ? $pages[$index - 1] : null,
            'next' => $index !== false && $index < $pages->count() - 1 ? $pages[$index + 1] : null,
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

        return response()->json([
            'results' => $pages->map(fn (DocPage $page) => [
                'title' => $page->title,
                'group' => $page->group->title,
                'url' => $page->url(),
                'snippet' => $page->summary && mb_stripos($page->content, $q) === false
                    ? $page->summary
                    : $this->snippet($page->content, $q),
            ])->values(),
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

    private function snippet(string $content, string $query): string
    {
        $plain = preg_replace('/```.*?```/s', ' ', $content) ?? $content;
        $plain = preg_replace('/\[([^\]]+)]\([^)]+\)/u', '$1', $plain) ?? $plain;
        $plain = preg_replace('/^\s*\|?(?:\s*:?-{2,}:?\s*\|?)+\s*$/m', ' ', $plain) ?? $plain;
        $plain = preg_replace('/[#*`>\[\]()|]/u', ' ', $plain) ?? $plain;
        $plain = trim((string) preg_replace('/\s+/u', ' ', $plain));
        $position = mb_stripos($plain, $query);

        if ($position === false) {
            return mb_substr($plain, 0, 180);
        }

        $start = max(0, $position - 60);
        $text = mb_substr($plain, $start, 180);

        // هماهنگ با نمایش صفحه، ارقام بخش برگزیده هم فارسی میشوند
        return ($start > 0 ? '...' : '').Persian::digits($text).(mb_strlen($plain) > $start + 180 ? '...' : '');
    }
}
