@extends('layouts.admin')

@section('title', 'صفحه‌ها')

@section('content')
<div class="admin-head">
    <div>
        <h1 class="admin-title">صفحه‌ها</h1>
        <p class="admin-sub">همه صفحه‌های مستندات</p>
    </div>
    <a href="{{ route('admin.pages.create') }}" class="btn btn-primary">صفحه جدید</a>
</div>

<div class="filter-row">
    <form action="{{ route('admin.pages.index') }}" method="get">
        <label for="group-filter" class="sr-only">فیلتر بر اساس بخش</label>
        <select id="group-filter" name="group" onchange="this.form.submit()">
            <option value="">همه بخش‌ها</option>
            @foreach ($groups as $group)
            <option value="{{ $group->id }}" @selected($filterGroup == $group->id)>{{ $group->title }}</option>
            @endforeach
        </select>
    </form>
</div>

<div class="panel">
    <div class="table-scroll">
        <table class="grid">
            <thead>
                <tr>
                    <th>عنوان</th>
                    <th>بخش</th>
                    <th>ترتیب</th>
                    <th>وضعیت</th>
                    <th>آخرین ویرایش</th>
                    <th><span class="sr-only">عملیات</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pages as $item)
                <tr>
                    <td>{{ $item->title }}</td>
                    <td>{{ $item->group->title }}</td>
                    <td>{{ \App\Support\Persian::digits($item->sort_order) }}</td>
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
                            <form action="{{ route('admin.pages.destroy', $item) }}" method="post" onsubmit="return confirm('این صفحه حذف شود؟')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger">حذف</button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="table-empty">صفحه‌ای پیدا نشد</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($pages->hasPages())
    {{ $pages->links('admin.partials.pagination') }}
    @endif
</div>
@endsection
