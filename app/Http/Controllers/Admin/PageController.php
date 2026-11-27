<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DocGroup;
use App\Models\DocPage;
use App\Models\DocsMarkdown;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    public function index(Request $request): View
    {
        $groupId = $request->query('group');

        $pages = DocPage::with('group')
            ->when($groupId, fn ($q) => $q->where('group_id', $groupId))
            ->orderBy('group_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.pages.index', [
            'pages' => $pages,
            'groups' => DocGroup::orderBy('sort_order')->orderBy('id')->get(),
            'filterGroup' => $groupId,
        ]);
    }

    public function create(): View|RedirectResponse
    {
        $groups = DocGroup::orderBy('sort_order')->orderBy('id')->get();

        if ($groups->isEmpty()) {
            return redirect()->route('admin.groups.create')
                ->with('success', 'برای ساخت اولین صفحه، ابتدا یک بخش بسازید');
        }

        return view('admin.pages.form', [
            'page' => new DocPage(['is_published' => true, 'group_id' => old('group_id')]),
            'groups' => $groups,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        if (DocPage::where('slug', $data['slug'])->exists()) {
            return back()->withErrors(['slug' => 'این اسلاگ قبلا استفاده شده است'])->withInput();
        }

        DocPage::create($data);

        return redirect()->route('admin.pages.index')->with('success', 'صفحه ساخته شد');
    }

    public function edit(DocPage $page): View
    {
        return view('admin.pages.form', [
            'page' => $page,
            'groups' => DocGroup::orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function update(Request $request, DocPage $page): RedirectResponse
    {
        $data = $this->validated($request);

        if (DocPage::where('slug', $data['slug'])->where('id', '!=', $page->id)->exists()) {
            return back()->withErrors(['slug' => 'این اسلاگ قبلا استفاده شده است'])->withInput();
        }

        $page->update($data);

        return redirect()->route('admin.pages.index')->with('success', 'صفحه به‌روزرسانی شد');
    }

    public function destroy(DocPage $page): RedirectResponse
    {
        $page->delete();

        return redirect()->route('admin.pages.index')->with('success', 'صفحه حذف شد');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'group_id' => ['required', 'exists:doc_groups,id'],
            'title' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:150', 'regex:/^[\p{L}\p{N}]+(?:-[\p{L}\p{N}]+)*$/u'],
            'summary' => ['nullable', 'string', 'max:300'],
            'content' => ['required', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_published' => ['nullable'],
        ]);

        $data['slug'] = DocsMarkdown::makeSlug(trim((string) ($data['slug'] ?? '')) !== ''
            ? $data['slug']
            : $data['title']);

        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_published'] = $request->boolean('is_published');

        return $data;
    }
}
