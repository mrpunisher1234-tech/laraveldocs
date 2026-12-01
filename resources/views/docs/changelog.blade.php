@extends('layouts.docs')

@section('title', 'تغییرات نسخه')
@section('description', 'فهرست نسخه‌های منتشرشدهٔ '.config('docs.name').' همراه با قابلیت‌های جدید و رفع باگ‌ها')

@section('content')
@include('docs.partials.changelog-fragment', [
    'entries' => $entries,
    'hasMore' => $hasMore,
    'nextPage' => $nextPage,
])
@endsection
