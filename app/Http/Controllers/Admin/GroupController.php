<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DocGroup;
use App\Models\DocsMarkdown;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GroupController extends Controller
{
    public function index(): View
    {
        return view('admin.groups.index', [
            'groups' => DocGroup::withCount('pages')->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.groups.form', ['group' => new DocGroup]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        if (DocGroup::where('slug', $data['slug'])->exists()) {
            return back()->withErrors(['slug' => 'این اسلاگ قبلا استفاده شده است'])->withInput();
        }

        DocGroup::create($data);

        return redirect()->route('admin.groups.index')->with('success', 'بخش ساخته شد');
    }

    public function edit(DocGroup $group): View
    {
        return view('admin.groups.form', ['group' => $group]);
    }

    public function update(Request $request, DocGroup $group): RedirectResponse
    {
        $data = $this->validated($request);

        if (DocGroup::where('slug', $data['slug'])->where('id', '!=', $group->id)->exists()) {
            return back()->withErrors(['slug' => 'این اسلاگ قبلا استفاده شده است'])->withInput();
        }

        $group->update($data);

        return redirect()->route('admin.groups.index')->with('success', 'بخش به‌روزرسانی شد');
    }

    public function destroy(DocGroup $group): RedirectResponse
    {
        $group->delete();

        return redirect()->route('admin.groups.index')->with('success', 'بخش و همه صفحه‌هایش حذف شد');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:100', 'regex:/^[\p{L}\p{N}]+(?:-[\p{L}\p{N}]+)*$/u'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $data['slug'] = DocsMarkdown::makeSlug(trim((string) ($data['slug'] ?? '')) !== ''
            ? $data['slug']
            : $data['title']);

        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
