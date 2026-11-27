<?php

namespace Tests\Unit;

use App\Support\UploadLimit;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class UploadLimitTest extends TestCase
{
    #[DataProvider('byteValues')]
    public function test_ini_values_are_read_as_bytes(mixed $ini, int $expected): void
    {
        $this->assertSame($expected, UploadLimit::bytes($ini));
    }

    public static function byteValues(): array
    {
        return [
            'plain number' => [1024, 1024],
            'kilobytes' => ['512K', 524288],
            'megabytes lowercase' => ['260m', 272629760],
            'gigabytes' => ['2G', 2147483648],
            'fractional gigabytes' => ['1.5G', 1610612736],
            'zero means unlimited' => ['0', 0],
            'minus one means default' => ['-1', 0],
            'empty string' => ['', 0],
            'whitespace trimmed' => [' 2G ', 2147483648],
        ];
    }

    #[DataProvider('labels')]
    public function test_labels_are_human_readable(mixed $ini, string $expected): void
    {
        $this->assertSame($expected, UploadLimit::label($ini));
    }

    public static function labels(): array
    {
        return [
            'two gigabytes' => ['2G', '۲ گیگابایت'],
            'one and a half gigabytes' => ['1.5G', '۱.۵ گیگابایت'],
            'two hundred sixty megabytes' => ['260M', '۲۶۰ مگابایت'],
            'unlimited when zero' => ['0', 'نامحدود'],
            'unlimited when minus one' => ['-1', 'نامحدود'],
            'unlimited when empty' => ['', 'نامحدود'],
            'small values fall back to kilobytes' => [1024, '۱ کیلوبایت'],
            'exactly one megabyte' => ['1M', '۱ مگابایت'],
        ];
    }

    public function test_zero_is_never_shown_as_zero_megabytes(): void
    {
        foreach (['0', '-1', '', 1024, '512K'] as $value) {
            $this->assertNotSame('۰ مگابایت', UploadLimit::label($value));
        }
    }

    public function test_max_kb_is_null_when_unlimited(): void
    {
        // سقف فقط وقتی null است که هر دو مقدار php.ini نامحدود باشند.
        if (UploadLimit::maxBytes() === 0) {
            $this->assertNull(UploadLimit::maxKb());
        } else {
            $this->assertGreaterThan(0, UploadLimit::maxKb());
        }
    }

    public function test_current_php_limits_are_reported(): void
    {
        $this->assertSame(UploadLimit::label(ini_get('upload_max_filesize')), UploadLimit::labelOf('upload_max_filesize'));
        $this->assertNotSame('', UploadLimit::labelOf('post_max_size'));
    }
}