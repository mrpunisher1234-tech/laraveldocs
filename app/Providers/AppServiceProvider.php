<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // نشانی دکمه‌های دانلود در هدر مستندات.
        // اگر جدول تنظیمات هنوز ساخته نشده باشد (مثلاً migrate بعد از استقرار
        // فراموش شده باشد)، هدر نباید کل سایت را از کار بیندازد؛ فقط دکمه‌ها پنهان می‌شوند.
        View::composer('layouts.docs', function ($view): void {
            $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

            $siteJsonLd = json_encode([
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => config('docs.name'),
                'url' => url('/'),
                'inLanguage' => 'fa-IR',
            ], $flags);

            $appJsonLd = json_encode([
                '@context' => 'https://schema.org',
                '@type' => 'SoftwareApplication',
                'name' => config('docs.name'),
                'applicationCategory' => 'DeveloperApplication',
                'operatingSystem' => 'Android, Windows, macOS, Linux',
                'url' => url('/'),
                'inLanguage' => 'fa-IR',
            ], $flags);

            try {
                $gaEnabled = Setting::get('ga_enabled') === '1';
                $gaMeasurementId = strtoupper(trim((string) Setting::get('ga_measurement_id')));
                $gaActive = $gaEnabled && preg_match('/^G-[A-Z0-9]{4,20}$/', $gaMeasurementId) === 1;
                $cookieBannerEnabled = Setting::get('cookie_banner_enabled') === '1';

                $view->with([
                    'downloadWindowsUrl' => Setting::get('download_windows_url'),
                    'downloadPortableUrl' => Setting::get('download_portable_url'),
                    'downloadMacosUrl' => Setting::get('download_macos_url'),
                    'downloadMacosIntelUrl' => Setting::get('download_macos_intel_url'),
                    'downloadLinuxUrl' => Setting::get('download_linux_url'),
                    'siteJsonLd' => $siteJsonLd,
                    'appJsonLd' => $appJsonLd,
                    'cookieBannerEnabled' => $cookieBannerEnabled,
                    'gaActive' => $gaActive,
                    'gaMeasurementId' => $gaMeasurementId,
                ]);
            } catch (QueryException $exception) {
                Log::warning('خواندن تنظیمات دانلود ناموفق بود: '.$exception->getMessage());

                $view->with([
                    'downloadWindowsUrl' => null,
                    'downloadPortableUrl' => null,
                    'downloadMacosUrl' => null,
                    'downloadMacosIntelUrl' => null,
                    'downloadLinuxUrl' => null,
                    'siteJsonLd' => $siteJsonLd,
                    'appJsonLd' => $appJsonLd,
                    'cookieBannerEnabled' => false,
                    'gaActive' => false,
                    'gaMeasurementId' => '',
                ]);
            }
        });
    }
}