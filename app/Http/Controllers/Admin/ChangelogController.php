<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Changelog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ChangelogController extends Controller
{
    public function index(): View
    {
        $changelogs = Changelog::orderByDesc('released_at')
            ->orderByDesc('id')
            ->paginate(30);

        return view('admin.changelogs.index', [
            'changelogs' => $changelogs,
        ]);
    }

    public function create(): View
    {
        return view('admin.changelogs.form', [
            'changelog' => new Changelog(['is_published' => true]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        Changelog::create($data);

        return redirect()->route('admin.changelogs.index')->with('success', 'نسخه ساخته شد');
    }

    public function edit(Changelog $changelog): View
    {
        return view('admin.changelogs.form', [
            'changelog' => $changelog,
        ]);
    }

    public function update(Request $request, Changelog $changelog): RedirectResponse
    {
        $changelog->update($this->validated($request));

        return redirect()->route('admin.changelogs.index')->with('success', 'نسخه به‌روزرسانی شد');
    }

    public function destroy(Changelog $changelog): RedirectResponse
    {
        $changelog->delete();

        return redirect()->route('admin.changelogs.index')->with('success', 'نسخه حذف شد');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'version' => ['required', 'string', 'max:50'],
            'title' => ['required', 'string', 'max:150'],
            'released_at' => ['required', 'date'],
            'download_url' => ['nullable', 'url', 'max:255'],
            'content' => ['required', 'string'],
            'is_published' => ['nullable'],
        ]);

        $data['released_at'] = Carbon::parse($data['released_at'])->toDateString();
        $data['is_published'] = $request->boolean('is_published');

        return $data;
    }
}
