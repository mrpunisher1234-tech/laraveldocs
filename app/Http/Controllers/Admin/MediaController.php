<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\UploadLimit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class MediaController extends Controller
{
    private const VIDEO_EXTENSIONS = ['mp4', 'webm', 'ogg', 'm4v'];
    private const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    public function upload(Request $request): JsonResponse
    {
        $maxKb = UploadLimit::maxKb();
        $allowed = array_merge(self::VIDEO_EXTENSIONS, self::IMAGE_EXTENSIONS);

        $data = $request->validate([
            'storage' => ['nullable', 'in:arvan,local'],
            'file' => array_values(array_filter([
                'required',
                'file',
                $maxKb !== null ? 'max:'.$maxKb : null,
                'extensions:'.implode(',', $allowed),
            ])),
        ], [], [
            'file' => 'فایل مدیا',
        ]);

        $upload = $request->file('file');
        if ($upload === null || ! $upload->isValid()) {
            return response()->json([
                'message' => $upload ? $upload->getErrorMessage() : 'فایل معتبر نیست.',
            ], 422);
        }

        $extension = strtolower($upload->getClientOriginalExtension() ?: 'bin');
        $extension = preg_replace('/[^a-z0-9]/', '', $extension) ?: 'bin';
        $folder = in_array($extension, self::VIDEO_EXTENSIONS, true) ? 'videos' : 'images';

        $dimSuffix = '';
        if ($folder === 'images') {
            $imgSize = @getimagesize($upload->getRealPath());
            if (is_array($imgSize) && ($imgSize[0] ?? 0) > 0 && ($imgSize[1] ?? 0) > 0) {
                $dimSuffix = '-'.(int) $imgSize[0].'x'.(int) $imgSize[1];
            }
        }

        $fileName = now()->format('Ymd-His').'-'.Str::lower(Str::random(6)).$dimSuffix.'.'.$extension;
        $target = ($data['storage'] ?? 'arvan') === 'local' ? 'local' : 'arvan';

        if ($target === 'local') {
            try {
                $targetDir = public_path($folder);
                File::ensureDirectoryExists($targetDir);
                $upload->move($targetDir, $fileName);

                if (! is_file($targetDir.DIRECTORY_SEPARATOR.$fileName)) {
                    return response()->json([
                        'message' => 'ذخیره فایل روی هاست کامل نشد.',
                    ], 500);
                }

                return response()->json([
                    'url' => '/'.$folder.'/'.$fileName,
                    'name' => $upload->getClientOriginalName(),
                    'kind' => $folder === 'videos' ? 'video' : 'image',
                    'storage' => 'local',
                ]);
            } catch (Throwable $exception) {
                return response()->json([
                    'message' => 'خطا در ذخیره فایل روی هاست: '.$exception->getMessage(),
                ], 500);
            }
        }

        $settings = $this->cloudSettings();
        if (! filled($settings['bucket']) || ! filled($settings['key']) || ! filled($settings['secret']) || ! filled($settings['publicUrl'])) {
            return response()->json([
                'message' => 'تنظیمات فضای ابری آروان کامل نیست. ابتدا در «تنظیمات دانلود» کلیدها و نام باکت را ذخیره کنید.',
            ], 422);
        }

        try {
            $disk = Storage::build([
                'driver' => 's3',
                'key' => $settings['key'],
                'secret' => $settings['secret'],
                'region' => $settings['region'],
                'bucket' => $settings['bucket'],
                'endpoint' => $settings['endpoint'],
                'url' => $settings['publicUrl'],
                'use_path_style_endpoint' => $settings['pathStyle'],
                'visibility' => 'public',
                'throw' => true,
                'report' => false,
            ]);

            $storedPath = $disk->putFileAs($folder, $upload, $fileName);
            if ($storedPath === false) {
                return response()->json([
                    'message' => 'آپلود به باکت آروان ناموفق بود.',
                ], 500);
            }

            return response()->json([
                'url' => $settings['publicUrl'].'/'.$folder.'/'.$fileName,
                'name' => $upload->getClientOriginalName(),
                'kind' => $folder === 'videos' ? 'video' : 'image',
                'storage' => 'arvan',
            ]);
        } catch (Throwable $exception) {
            return response()->json([
                'message' => 'خطا در آپلود به آروان: '.$exception->getMessage(),
            ], 500);
        }
    }

    private function settingOrEnv(string $key, string $envKey): mixed
    {
        $stored = Setting::get($key);

        if ($stored !== null && trim((string) $stored) !== '') {
            return $stored;
        }

        // فال‌بک به config/arvan.php (سازگار با config:cache؛ env در کد app استفاده نمیشود)
        $configKey = strtolower(str_replace('ARVAN_', '', $envKey));

        return config('arvan.'.$configKey);
    }

    private function storedSecret(): string
    {
        $stored = Setting::get('arvan_secret_key');

        if ($stored === null || $stored === '') {
            return trim((string) config('arvan.secret_key'));
        }

        try {
            return Crypt::decryptString($stored);
        } catch (Throwable) {
            return trim((string) $stored);
        }
    }

    /**
     * @return array{key: string, secret: string, bucket: string, region: string, endpoint: string, publicUrl: string, pathStyle: bool}
     */
    private function cloudSettings(): array
    {
        $region = trim((string) $this->settingOrEnv('arvan_region', 'ARVAN_REGION')) ?: 'ir-central1';
        $endpoint = trim((string) $this->settingOrEnv('arvan_endpoint', 'ARVAN_ENDPOINT')) ?: 'https://s3.'.$region.'.arvanstorage.ir';
        $bucket = trim((string) $this->settingOrEnv('arvan_bucket', 'ARVAN_BUCKET'));
        $pathStyle = filter_var($this->settingOrEnv('arvan_path_style', 'ARVAN_PATH_STYLE'), FILTER_VALIDATE_BOOLEAN);
        $host = (string) (parse_url($endpoint, PHP_URL_HOST) ?: 's3.'.$region.'.arvanstorage.ir');
        $publicUrl = trim((string) $this->settingOrEnv('arvan_public_url', 'ARVAN_PUBLIC_URL'));

        if ($publicUrl === '') {
            $publicUrl = $pathStyle ? $endpoint.'/'.$bucket : 'https://'.$bucket.'.'.$host;
        }

        $secret = $this->storedSecret();

        return [
            'key' => trim((string) $this->settingOrEnv('arvan_access_key', 'ARVAN_ACCESS_KEY')),
            'secret' => $secret !== '' ? $secret : trim((string) config('arvan.secret_key')),
            'bucket' => $bucket,
            'region' => $region,
            'endpoint' => $endpoint,
            'publicUrl' => rtrim($publicUrl, '/'),
            'pathStyle' => $pathStyle,
        ];
    }
}