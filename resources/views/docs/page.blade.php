@extends('layouts.docs')

@section('title', $page->title)
@section('description', $page->summary ?: $page->title . ' | راهنمای ' . config('docs.name'))

@push('jsonld')
<script type="application/ld+json" data-docs-page-jsonld="1">
@json($techArticle)
</script>
<script type="application/ld+json" data-docs-page-jsonld="1">
@json($breadcrumb)
</script>
@endpush

@section('content')
@include('docs.partials.page-fragment')
@endsection
