<?php
/**
 * تبدیل میلادی ↔ شمسی (الگوریتم استاندارد)
 */
final class Jalali
{
    public static function weekdays(): array
    {
        return ['شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه'];
    }

    /** weekday شمسی: 0=شنبه … 6=جمعه از timestamp */
    public static function weekdayFromTs(int $ts): int
    {
        // PHP: 0=یکشنبه … 6=شنبه → تبدیل به 0=شنبه
        $w = (int) date('w', $ts);
        return ($w + 1) % 7;
    }

    public static function toJalali(int $gy, int $gm, int $gd): array
    {
        $g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        $gy2 = $gm > 2 ? $gy + 1 : $gy;
        $days = 355666 + (365 * $gy) + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100)
            + intdiv($gy2 + 399, 400) + $gd + $g_d_m[$gm - 1];
        $jy = -1595 + (33 * intdiv($days, 12053));
        $days %= 12053;
        $jy += 4 * intdiv($days, 1461);
        $days %= 1461;
        if ($days > 365) {
            $jy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }
        if ($days < 186) {
            $jm = 1 + intdiv($days, 31);
            $jd = 1 + ($days % 31);
        } else {
            $jm = 7 + intdiv($days - 186, 30);
            $jd = 1 + (($days - 186) % 30);
        }
        return [$jy, $jm, $jd];
    }

    public static function toGregorian(int $jy, int $jm, int $jd): array
    {
        $jy += 1595;
        $days = -355668 + (365 * $jy) + intdiv($jy, 33) * 8 + intdiv(($jy % 33) + 3, 4)
            + $jd + ($jm < 7 ? ($jm - 1) * 31 : (($jm - 7) * 30 + 186));
        $gy = 400 * intdiv($days, 146097);
        $days %= 146097;
        if ($days > 36524) {
            $gy += 100 * intdiv(--$days, 36524);
            $days %= 36524;
            if ($days >= 365) {
                $days++;
            }
        }
        $gy += 4 * intdiv($days, 1461);
        $days %= 1461;
        if ($days > 365) {
            $gy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }
        $gd = $days + 1;
        $sal_a = [0, 31, (($gy % 4 === 0 && $gy % 100 !== 0) || ($gy % 400 === 0)) ? 29 : 28,
            31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
        for ($gm = 1; $gm <= 12 && $gd > $sal_a[$gm]; $gm++) {
            $gd -= $sal_a[$gm];
        }
        return [$gy, $gm, $gd];
    }

    public static function formatFromGregorianDate(string $ymd, bool $withWeekday = true): string
    {
        [$y, $m, $d] = array_map('intval', explode('-', $ymd));
        [$jy, $jm, $jd] = self::toJalali($y, $m, $d);
        $months = [1 => 'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور',
            'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];
        $text = sprintf('%d %s %d', $jd, $months[$jm], $jy);
        if ($withWeekday) {
            $ts = strtotime($ymd . ' 12:00:00');
            $text = self::weekdays()[self::weekdayFromTs($ts)] . ' ' . $text;
        }
        return $text;
    }

    public static function jalaliYmdToGregorian(string $jy_m_d): string
    {
        [$jy, $jm, $jd] = array_map('intval', explode('-', $jy_m_d));
        [$gy, $gm, $gd] = self::toGregorian($jy, $jm, $jd);
        return sprintf('%04d-%02d-%02d', $gy, $gm, $gd);
    }

    public static function gregorianToJalaliYmd(string $ymd): string
    {
        [$y, $m, $d] = array_map('intval', explode('-', $ymd));
        [$jy, $jm, $jd] = self::toJalali($y, $m, $d);
        return sprintf('%04d-%02d-%02d', $jy, $jm, $jd);
    }

    public static function todayJalaliParts(): array
    {
        $y = (int) date('Y');
        $m = (int) date('n');
        $d = (int) date('j');
        return self::toJalali($y, $m, $d);
    }

    public static function jalaliMonthLength(int $jy, int $jm): int
    {
        if ($jm <= 6) {
            return 31;
        }
        if ($jm <= 11) {
            return 30;
        }
        $breaks = [1, 5, 9, 13, 17, 22, 26, 30];
        return in_array($jy % 33, $breaks, true) ? 30 : 29;
    }

    /** ابتدا و انتهای ماه شمسی داده‌شده به صورت میلادی Y-m-d */
    public static function jalaliMonthGregorianRange(int $jy, int $jm): array
    {
        $from = self::jalaliYmdToGregorian(sprintf('%04d-%02d-01', $jy, $jm));
        $last = self::jalaliMonthLength($jy, $jm);
        $to = self::jalaliYmdToGregorian(sprintf('%04d-%02d-%02d', $jy, $jm, $last));
        return [$from, $to];
    }

    /** ابتدا و انتهای ماه شمسی جاری به صورت میلادی Y-m-d */
    public static function currentJalaliMonthGregorianRange(): array
    {
        [$jy, $jm] = self::todayJalaliParts();
        return self::jalaliMonthGregorianRange($jy, $jm);
    }

    /** ماه شمسی گذشته (کامل) */
    public static function previousJalaliMonthGregorianRange(?string $ymd = null): array
    {
        $ymd = $ymd ?: date('Y-m-d');
        [$y, $m, $d] = array_map('intval', explode('-', $ymd));
        [$jy, $jm] = self::toJalali($y, $m, $d);
        $jm--;
        if ($jm < 1) {
            $jm = 12;
            $jy--;
        }
        return self::jalaliMonthGregorianRange($jy, $jm);
    }

    /** هفته شمسی: شنبه تا جمعه برای تاریخ داده‌شده */
    public static function jalaliWeekGregorianRange(?string $ymd = null): array
    {
        $ymd = $ymd ?: date('Y-m-d');
        $ts = strtotime($ymd . ' 12:00:00') ?: time();
        $wd = self::weekdayFromTs($ts); // 0=شنبه … 6=جمعه
        $fromTs = strtotime('-' . $wd . ' days', $ts) ?: $ts;
        $toTs = strtotime('+' . (6 - $wd) . ' days', $ts) ?: $ts;
        return [date('Y-m-d', $fromTs), date('Y-m-d', $toTs)];
    }

    /** هفته شمسی جاری: شنبه تا جمعه */
    public static function currentJalaliWeekGregorianRange(?string $ymd = null): array
    {
        return self::jalaliWeekGregorianRange($ymd);
    }

    /** هفته شمسی گذشته (شنبه تا جمعه قبل) */
    public static function previousJalaliWeekGregorianRange(?string $ymd = null): array
    {
        $ymd = $ymd ?: date('Y-m-d');
        [$from] = self::jalaliWeekGregorianRange($ymd);
        $prevAnchor = date('Y-m-d', strtotime($from . ' -1 day') ?: time());
        return self::jalaliWeekGregorianRange($prevAnchor);
    }
}
