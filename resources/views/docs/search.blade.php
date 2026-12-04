@extends('layouts.docs')
@section('robots', 'noindex, nofollow')

@section('title', 'جستجو')
@section('description', 'جستجو در راهنمای ' . config('docs.name'))

@section('content')
<article class="doc-article">
    <div class="doc-meta-row">
        <span class="doc-breadcrumb">مستندات</span>
    </div>

    <h1 class="doc-h1">جستجو در مستندات و وبلاگ</h1>

    <form action="{{ route('docs.search') }}" method="get" class="search-page-form" role="search">
        <label for="page-search" class="sr-only">عبارت جستجو</label>
        <input type="search" id="page-search" name="q" value="{{ $q }}" placeholder="جستجو در مستندات و وبلاگ..." maxlength="100" autofocus>
        <button type="submit">جستجو</button>
    </form>

    @if (mb_strlen($q) > 100)
        <p class="search-empty">عبارت جستجو باید حداکثر ۱۰۰ نویسه باشد.</p>
    @elseif (mb_strlen($q) >= 2)
        @if ($results->isEmpty() && $blogResults->isEmpty())
        <div class="search-empty-state">
            <h2>نتیجه‌ای پیدا نشد</h2>
            <p>برای «{{ $q }}» صفحه‌ای پیدا نکردیم. عبارت کوتاه‌تری مثل «پرداخت»، «اسپلش» یا «آدرس» را امتحان کنید.</p>
        </div>
        @else
        <p class="search-count">{{ \App\Support\Persian::digits($results->count() + $blogResults->count()) }} نتیجه برای «{{ $q }}»</p>
        @if ($results->isNotEmpty())
        <div class="search-list">
            @foreach ($results as $result)
            <a href="{{ $result['url'] }}" class="search-item">
                <span class="search-item-group">{{ $result['page']->group->title }}</span>
                <span class="search-item-title">{{ $result['page']->title }}</span>
                <span class="search-item-snippet">{{ $result['snippet'] }}</span>
            </a>
            @endforeach
        </div>
        @endif

        @if ($blogResults->isNotEmpty())
        <section class="search-page-blog-section" aria-label="مقالات وبلاگ">
            <h2 class="search-page-blog-title">مقالات وبلاگ</h2>
            <div class="search-list">
                @foreach ($blogResults as $result)
                <a href="{{ $result['url'] }}" class="search-item search-page-blog-card">
                    <span class="search-item-group">وبلاگ</span>
                    <span class="search-item-title">{{ $result['post']->title }}</span>
                    <span class="search-item-snippet">{{ $result['snippet'] }}</span>
                </a>
                @endforeach
            </div>
        </section>
        @endif
        @endif
    @else
        <p class="search-hint">برای پیدا کردن یک آموزش، حداقل دو نویسه بنویسید.</p>
    @endif
</article>
@endsection
