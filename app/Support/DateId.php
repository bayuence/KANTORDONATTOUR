<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Format tanggal & waktu Indonesia untuk seluruh tampilan Web Kantor.
 * Tanggal: 28 Desember 2026  |  Waktu: 02:13:45  |  Zona waktu: WIB (Asia/Jakarta)
 */
class DateId
{
    private static function parse(mixed $value): ?Carbon
    {
        if ($value === null || $value === '' || $value === '-') {
            return null;
        }

        try {
            $date = $value instanceof CarbonInterface
                ? Carbon::instance($value)
                : Carbon::parse((string) $value);
        } catch (\Throwable) {
            return null;
        }

        return $date->setTimezone(config('app.timezone', 'Asia/Jakarta'))->locale('id');
    }

    /** 28 Desember 2026 */
    public static function tanggal(mixed $value, string $fallback = '-'): string
    {
        return self::parse($value)?->isoFormat('D MMMM Y') ?? $fallback;
    }

    /** 02:13:45 */
    public static function jam(mixed $value, string $fallback = '-'): string
    {
        return self::parse($value)?->format('H:i:s') ?? $fallback;
    }

    /** 28 Desember 2026, 02:13:45 */
    public static function tanggalJam(mixed $value, string $fallback = '-'): string
    {
        $date = self::parse($value);

        return $date ? $date->isoFormat('D MMMM Y') . ', ' . $date->format('H:i:s') : $fallback;
    }

    /** Desember 2026 (dari "2026-12") */
    public static function bulan(mixed $value, string $fallback = '-'): string
    {
        if (is_string($value) && preg_match('/^\d{4}-\d{2}$/', $value)) {
            $value .= '-01';
        }

        return self::parse($value)?->isoFormat('MMMM Y') ?? $fallback;
    }

    /** 1 Desember 2026 s/d 31 Desember 2026 (dari "2026-12-01 s/d 2026-12-31") */
    public static function rentang(?string $label, string $fallback = '-'): string
    {
        if (!$label) {
            return $fallback;
        }

        if (preg_match_all('/\d{4}-\d{2}-\d{2}/', $label, $m) && count($m[0]) >= 2) {
            return self::tanggal($m[0][0]) . ' s/d ' . self::tanggal($m[0][1]);
        }

        return self::bulan($label, $label);
    }
}
