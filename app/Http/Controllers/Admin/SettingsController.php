<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\UploadLimit;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class SettingsController extends Controller
{
    /**
     * کلید تنظیم نشانی ← کلید فیلد آپلود همان دکمه.
     *
     * @var array<string, array{file: string, prefix: string, title: string}>
     */
    private const DOWNLOADS = [
        'download_windows_url' => [
            'file' => 'download_windows_file',
            'prefix' => 'windows',
            'title' => 'دانلود برنامه دسکتاپ (ویندوز)',
        ],
        'download_portable_url' => [
            'file' => 'download_portable_file',
            'prefix' => 'portable',
            'title' => 'نسخه پرتابل',
        ],
    ];

    private const PROMO_URL_KEY = 'promo_banner_url';

    public function edit(): View
    {
        $files = [];

        foreach (self::DOWNLOADS as $urlKey => $config) {
            $url = Setting::get($urlKey);
            $files[$urlKey] = [
                'url' => $url,
                'size' => $this->localSize($url),
            ];
        }

        return view('admin.settings', [
            'downloads' => $files,
            'promoBannerUrl' => Setting::get(self::PROMO_URL_KEY),
            'promoBannerImage' => 'images/bg.png',
            'maxUploadLabel' => UploadLimit::label(UploadLimit::maxBytes()),
            'phpUploadLabel' => UploadLimit::labelOf('upload_max_filesize'),
            'phpPostLabel' => UploadLimit::labelOf('post_max_size'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        // سقف فایل از php.ini خوانده می‌شود؛ اگر نامحدود بود قانون max اضافه نمی‌شود.
        $maxKb = UploadLimit::maxKb();

        $rules = [
            self::PROMO_URL_KEY => ['nullable', 'string', 'max:2048', $this->urlRule()],
        ];

        foreach (self::DOWNLOADS as $urlKey => $config) {
            $rules[$urlKey] = ['nullable', 'string', 'max:2048', $this->urlRule()];
            $rules[$config['file']] = array_values(array_filter([
                'nullable',
                'file',
                $maxKb !== null ? 'max:'.$maxKb : null,
                'extensions:exe,msi,zip,7z,rar',
            ]));
        }

        $data = $request->validate($rules, [], [
            'download_windows_url' => 'نشانی دانلود ویندوز',
            'download_portable_url' => 'نشانی نسخه پرتابل',
            'download_windows_file' => 'فایل نصبی ویندوز',
            'download_portable_file' => 'فایل نسخه پرتابل',
            self::PROMO_URL_KEY => 'نشانی بنر بالای مستندات',
        ]);

        Setting::put(self::PROMO_URL_KEY, trim((string) ($data[self::PROMO_URL_KEY] ?? '')));

        foreach (self::DOWNLOADS as $urlKey => $config) {
            $upload = $request->file($config['file']);

            if ($upload !== null) {
                // فایل قبلی فقط بعد از موفقیت انتقال فایل جدید پاک می‌شود
                // (داخل storeDownload انجام می‌شود).
                $fileName = $this->storeDownload($upload, $config['prefix']);
                Setting::put($urlKey, '/downloads/'.$fileName);

                continue;
            }

            Setting::put($urlKey, trim((string) ($data[$urlKey] ?? '')));
        }

        return redirect()
            ->route('admin.settings.edit')
            ->with('success', 'تنظیمات دانلود ذخیره شد.');
    }

    private function urlRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $value = trim((string) $value);

            if ($value === '') {
                return;
            }

            if (! preg_match('#^(https?://|/)#i', $value)) {
                $fail('نشانی باید با http:// یا https:// شروع شود یا نسبی باشد، مثل /downloads/app.exe');
            }
        };
    }

    /**
     * فایل آپلودشده را مستقیم از پوشهٔ موقت به public/downloads منتقل می‌کند.
     *
     * move() از move_uploaded_file() استفاده می‌کند و چون مبدأ و مقصد روی یک درایو
     * هستند، در عمل یک rename است (چند میلی‌ثانیه) به‌جای کپی دوبارهٔ صدها مگابایت.
     */
    private function storeDownload(UploadedFile $upload, string $prefix): string
    {
        if (! $upload->isValid()) {
            throw new RuntimeException($upload->getErrorMessage());
        }

        $disk = Storage::disk('downloads');
        $targetDir = $disk->path('');
        File::ensureDirectoryExists($targetDir);

        $extension = strtolower($upload->getClientOriginalExtension() ?: 'bin');
        $extension = preg_replace('/[^a-z0-9]/', '', $extension) ?: 'bin';

        // پسوند تصادفی اضافه می‌شود تا اگر همان ثانیه دو بار آپلود شد یا نسخه جدید
        // جایگزین شد، مرورگر نسخهٔ کش‌شدهٔ قبلی را تحویل ندهد.
        $fileName = $prefix.'-'.now()->format('Ymd-His').'-'.Str::lower(Str::random(6)).'.'.$extension;

        $upload->move($targetDir, $fileName);

        if (! is_file($targetDir.DIRECTORY_SEPARATOR.$fileName)) {
            throw new RuntimeException('انتقال فایل آپلودشده کامل نشد.');
        }

        // فایل‌های قبلی همین بخش، فقط بعد از موفقیت انتقال پاک می‌شوند.
        $this->deleteUploadsWithPrefix($prefix, $fileName);

        return $fileName;
    }

    private function deleteUploadsWithPrefix(string $prefix, ?string $keep = null): void
    {
        $disk = Storage::disk('downloads');

        foreach ($disk->files() as $file) {
            $name = basename($file);

            if ($name !== $keep && str_starts_with($name, $prefix.'-')) {
                $disk->delete($file);
            }
        }
    }

    /**
     * حجم فایل محلی که خودمان آپلود کرده‌ایم؛ برای نشانی خارجی null برمی‌گردد.
     */
    private function localSize(?string $url): ?int
    {
        if ($url === null || ! str_starts_with($url, '/downloads/')) {
            return null;
        }

        $path = basename($url);
        $disk = Storage::disk('downloads');

        return $disk->exists($path) ? $disk->size($path) : null;
    }
}