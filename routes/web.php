<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\BlogController as AdminBlogController;
use App\Http\Controllers\Admin\ChangelogController as AdminChangelogController;
use App\Http\Controllers\Admin\GroupController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\ChangelogController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\DocsController;
use App\Http\Controllers\DownloadRedirectController;
use App\Http\Controllers\IssueReportController;
use App\Http\Controllers\LandingController;
use App\Support\LandingMedia;
use Illuminate\Support\Facades\Route;

Route::get('/', LandingController::class)->name('home');

Route::get('/download/{platform}', DownloadRedirectController::class)
    ->whereIn('platform', ['windows', 'windows-portable', 'macos', 'macos-intel', 'linux'])
    ->name('downloads.redirect');

Route::get('/login', fn () => redirect()->route('admin.login'))->name('login');

Route::prefix('docs')->group(function () {
    Route::get('/', [DocsController::class, 'index'])->name('docs.index');
    Route::get('/{group}/{page}', [DocsController::class, 'show'])->name('docs.page');
});

Route::get('/changelog', [ChangelogController::class, 'index'])->name('changelog.index');

Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{post:slug}', [BlogController::class, 'show'])->name('blog.show');

Route::get('/search', [DocsController::class, 'search'])
    ->middleware('throttle:30,1')
    ->name('docs.search');

// robots.txt پویا | مسیرهای مدیریتی و جستجو بسته + اشاره به سایت‌مپ
Route::get('/robots.txt', function () {
    $lines = [
        'User-agent: *',
        'Disallow: /admin',
        'Disallow: /admin/',
        'Disallow: /login',
        'Disallow: /search',
        'Disallow: /api/',
        'Allow: /',
        '',
        'Sitemap: '.route('sitemap'),
    ];

    return response(implode("
", $lines)."
", 200, [
        'Content-Type' => 'text/plain; charset=UTF-8',
        'Cache-Control' => 'public, max-age=3600',
    ]);
})->name('robots');

// سایت‌مپ استاندارد | صفحههای منتشرشده به ترتیب
Route::get('/sitemap.xml', function () {
    $pages = App\Models\DocPage::query()
        ->published()
        ->with('group')
        ->orderBy('group_id')
        ->orderBy('sort_order')
        ->get()
        ->filter(fn ($page) => $page->group !== null);

    $latest = $pages->max('updated_at');
    $homeLastMod = $latest ? \Illuminate\Support\Carbon::parse($latest)->toAtomString() : now()->toAtomString();

    $urls = [[
        'loc' => route('home'),
        'changefreq' => 'weekly',
        'priority' => '1.0',
    ]];

    foreach ($pages as $page) {
        $urls[] = [
            'loc' => route('docs.page', ['group' => $page->group->slug, 'page' => $page->slug]),
            'lastmod' => $page->updated_at ? $page->updated_at->toAtomString() : $homeLastMod,
            'changefreq' => 'weekly',
            'priority' => '0.8',
        ];
    }

    $latestChangelog = App\Models\Changelog::query()
        ->published()
        ->max('updated_at');

    $urls[] = [
        'loc' => route('changelog.index'),
        'lastmod' => $latestChangelog
            ? \Illuminate\Support\Carbon::parse($latestChangelog)->toAtomString()
            : $homeLastMod,
        'changefreq' => 'weekly',
        'priority' => '0.8',
    ];

    $blogPosts = App\Models\BlogPost::query()
        ->published()
        ->orderByDesc('published_at')
        ->orderByDesc('id')
        ->get();

    $latestBlog = $blogPosts->max('updated_at');

    $urls[] = [
        'loc' => route('blog.index'),
        'lastmod' => $latestBlog
            ? \Illuminate\Support\Carbon::parse($latestBlog)->toAtomString()
            : $homeLastMod,
        'changefreq' => 'weekly',
        'priority' => '0.8',
    ];

    foreach ($blogPosts as $post) {
        $blogLastMod = $post->updated_at ?? $post->published_at;

        $urls[] = [
            'loc' => route('blog.show', ['post' => $post->slug]),
            'lastmod' => $blogLastMod
                ? \Illuminate\Support\Carbon::parse($blogLastMod)->toAtomString()
                : $homeLastMod,
            'changefreq' => 'monthly',
            'priority' => '0.7',
        ];
    }

    $xml = '<?xml version="1.0" encoding="UTF-8"?>'."
";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."
";
    foreach ($urls as $item) {
        $xml .= "  <url>
";
        $xml .= '    <loc>'.e($item['loc'])."</loc>
";
        if (isset($item['lastmod'])) {
            $xml .= '    <lastmod>'.e($item['lastmod'])."</lastmod>
";
        }
        $xml .= '    <changefreq>'.e($item['changefreq'])."</changefreq>
";
        $xml .= '    <priority>'.e($item['priority'])."</priority>
";
        $xml .= "  </url>
";
    }
    $xml .= '</urlset>';

    return response($xml, 200, [
        'Content-Type' => 'application/xml; charset=UTF-8',
        'Cache-Control' => 'public, max-age=3600',
    ]);
})->name('sitemap');
Route::get('/api/search', [DocsController::class, 'apiSearch'])
    ->middleware('throttle:60,1')
    ->name('docs.api-search');

// ثبت گزارش مشکل از پایین صفحه‌های مستندات
Route::post('/report', [IssueReportController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('docs.report.store');

Route::prefix('admin')->group(function () {
    Route::get('login', [AdminController::class, 'loginForm'])
        ->middleware('guest')
        ->name('admin.login');
    Route::post('login', [AdminController::class, 'login'])
        ->middleware(['guest', 'throttle:5,1'])
        ->name('admin.login.submit');
    Route::post('logout', [AdminController::class, 'logout'])
        ->middleware('auth')
        ->name('admin.logout');

    Route::middleware('auth')->group(function () {
        Route::get('/', [AdminController::class, 'dashboard'])->name('admin.dashboard');

        Route::resource('groups', GroupController::class)
            ->except(['show'])
            ->names('admin.groups');

        Route::resource('pages', PageController::class)
            ->except(['show'])
            ->names('admin.pages');

        Route::resource('changelogs', AdminChangelogController::class)
            ->except(['show'])
            ->names('admin.changelogs');

        Route::resource('blog', AdminBlogController::class)
            ->except(['show'])
            ->names('admin.blog');

        Route::post('media/upload', [MediaController::class, 'upload'])->name('admin.media.upload');

        Route::get('settings', [SettingsController::class, 'edit'])->name('admin.settings.edit');
        Route::put('settings', [SettingsController::class, 'update'])->name('admin.settings.update');
        Route::get('settings/landing-media', [SettingsController::class, 'editLandingMedia'])->name('admin.settings.landing-media.edit');
        Route::put('settings/landing-media', [SettingsController::class, 'updateLandingMedia'])->name('admin.settings.landing-media.update');
        Route::put('settings/landing-media/order', [SettingsController::class, 'updateLandingOrder'])->name('admin.settings.landing-media.order');
        Route::match(['put', 'delete'], 'settings/landing-media/portrait-posters/{slide}', [SettingsController::class, 'updateLandingPortraitPoster'])
            ->name('admin.settings.landing-media.portrait-poster');
        Route::delete('settings/landing-media/gallery/{item}', [SettingsController::class, 'deleteLandingGalleryItem'])
            ->where('item', 'wide|[a-f0-9-]{36}')->name('admin.settings.landing-media.destroy');
        Route::delete('settings/landing-media/slots/{slot}', [SettingsController::class, 'deleteLandingSlot'])
            ->whereIn('slot', array_keys(LandingMedia::SLOTS))->name('admin.settings.landing-media.slot.destroy');
        Route::put('settings/samandehi-logo', [SettingsController::class, 'updateSamandehiLogo'])->name('admin.settings.samandehi-logo.update');
        Route::delete('settings/samandehi-logo', [SettingsController::class, 'deleteSamandehiLogo'])->name('admin.settings.samandehi-logo.destroy');
        Route::get('settings/landing-content', [SettingsController::class, 'editLandingContent'])->name('admin.settings.landing-content.edit');
        Route::put('settings/landing-content', [SettingsController::class, 'updateLandingContent'])->name('admin.settings.landing-content.update');
        Route::post('settings/downloads/{download}/unlink', [SettingsController::class, 'unlinkDownload'])
            ->name('admin.downloads.unlink');
        Route::post('settings/downloads/{download}/file-delete', [SettingsController::class, 'deleteDownloadFile'])
            ->name('admin.downloads.file-delete');

        Route::get('reports', [ReportController::class, 'index'])->name('admin.reports.index');
        Route::delete('reports/{report}', [ReportController::class, 'destroy'])->name('admin.reports.destroy');
    });
});
