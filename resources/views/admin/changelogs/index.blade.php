@extends('layouts.admin')

@section('title', 'نسخه‌ها')

@section('content')
<div class="admin-head">
    <div>
        <h1 class="admin-title">نسخه‌ها</h1>
        <p class="admin-sub">فهرست نسخه‌های منتشرشده در صفحهٔ تغییرات</p>
    </div>
    <a href="{{ route('admin.changelogs.create') }}" class="btn btn-primary">نسخه جدید</a>
</div>

<div class="panel">
    <div class="table-scroll">
        <table class="grid">
            <thead>
                <tr>
                    <th>نسخه</th>
                    <th>عنوان</th>
                    <th>تاریخ انتشار</th>
                    <th>وضعیت</th>
                    <th><span class="sr-only">عملیات</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($changelogs as $item)
                <tr>
                    <td><code>{{ $item->version }}</code></td>
                    <td>{{ $item->title }}</td>
                    <td>{{ \App\Support\Persian::date($item->released_at) }}</td>
                    <td>
                        @if ($item->is_published)
                        <span class="badge badge-green">منتشرشده</span>
                        @else
                        <span class="badge badge-gray">پیش‌نویس</span>
                        @endif
                    </td>
                    <td>
                        <div class="row-actions">
                            <a href="{{ route('admin.changelogs.edit', $item) }}" class="btn btn-sm">ویرایش</a>
                            <a href="{{ route('changelog.index') }}" target="_blank" rel="noopener" class="btn btn-sm">مشاهده</a>
                            <form action="{{ route('admin.changelogs.destroy', $item) }}" method="post" onsubmit="return confirm('این نسخه حذف شود؟')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger">حذف</button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="table-empty">نسخه‌ای ثبت نشده است</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($changelogs->hasPages())
    {{ $changelogs->links('admin.partials.pagination') }}
    @endif
</div>
@endsection
