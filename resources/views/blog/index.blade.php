@extends('layouts.docs')

@section('title', 'وبلاگ و راهنمای انتشار')
@section('description', 'مقالات آموزشی، تجربه‌های واقعی انتشار در گوگل‌پلی، اپ‌استور، کافه‌بازار و نکات ساخت اپلیکیشن وردپرس')

@push('jsonld')
@php
    $encodedBlogLd = json_encode($blogJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
@endphp
<script type="application/ld+json" data-docs-page-jsonld="1">{!! $encodedBlogLd !!}</script>
@endpush

@section('content')
@include('blog.partials.index-fragment', [
    'posts' => $posts,
    'categories' => $categories,
    'search' => $search,
    'activeCategory' => $activeCategory,
    'promoBannerUrl' => $promoBannerUrl,
])
@endsection
