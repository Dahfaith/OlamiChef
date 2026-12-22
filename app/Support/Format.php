<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * South African display formats: rand, day/month/year, Johannesburg time.
 *
 * Timestamps are converted to Africa/Johannesburg for display only, so stored
 * values keep their meaning whatever the app's storage timezone is.
 */
class Format
{
    public const TIMEZONE = 'Africa/Johannesburg';

    /** R12 500, or R12 500,50 when cents are given. */
    public static function rand(int|float|null $amount, bool $cents = false): string
    {
        if ($amount === null) {
            return '';
        }

        // U+00A0 (no-break space) groups thousands so "R12 500" never wraps.
        return 'R' . number_format($amount, $cents ? 2 : 0, ',', "\u{00A0}");
    }

    /** 23/12/2026 */
    public static function date(CarbonInterface|string|null $value): string
    {
        return $value ? self::local($value)->format('d/m/Y') : '';
    }

    /** Tue 23 Dec 2026, for headings and confirmations. */
    public static function longDate(CarbonInterface|string|null $value): string
    {
        return $value ? self::local($value)->format('D j M Y') : '';
    }

    /** 23/12/2026 18:30 in Johannesburg time. */
    public static function dateTime(CarbonInterface|string|null $value): string
    {
        return $value ? self::local($value)->format('d/m/Y H:i') : '';
    }

    private static function local(CarbonInterface|string $value): CarbonInterface
    {
        $date = $value instanceof CarbonInterface ? $value->copy() : Carbon::parse($value);

        return $date->setTimezone(self::TIMEZONE);
    }
}
