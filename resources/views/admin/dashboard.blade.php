@extends('layouts.admin')

@section('title', 'داشبورد')

@section('content')
<div class="admin-head">
    <div>
        <h1 class="admin-title">داشبورد</h1>
        <p class="admin-sub">خلاصه وضعیت مستندات</p>
    </div>
    <div class="row-actions">
        <a href="{{ route('admin.pages.create') }}" class="btn btn-primary">صفحه جدید</a>
        <a href="{{ route('admin.groups.create') }}" class="btn">بخش جدید</a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-num">{{ \App\Support\Persian::digits($groupsCount) }}</div>
        <div class="stat-label">بخش</div>
    </div>
    <div class="stat-card">
        <div class="stat-num">{{ \App\Support\Persian::digits($pagesCount) }}</div>
        <div class="stat-label">کل صفحه‌ها</div>
    </div>
    <div class="stat-card">
        <div class="stat-num">{{ \App\Support\Persian::digits($publishedCount) }}</div>
        <div class="stat-label">منتشرشده</div>
    </div>
    <div class="stat-card">
        <div class="stat-num">{{ \App\Support\Persian::digits($draftCount) }}</div>
        <div class="stat-label">پیش‌نویس</div>
    </div>
</div>

<div class="admin-head admin-section-head">
    <h2 class="admin-section-title">آخرین تغییرات</h2>
</div>

<div class="panel">
    <div class="table-scroll">
        <table class="grid">
            <thead>
                <tr>
                    <th>عنوان</th>
                    <th>بخش</th>
                    <th>وضعیت</th>
                    <th>آخرین ویرایش</th>
                    <th><span class="sr-only">عملیات</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($recentPages as $item)
                <tr>
                    <td>{{ $item->title }}</td>
                    <td>{{ $item->group->title }}</td>
                    <td>
                        @if ($item->is_published)
                        <span class="badge badge-green">منتشرشده</span>
                        @else
                        <span class="badge badge-gray">پیش‌نویس</span>
                        @endif
                    </td>
                    <td>{{ \App\Support\Persian::digits($item->updated_at->format('Y/m/d H:i')) }}</td>
                    <td>
                        <div class="row-actions">
                            <a href="{{ route('admin.pages.edit', $item) }}" class="btn btn-sm">ویرایش</a>
                            @if ($item->is_published)
                            <a href="{{ $item->url() }}" target="_blank" rel="noopener" class="btn btn-sm">مشاهده</a>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="table-empty">هنوز صفحه‌ای ساخته نشده است</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
