<div class="blog-shell">
    <a @if (! empty($promoBannerUrl)) href="{{ $promoBannerUrl }}" target="_blank" rel="noopener noreferrer" @else aria-disabled="true" @endif
       class="promo-banner"
       aria-label="خرید افزونه وردپرس به اپلیکیشن موبایل از سایت راست‌چین">
        <img src="{{ asset('images/bg.png') }}" alt="" width="940" height="340" class="promo-banner-bg" aria-hidden="true">
        <span class="promo-banner-overlay" aria-hidden="true"></span>
        <span class="promo-banner-inner">
            <span class="promo-banner-text">خرید افزونه وردپرس به اپلیکیشن موبایل از سایت راست‌چین</span>
            <span class="promo-banner-btn">مشاهده و خرید</span>
        </span>
    </a>

    <header class="blog-hero">
        <div class="blog-hero-text">
            <h1 class="blog-hero-title">وبلاگ و راهنمای انتشار</h1>
            <p class="blog-hero-sub">تجربه‌های عملی انتشار اپ در مارکت‌ها، نکات فنی و آموزش‌های کاربردی.</p>
        </div>

        @if (! empty($categories) && count($categories) > 0)
        <div class="blog-cat-dropdown" id="blogCategoryDropdown">
            <button type="button"
                    @class(['download-trigger', 'blog-cat-trigger', 'has-filter' => ! empty($activeCategory)])
                    id="blogCategoryTrigger"
                    aria-haspopup="true"
                    aria-expanded="false"
                    aria-controls="blogCategoryMenu"
                    aria-label="فیلتر دسته‌بندی وبلاگ">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="download-icon" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                <span>{{ ! empty($activeCategory) ? $activeCategory : 'همه دسته‌ها' }}</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="download-caret" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </button>
            <div class="download-menu blog-cat-menu" id="blogCategoryMenu" hidden>
                <a href="{{ route('blog.index') }}"
                   @class(['download-menu-item', 'is-active' => empty($activeCategory)])>
                    <span>همه مطالب</span>
                </a>
                @foreach ($categories as $category)
                    <a href="{{ route('blog.index', ['category' => $category]) }}"
                       @class(['download-menu-item', 'is-active' => $activeCategory === $category])>
                        <span>{{ $category }}</span>
                    </a>
                @endforeach
            </div>
        </div>
        @endif
    </header>

    @if ($posts->isEmpty())
        <div class="blog-empty">
            <p>هنوز مقاله‌ای با این مشخصات منتشر نشده است.</p>
            @if (! empty($search) || ! empty($activeCategory))
                <a href="{{ route('blog.index') }}" class="download-btn" style="margin-top: 12px;">نمایش همه مقالات</a>
            @endif
        </div>
    @else
        <div class="blog-grid">
            @foreach ($posts as $post)
<article class="blog-card">
                <a href="{{ route('blog.show', ['post' => $post->slug]) }}" class="blog-card-link">
                    @php
                        $coverImage = \App\Support\PageSeo::imageUrl($post->cover_image);
                    @endphp
                    @if ($coverImage)
                        <div class="blog-card-cover" data-media-frame>
                            <img src="{{ $coverImage }}" alt="" aria-hidden="true" loading="lazy" decoding="async">
                        </div>
                    @endif

                    <div class="blog-card-head">
                        <h2 class="blog-card-title">{{ $post->title }}</h2>
                    </div>

                    <div class="blog-card-body">
                        <div class="blog-card-top">
                            @if (! empty($post->category))
                                @php
                                    $catText = $post->category;
                                @endphp
                                <span class="blog-card-badge">
                                    <span class="blog-badge-icon" aria-hidden="true">
                                        @if (str_contains($catText, 'iOS') || str_contains($catText, 'اپل'))
                                            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12.152 6.896c-.948 0-2.415-1.078-3.96-1.04-2.04.027-3.91 1.183-4.961 3.014-2.117 3.675-.546 9.103 1.519 12.09 1.013 1.454 2.208 3.09 3.792 3.039 1.52-.065 2.09-.987 3.935-.987 1.831 0 2.35.987 3.96.948 1.637-.026 2.676-1.48 3.676-2.948 1.156-1.688 1.636-3.325 1.662-3.415-.039-.013-3.182-1.221-3.22-4.857-.026-3.04 2.48-4.494 2.597-4.559-1.429-2.09-3.623-2.324-4.39-2.376-2-.156-3.675 1.09-4.61 1.09zM15.53 3.83c.843-1.012 1.4-2.427 1.245-3.83-1.207.052-2.662.805-3.532 1.818-.78.896-1.454 2.338-1.273 3.714 1.338.104 2.715-.688 3.559-1.701"/></svg>
                                        @elseif (str_contains($catText, 'فلاتر') || str_contains(strtolower($catText), 'flutter'))
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 2 9 4.5-9 4.5-9-4.5L12 2z"/><path d="m3 12 9 4.5 9-4.5"/><path d="m3 17.5 9 4.5 9-4.5"/></svg>
                                        @elseif (str_contains($catText, 'امنیت'))
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/></svg>
                                        @elseif (str_contains($catText, 'اندروید'))
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="6 3 20 12 6 21 6 3"/></svg>
                                        @else
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="8" height="4" x="8" y="2" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="m9 14 2 2 4-4"/></svg>
                                        @endif
                                    </span>
                                    <span>{{ $post->category }}</span>
                                </span>
                            @else
                                <span></span>
                            @endif
                            <span class="blog-card-date">{{ \App\Support\Persian::date($post->published_at ?? $post->created_at) }}</span>
                        </div>

                        @if (! empty($post->summary))
                            <p class="blog-card-summary">{{ $post->summary }}</p>
                        @endif

                        <div class="blog-card-foot">
                            <span class="blog-card-read">{{ \App\Support\Persian::digits($post->readingMinutes()) }} دقیقه مطالعه</span>
                            <span class="blog-card-cta">
                                <span>مطالعه مقاله</span>
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                            </span>
                        </div>
                    </div>
                </a>
            </article>
            @endforeach
        </div>

        @if ($posts->hasPages())
            <div class="blog-pagination">
                {{ $posts->withQueryString()->links('blog.pagination') }}
            </div>
        @endif
    @endif
</div>
