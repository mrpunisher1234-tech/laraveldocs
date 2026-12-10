{{-- لایهٔ انیمیشن جریان خون روی لوگو؛ داخل <span class="brand-mark"> یا <span class="admin-logo-mark"> بعد از <img> قرار بگیرد --}}
{{-- پیشفرض برای logo.svg با viewBox="0 0 100 100"؛ برای favicon.svg (viewBox="40 42 174 172") مختصات هماهنگشده را پاس بدهید --}}
@php
    $bloodViewBox = $bloodViewBox ?? '0 0 100 100';
    $bloodPath = $bloodPath ?? 'M15 22V78H34V42H50V78H69V22H85V78';
    $bloodStrokeWidth = $bloodStrokeWidth ?? null;
@endphp
<svg class="blood-overlay" viewBox="{{ $bloodViewBox }}" aria-hidden="true">
    <path class="blood-path" d="{{ $bloodPath }}" pathLength="310"@if ($bloodStrokeWidth) style="stroke-width: {{ $bloodStrokeWidth }};"@endif/>
</svg>
