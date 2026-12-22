<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * South African display formats: rand, day/month/year, Johannesburg time.
 *
 * System timestamps (created_at, updated_at) are converted to Africa/Johannesburg
 * for display only; storage is unchanged. Guest-entered event dates and times
 * use eventDate()/eventTime(), which never convert.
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

    /**
     * The event date a guest typed in (booking preferred_date), as 23/12/2026.
     * Never converted between timezones: the guest chose a calendar day in
     * South Africa, and shifting it could move the booking to another day.
     */
    public static function eventDate(CarbonInterface|string|null $value, bool $long = false): string
    {
        if (! $value) {
            return '';
        }
        $day = $value instanceof CarbonInterface ? $value->format('Y-m-d') : substr(trim($value), 0, 10);
        try {
            $date = Carbon::createFromFormat('!Y-m-d', $day, self::TIMEZONE);
        } catch (\Throwable) {
            return (string) $value;
        }

        return $date->format($long ? 'D j M Y' : 'd/m/Y');
    }

    /**
     * The event time a guest typed in (booking preferred_time), shown as typed.
     * Existing bookings hold free text such as "18:30" or "Evening"; a plain
     * 24-hour time is tidied to HH:MM, anything else is shown unchanged.
     * Never converted between timezones.
     */
    public static function eventTime(?string $value): string
    {
        $value = trim((string) $value);
        if (preg_match('/^([01]?\d|2[0-3])[:h.]([0-5]\d)(?::[0-5]\d)?$/', $value, $m)) {
            return sprintf('%02d:%s', $m[1], $m[2]);
        }

        return $value;
    }

    private static function local(CarbonInterface|string $value): CarbonInterface
    {
        $date = $value instanceof CarbonInterface ? $value->copy() : Carbon::parse($value);

        return $date->setTimezone(self::TIMEZONE);
    }
}
