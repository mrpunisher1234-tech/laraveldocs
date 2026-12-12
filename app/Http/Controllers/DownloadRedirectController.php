<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\RedirectResponse;

class DownloadRedirectController extends Controller
{
    private const SETTING_KEYS = [
        'windows' => 'download_windows_url',
        'windows-portable' => 'download_portable_url',
        'macos' => 'download_macos_url',
        'macos-intel' => 'download_macos_intel_url',
        'linux' => 'download_linux_url',
    ];

    public function __invoke(string $platform): RedirectResponse
    {
        $target = Setting::get(self::SETTING_KEYS[$platform]);

        abort_if($target === null || ! $this->isRedirectTarget($target), 404);

        return redirect()->away($target, 302, [
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    private function isRedirectTarget(string $target): bool
    {
        if (preg_match('/[\x00-\x20\x7f]/', $target) || str_contains($target, '\\')) {
            return false;
        }

        if (str_starts_with($target, '/') && ! str_starts_with($target, '//')) {
            return true;
        }

        $parts = parse_url($target);

        return isset($parts['host'])
            && in_array(strtolower($parts['scheme'] ?? 'https'), ['http', 'https'], true);
    }
}
