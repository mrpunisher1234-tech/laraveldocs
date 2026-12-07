@extends('layouts.docs')

@section('content')
@include('docs.partials.changelog-fragment', [
    'entries' => $entries,
    'hasMore' => $hasMore,
    'nextPage' => $nextPage,
])
@endsection
