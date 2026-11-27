@if (! empty($current['url']))
<div class="current-download">
    <span class="current-download-label">فایل فعلی:</span>
    <a href="{{ $current['url'] }}" target="_blank" rel="noopener" dir="ltr" class="current-download-url">{{ $current['url'] }}</a>
    @if ($current['size'] !== null)
    <span class="badge badge-gray">{{ \App\Support\Persian::digits(number_format($current['size'] / 1048576, 1)) }} مگابایت</span>
    @else
    <span class="badge badge-gray">نشانی خارجی</span>
    @endif
</div>
@else
<p class="hint">هنوز فایلی تنظیم نشده؛ تا این نشانی خالی باشد دکمه‌اش در هدر سایت نمایش داده نمی‌شود.</p>
@endif