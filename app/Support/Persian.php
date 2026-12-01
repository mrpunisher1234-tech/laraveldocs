<?php

namespace App\Support;

class Persian
{
    /**
     * کلید مقایسهٔ متن جستجو با متن صفحه
     *
     * شکل ارقام و «ی/ك» عربی یکسان میشود تا عبارتی که کاربر تایپ کرده با متنی که
     * روی صفحه دیده میشود (ارقامش فارسی شده) قابل مقایسه باشد. تبدیلها یکبهیک
     * هستند و طول متن را تغییر نمیدهند، پس جایگاه نتیجه هم معتبر میماند.
     */
    public static function searchKey(string $value): string
    {
        return strtr($value, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            'ي' => 'ی',
            'ك' => 'ک',
        ]);
    }

    public static function digits(int|float|string|null $value): string
    {
        return strtr((string) $value, [
            '0' => '۰',
            '1' => '۱',
            '2' => '۲',
            '3' => '۳',
            '4' => '۴',
            '5' => '۵',
            '6' => '۶',
            '7' => '۷',
            '8' => '۸',
            '9' => '۹',
        ]);
    }

    /**
     * تبدیل تاریخ میلادی به شمسی
     *
     * بدون وابستگی بیرونی: شمار روز ژولیَن (JDN) محاسبه می‌شود و سپس با قاعدهٔ
     * نوروز و چرخهٔ کبیسهٔ ۳۳ ساله به تاریخ شمسی تبدیل می‌گردد.
     *
     * @return array{year: int, month: int, day: int}
     */
    public static function toJalali(int $gy, int $gm, int $gd): array
    {
        $jdn = self::gregorianToJdn($gy, $gm, $gd);

        // نوروز پایه: ۱ فروردین ۱۴۰۳ برابر با ۲۰ مارس ۲۰۲۴ میلادی
        $jy = 1403;

        while ($jdn < self::nowruzJdn($jy)) {
            $jy--;
        }

        while ($jdn >= self::nowruzJdn($jy + 1)) {
            $jy++;
        }

        $dayOfYear = $jdn - self::nowruzJdn($jy) + 1;

        $monthLengths = [31, 31, 31, 31, 31, 31, 30, 30, 30, 30, 30, self::isJalaliLeap($jy) ? 30 : 29];
        $month = 1;

        foreach ($monthLengths as $index => $length) {
            if ($dayOfYear <= $length) {
                $month = $index + 1;
                break;
            }

            $dayOfYear -= $length;
        }

        return [
            'year' => $jy,
            'month' => $month,
            'day' => $dayOfYear,
        ];
    }

    /**
     * شمار روز ژولیَن یک تاریخ میلادی
     */
    private static function gregorianToJdn(int $gy, int $gm, int $gd): int
    {
        $a = (int) floor((14 - $gm) / 12);
        $y = $gy + 4800 - $a;
        $m = $gm + 12 * $a - 3;

        return $gd
            + (int) floor((153 * $m + 2) / 5)
            + 365 * $y
            + (int) floor($y / 4)
            - (int) floor($y / 100)
            + (int) floor($y / 400)
            - 32045;
    }

    /**
     * شمار روز ژولیَن نوروز یک سال شمسی
     */
    private static function nowruzJdn(int $jy): int
    {
        // JDN نوروز ۱۴۰۳ (۲۰ مارس ۲۰۲۴)
        $jdn = 2460390;

        if ($jy > 1403) {
            for ($year = 1403; $year < $jy; $year++) {
                $jdn += self::isJalaliLeap($year) ? 366 : 365;
            }
        } elseif ($jy < 1403) {
            for ($year = 1403; $year > $jy; $year--) {
                $jdn -= self::isJalaliLeap($year - 1) ? 366 : 365;
            }
        }

        return $jdn;
    }

    /**
     * کبیسه بودن سال شمسی بر پایهٔ چرخهٔ ۳۳ ساله
     */
    private static function isJalaliLeap(int $jy): bool
    {
        return in_array($jy % 33, [1, 5, 9, 13, 17, 22, 26, 30], true);
    }

    /**
     * تاریخ شمسی خوانا، مثل «۱۱ آذر ۱۴۰۵»
     */
    public static function date(mixed $date): string
    {
        if ($date === null || $date === '') {
            return '';
        }

        $carbon = $date instanceof \DateTimeInterface
            ? \Illuminate\Support\Carbon::instance($date)
            : \Illuminate\Support\Carbon::parse($date);

        $jalali = self::toJalali((int) $carbon->format('Y'), (int) $carbon->format('n'), (int) $carbon->format('j'));

        $months = [
            1 => 'فروردین', 2 => 'اردیبهشت', 3 => 'خرداد', 4 => 'تیر',
            5 => 'مرداد', 6 => 'شهریور', 7 => 'مهر', 8 => 'آبان',
            9 => 'آذر', 10 => 'دی', 11 => 'بهمن', 12 => 'اسفند',
        ];

        return self::digits($jalali['day']).' '.$months[$jalali['month']].' '.self::digits($jalali['year']);
    }
}
