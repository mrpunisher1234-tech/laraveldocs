<?php

namespace App\Http\Controllers;

use App\Models\Changelog;
use App\Models\DocGroup;
use App\Support\Persian;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChangelogController extends Controller
{
    /**
     * تعداد نسخه‌ها در هر صفحه
     */
    private const PER_PAGE = 3;

    public function index(Request $request): View|JsonResponse
    {
        $page = max(1, (int) $request->query('page', 1));
        $targetVersion = trim((string) $request->query('version', ''));
        $perPage = self::PER_PAGE;
        $loadedBatches = 1;

        // وقتی کاربر از جستجو روی یک نسخهٔ قدیمی‌تر می‌آید، تا همان دسته یکجا لود می‌شود تا هایلایت شود
        if ($targetVersion !== '' && $page === 1) {
            $orderedVersions = Changelog::published()
                ->orderByDesc('released_at')
                ->orderByDesc('id')
                ->pluck('version');

            $position = $orderedVersions->search($targetVersion);

            if ($position !== false) {
                $loadedBatches = max(1, (int) ceil(($position + 1) / self::PER_PAGE));
                $perPage = $loadedBatches * self::PER_PAGE;
            }
        }

        $paginator = Changelog::published()
            ->orderByDesc('released_at')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'page', $page);

        $latestId = Changelog::published()
            ->orderByDesc('released_at')
            ->orderByDesc('id')
            ->value('id');

        $entries = $paginator->getCollection()->map(fn (Changelog $item) => [
            'id' => $item->id,
            'version' => $item->version,
            'version_fa' => Persian::digits($item->version),
            'title' => $item->title,
            'released_at' => Persian::date($item->released_at),
            'is_latest' => $item->id === $latestId,
            'html' => $item->renderedContent(),
        ])->all();

        $total = $paginator->total();
        $hasMore = ($targetVersion !== '' && $page === 1)
            ? ($total > $perPage)
            : $paginator->hasMorePages();
        $nextPage = $hasMore
            ? (($targetVersion !== '' && $page === 1) ? $loadedBatches + 1 : $paginator->currentPage() + 1)
            : null;

        // ناوبری نرم بین صفحات مستندات و تغییرات نسخه
        if ($request->header('X-Docs-Partial') === '1') {
            $pageUrl = route('changelog.index');

            return response()
                ->json([
                    'html' => view('docs.partials.changelog-fragment', [
                        'entries' => $entries,
                        'hasMore' => $hasMore,
                        'nextPage' => $nextPage,
                    ])->render(),
                    'title' => 'تغییرات نسخه | '.config('docs.name'),
                    'description' => 'فهرست نسخه‌های منتشرشدهٔ '.config('docs.name').' همراه با قابلیت‌های جدید و رفع باگ‌ها',
                    'robots' => config('docs.robots'),
                    'canonical' => $pageUrl,
                    'page_title' => 'تغییرات نسخه',
                    'page_url' => $pageUrl,
                    'is_changelog' => true,
                    'jsonld' => [],
                ])
                ->header('Vary', 'X-Docs-Partial');
        }

        // درخواست‌های اسکرول بی‌نهایت فقط تکهٔ HTML نسخه‌ها و وضعیت صفحه‌بندی را می‌گیرند
        if ($this->wantsJson($request)) {
            return response()->json([
                'html' => view('docs.partials.changelog-entries', ['entries' => $entries])->render(),
                'next_page' => $nextPage,
                'has_more' => $hasMore,
            ])->header('Vary', 'X-Requested-With, Accept');
        }

        return view('docs.changelog', [
            'entries' => $entries,
            'currentPage' => $paginator->currentPage(),
            'hasMore' => $hasMore,
            'nextPage' => $nextPage,
            'nav' => $this->navigation(),
        ]);
    }

    private function wantsJson(Request $request): bool
    {
        return $request->header('X-Requested-With') === 'XMLHttpRequest'
            || $request->header('Accept') === 'application/json';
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
