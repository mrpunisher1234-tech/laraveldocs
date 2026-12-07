@extends('layouts.docs')

@section('content')
@include('blog.partials.index-fragment', [
    'posts' => $posts,
    'categories' => $categories,
    'search' => $search,
    'activeCategory' => $activeCategory,
    'promoBannerUrl' => $promoBannerUrl,
])
@endsection
