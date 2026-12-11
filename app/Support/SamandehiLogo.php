<?php

namespace App\Support;

use App\Models\Setting;
use DOMDocument;
use enshrined\svgSanitize\Sanitizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

final class SamandehiLogo
{
    private const KEY = 'samandehi_logo';

    private const LINK_KEY = 'samandehi_logo_link';

    private const DIRECTORY = 'images/samandehi';

    public static function url(): ?string
    {
        $path = self::managedPath(Setting::get(self::KEY));

        return $path !== null && is_file(public_path($path)) ? asset($path) : null;
    }

    public static function link(): ?string
    {
        $link = Setting::get(self::LINK_KEY);

        return $link !== null && Str::isUrl($link, ['http', 'https']) ? $link : null;
    }

    public static function save(UploadedFile|string|null $artwork, ?string $link, bool $saveLink): void
    {
        $filename = $artwork === null ? null : self::storeArtwork($artwork);

        try {
            DB::transaction(function () use ($filename, $link, $saveLink): void {
                if ($saveLink) {
                    Setting::put(self::LINK_KEY, $link);
                }

                if ($filename !== null) {
                    self::updateArtwork($filename);
                }
            });
        } catch (Throwable $exception) {
            if ($filename !== null) {
                File::delete(public_path(self::DIRECTORY.'/'.$filename));
            }

            throw $exception;
        }
    }

    public static function delete(): void
    {
        DB::transaction(function (): void {
            Setting::put(self::LINK_KEY, null);
            self::updateArtwork(null);
        });
    }

    private static function storeArtwork(UploadedFile|string $artwork): string
    {
        $svg = is_string($artwork) ? self::sanitizeSvg($artwork) : null;
        $extension = $artwork instanceof UploadedFile ? $artwork->extension() : 'svg';
        $filename = 'samandehi-'.Str::uuid().'.'.$extension;
        $directory = public_path(self::DIRECTORY);
        File::ensureDirectoryExists($directory);

        if ($artwork instanceof UploadedFile) {
            $artwork->move($directory, $filename);
        } else {
            $path = $directory.DIRECTORY_SEPARATOR.$filename;

            if (File::put($path, $svg) !== strlen($svg)) {
                File::delete($path);

                throw new RuntimeException('The SVG logo could not be saved.');
            }
        }

        return $filename;
    }

    private static function sanitizeSvg(string $source): string
    {
        $sanitizer = new Sanitizer;
        $sanitizer->removeRemoteReferences(true);
        $clean = $sanitizer->sanitize($source);
        $document = new DOMDocument;
        $namespace = 'http://www.w3.org/2000/svg';

        if (is_string($clean) && $clean !== '' && $document->loadXML($clean, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            $root = $document->documentElement;

            if ($root?->localName === 'svg' && in_array($root->namespaceURI, [null, $namespace], true)) {
                if ($root->namespaceURI === null) {
                    $root->setAttribute('xmlns', $namespace);
                }

                $svg = $document->saveXML($root);

                if (is_string($svg)) {
                    return $svg;
                }
            }
        }

        throw ValidationException::withMessages(['samandehi_logo_svg' => 'کد معتبر و کامل SVG را وارد کنید.']);
    }

    private static function updateArtwork(?string $filename): void
    {
        $setting = Setting::query()->where('key', self::KEY)->lockForUpdate()->first() ?? new Setting(['key' => self::KEY]);
        $previous = self::managedPath($setting->value);
        $setting->value = $filename;
        $setting->save();
        self::deleteFile($previous);
    }

    private static function managedPath(?string $filename): ?string
    {
        return $filename !== null && preg_match('/\Asamandehi-[a-f0-9-]{36}\.(?:jpe?g|png|webp|svg)\z/', $filename) === 1
            ? self::DIRECTORY.'/'.$filename
            : null;
    }

    private static function deleteFile(?string $path): void
    {
        if ($path !== null && is_file(public_path($path)) && ! File::delete(public_path($path))) {
            throw new RuntimeException('The Samandehi logo could not be deleted.');
        }
    }
}
