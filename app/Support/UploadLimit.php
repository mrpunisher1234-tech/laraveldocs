<?php

namespace App\Support;

/**
 * سقف آپلود را از php.ini می‌خواند و به بایت/کیلوبایت/برچسب فارسی تبدیل می‌کند.
 *
 * نکته: مقدار ۰ در php.ini یعنی «نامحدود» و مقدار -۱ در max_input_time یعنی
 * «همان max_execution_time»؛ این کلاس هر دو را درست تفسیر می‌کند.
 */
class UploadLimit
{
    public static function bytes(mixed $iniValue): int
    {
        $value = trim((string) $iniValue);

        if ($value === '' || $value === '0' || $value === '-1') {
            return 0;
        }

        // از float استفاده می‌کنیم تا اگر کسی مثلاً «1.5G» نوشت، درست خوانده شود
        // (PHP خودش فقط عدد صحیح با پسوند را قبول می‌کند، ولی ضرری هم ندارد).
        $number = (float) $value;

        return (int) round(match (strtolower(substr($value, -1))) {
            'g' => $number * 1073741824,
            'm' => $number * 1048576,
            'k' => $number * 1024,
            default => $number,
        });
    }

    /**
     * سقف مؤثر آپلود: کم‌ترین مقدار بین upload_max_filesize و post_max_size.
     * صفر یعنی هیچ سقفی اعلام نشده است.
     */
    public static function maxBytes(): int
    {
        $limits = array_filter([
            static::bytes(ini_get('upload_max_filesize')),
            static::bytes(ini_get('post_max_size')),
        ], fn (int $bytes) => $bytes > 0);

        return $limits === [] ? 0 : min($limits);
    }

    /**
     * سقف برای قانون اعتبارسنجی max: لاراول (بر حسب کیلوبایت).
     * اگر نامحدود باشد null برمی‌گردد تا قانون max اصلاً اضافه نشود.
     */
    public static function maxKb(): ?int
    {
        $bytes = static::maxBytes();

        // یک کیلوبایت حاشیهٔ امن، چون لاراول حجم را کیلوبایتی گرد می‌کند.
        return $bytes === 0 ? null : max(1, (int) floor($bytes / 1024) - 1);
    }

    /**
     * برچسب فارسی خوانا: «۲ گیگابایت»، «۲۶۰ مگابایت»، «نامحدود».
     */
    public static function label(mixed $iniValue): string
    {
        $bytes = static::bytes($iniValue);

        if ($bytes <= 0) {
            return 'نامحدود';
        }

        if ($bytes >= 1073741824) {
            $gigabytes = rtrim(rtrim(number_format($bytes / 1073741824, 1, '.', ''), '0'), '.');

            return Persian::digits($gigabytes).' گیگابایت';
        }

        if ($bytes >= 1048576) {
            return Persian::digits((string) round($bytes / 1048576)).' مگابایت';
        }

        // مقدارهای کوچک باید کیلوبایت نمایش داده شوند تا هرگز «۰ مگابایت» دیده نشود.
        return Persian::digits((string) max(1, (int) round($bytes / 1024))).' کیلوبایت';
    }

    public static function labelOf(string $iniKey): string
    {
        return static::label(ini_get($iniKey));
    }
}