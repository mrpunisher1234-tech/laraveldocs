@extends('layouts.docs')

@section('content')
@include('blog.partials.show-fragment', [
    'post' => $post,
    'prevPost' => $prevPost,
    'nextPost' => $nextPost,
    'promoBannerUrl' => $promoBannerUrl,
    'coverImage' => $coverImage,
])
@endsection
