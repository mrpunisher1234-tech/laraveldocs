<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\GroupController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\DocsController;
use App\Http\Controllers\IssueReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('docs.index'));

Route::get('/login', fn () => redirect()->route('admin.login'))->name('login');

Route::prefix('docs')->group(function () {
    Route::get('/', [DocsController::class, 'index'])->name('docs.index');
    Route::get('/{group}/{page}', [DocsController::class, 'show'])->name('docs.page');
});

Route::get('/search', [DocsController::class, 'search'])->name('docs.search');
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

        Route::post('media/upload', [MediaController::class, 'upload'])->name('admin.media.upload');

        Route::get('settings', [SettingsController::class, 'edit'])->name('admin.settings.edit');
        Route::put('settings', [SettingsController::class, 'update'])->name('admin.settings.update');
        Route::post('settings/downloads/{download}/unlink', [SettingsController::class, 'unlinkDownload'])
            ->name('admin.downloads.unlink');
        Route::post('settings/downloads/{download}/file-delete', [SettingsController::class, 'deleteDownloadFile'])
            ->name('admin.downloads.file-delete');

        Route::get('reports', [ReportController::class, 'index'])->name('admin.reports.index');
        Route::delete('reports/{report}', [ReportController::class, 'destroy'])->name('admin.reports.destroy');
    });
});
