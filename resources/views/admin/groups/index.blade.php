@extends('layouts.admin')

@section('title', 'بخش‌ها')

@section('content')
<div class="admin-head">
    <div>
        <h1 class="admin-title">بخش‌ها</h1>
        <p class="admin-sub">گروه‌بندی صفحه‌های مستندات در منوی کنار</p>
    </div>
    <a href="{{ route('admin.groups.create') }}" class="btn btn-primary">بخش جدید</a>
</div>

<div class="panel">
    <div class="table-scroll">
        <table class="grid">
            <thead>
                <tr>
                    <th>عنوان</th>
                    <th>اسلاگ</th>
                    <th>ترتیب</th>
                    <th>تعداد صفحه</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($groups as $group)
                <tr>
                    <td>{{ $group->title }}</td>
                    <td><code>{{ $group->slug }}</code></td>
                    <td>{{ \App\Support\Persian::digits($group->sort_order) }}</td>
                    <td>{{ \App\Support\Persian::digits($group->pages_count) }}</td>
                    <td>
                        <div class="row-actions">
                            <a href="{{ route('admin.pages.index', ['group' => $group->id]) }}" class="btn btn-sm">صفحه‌ها</a>
                            <a href="{{ route('admin.groups.edit', $group) }}" class="btn btn-sm">ویرایش</a>
                            <form action="{{ route('admin.groups.destroy', $group) }}" method="post"
                                  onsubmit="return confirm('این بخش و همه صفحه‌هایش حذف شوند؟')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger">حذف</button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" style="text-align:center;color:var(--muted-fg);">هنوز بخشی ساخته نشده است</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
