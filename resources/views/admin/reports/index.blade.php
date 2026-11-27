@extends('layouts.admin')

@section('title', 'گزارش مشکل‌ها')

@section('content')
<div class="admin-head">
    <div>
        <h1 class="admin-title">گزارش مشکل‌ها</h1>
        <p class="admin-sub">پیام‌هایی که کاربران از پایین صفحه‌های مستندات فرستاده‌اند</p>
    </div>
</div>

<div class="panel">
    <div class="table-scroll">
        <table class="grid">
            <thead>
                <tr>
                    <th>تاریخ</th>
                    <th>ایمیل</th>
                    <th>صفحه</th>
                    <th>متن گزارش</th>
                    <th><span class="sr-only">عملیات</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($reports as $report)
                <tr>
                    <td style="white-space:nowrap;">{{ \App\Support\Persian::digits($report->created_at->format('Y/m/d H:i')) }}</td>
                    <td dir="ltr" style="white-space:nowrap;">
                        <a href="mailto:{{ $report->email }}">{{ $report->email }}</a>
                    </td>
                    <td>
                        @if ($report->page_url)
                        <a href="{{ $report->page_url }}" target="_blank" rel="noopener">{{ $report->page_title ?: $report->page_url }}</a>
                        @else
                        {{ $report->page_title ?: '—' }}
                        @endif
                    </td>
                    <td style="max-width:420px;">
                        <div style="white-space:pre-wrap; line-height:1.8;">{{ $report->message }}</div>
                    </td>
                    <td>
                        <div class="row-actions">
                            <form action="{{ route('admin.reports.destroy', $report) }}" method="post" onsubmit="return confirm('این گزارش حذف شود؟')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger">حذف</button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="table-empty">هنوز گزارشی ثبت نشده است</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($reports->hasPages())
    {{ $reports->links('admin.partials.pagination') }}
    @endif
</div>
@endsection