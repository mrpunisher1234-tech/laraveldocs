@extends('layouts.admin')

@section('title', 'مقالات وبلاگ')

@section('content')
<div class="admin-head">
    <div>
        <h1 class="admin-title">مقالات وبلاگ</h1>
        <p class="admin-sub">مدیریت مقالات صفحهٔ وبلاگ و راهنمای انتشار</p>
    </div>
    <a href="{{ route('admin.blog.create') }}" class="btn btn-primary">مقاله جدید</a>
</div>

<div class="panel">
    <div class="table-scroll">
        <table class="grid">
            <thead>
                <tr>
                    <th>عنوان</th>
                    <th>دسته</th>
                    <th>تاریخ انتشار</th>
                    <th>وضعیت</th>
                    <th><span class="sr-only">عملیات</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($posts as $item)
                <tr>
                    <td>{{ $item->title }}</td>
                    <td>{{ $item->category ?: '—' }}</td>
                    <td>{{ \App\Support\Persian::date($item->published_at ?? $item->created_at) }}</td>
                    <td>
                        @if ($item->is_published)
                        <span class="badge badge-green">منتشرشده</span>
                        @else
                        <span class="badge badge-gray">پیش‌نویس</span>
                        @endif
                    </td>
                    <td>
                        <div class="row-actions">
                            <a href="{{ route('admin.blog.edit', $item) }}" class="btn btn-sm">ویرایش</a>
                            @if ($item->is_published)
                            <a href="{{ route('blog.show', ['post' => $item->slug]) }}" target="_blank" rel="noopener" class="btn btn-sm">مشاهده</a>
                            @endif
                            <form action="{{ route('admin.blog.destroy', $item) }}" method="post" onsubmit="return confirm('این مقاله حذف شود؟')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger">حذف</button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="table-empty">مقاله‌ای ثبت نشده است</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($posts->hasPages())
    {{ $posts->links('admin.partials.pagination') }}
    @endif
</div>
@endsection
