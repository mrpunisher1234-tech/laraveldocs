@extends('layouts.docs')

@section('title', $post->title)
@section('description', $metaDesc)

@push('jsonld')
@php
    $encodedPostLd = json_encode($postJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
@endphp
<script type="application/ld+json" data-docs-page-jsonld="1">{!! $encodedPostLd !!}</script>
@endpush

@section('content')
@include('blog.partials.show-fragment', [
    'post' => $post,
    'prevPost' => $prevPost,
    'nextPost' => $nextPost,
    'promoBannerUrl' => $promoBannerUrl,
])
@endsection
