<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\DocsMarkdown;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function index(): View
    {
        $posts = BlogPost::query()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(20);

        return view('admin.blog.index', [
            'posts' => $posts,
        ]);
    }

    public function create(): View
    {
        return view('admin.blog.form', [
            'blogPost' => new BlogPost(['is_published' => true]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        BlogPost::create($this->validated($request));

        return redirect()->route('admin.blog.index')->with('success', 'مقاله ساخته شد');
    }

    public function edit(BlogPost $blog): View
    {
        return view('admin.blog.form', [
            'blogPost' => $blog,
        ]);
    }

    public function update(Request $request, BlogPost $blog): RedirectResponse
    {
        $blog->update($this->validated($request, $blog));

        return redirect()->route('admin.blog.index')->with('success', 'مقاله به‌روزرسانی شد');
    }

    public function destroy(BlogPost $blog): RedirectResponse
    {
        $blog->delete();

        return redirect()->route('admin.blog.index')->with('success', 'مقاله حذف شد');
    }

    private function validated(Request $request, ?BlogPost $blog = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'max:100'],
            'summary' => ['nullable', 'string', 'max:300'],
            'cover_image' => ['nullable', 'string', 'max:2048'],
            'content' => ['required', 'string'],
            'published_at' => ['nullable', 'date'],
            'is_published' => ['nullable'],
        ]);

        $slugSource = trim((string) ($data['slug'] ?? '')) !== '' ? $data['slug'] : $data['title'];
        $data['slug'] = $this->uniqueSlug(DocsMarkdown::makeSlug($slugSource), $blog?->id);
        $data['is_published'] = $request->boolean('is_published');
        $data['published_at'] = ! empty($data['published_at'])
            ? Carbon::parse($data['published_at'])
            : null;

        if ($data['is_published'] && $data['published_at'] === null) {
            $data['published_at'] = now();
        }

        return $data;
    }

    private function uniqueSlug(string $slug, ?int $ignoreId = null): string
    {
        $base = $slug;
        $suffix = 1;

        while (BlogPost::query()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base.'-'.(++$suffix);
        }

        return $slug;
    }
}
