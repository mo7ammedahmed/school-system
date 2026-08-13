<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Umm al-Qura (Saudi official) Hijri dates alongside Gregorian ones.
 *
 * Uses PHP's intl extension with the islamic-umalqura calendar. Falls back
 * to the tabular islamic calendar when a build lacks Umm al-Qura data, and
 * returns null when intl is unavailable — callers just hide the label.
 *
 * Results are cached per request: the same date is converted dozens of
 * times across a page (invoice rows, attendance registers) and each
 * conversion builds an IntlCalendar.
 */
class Hijri
{
    /**
     * @var array<string, string|null>
     */
    private static array $cache = [];

    /**
     * English rendering, e.g. "29 Safar 1448 AH".
     */
    public static function format(CarbonInterface|string $date): ?string
    {
        return self::convert($date, 'en');
    }

    /**
     * Arabic rendering, e.g. "٢٩ صفر ١٤٤٨ هـ".
     */
    public static function formatArabic(CarbonInterface|string $date): ?string
    {
        return self::convert($date, 'ar');
    }

    private static function convert(CarbonInterface|string $date, string $language): ?string
    {
        $date = Carbon::parse($date);
        $key = $date->toDateString().'|'.$language;

        if (array_key_exists($key, self::$cache)) {
            return self::$cache[$key];
        }

        if (! class_exists(\IntlCalendar::class)) {
            return self::$cache[$key] = null;
        }

        foreach (['islamic-umalqura', 'islamic'] as $calendar) {
            $formatted = self::tryCalendar($date, $language, $calendar);

            if ($formatted !== null) {
                return self::$cache[$key] = $formatted;
            }
        }

        return self::$cache[$key] = null;
    }

    private static function tryCalendar(CarbonInterface $date, string $language, string $calendar): ?string
    {
        try {
            $locale = ($language === 'ar' ? 'ar_SA' : 'en').'@calendar='.$calendar;
            $intlCalendar = \IntlCalendar::fromDateTime($date->copy()->utc()->toDateTime(), $locale);

            if (! $intlCalendar) {
                return null;
            }

            // Sanity guard: a Hijri year for a modern date is ~1448, never a
            // Gregorian 4-digit year. If the ICU build ignored the calendar
            // keyword, fall through to the next calendar attempt.
            $year = $intlCalendar->get(\IntlCalendar::FIELD_YEAR);

            if ($year > 1970) {
                return null;
            }

            $formatted = \IntlDateFormatter::formatObject($intlCalendar, 'd MMMM y GGG', $locale);

            return is_string($formatted) && $formatted !== '' ? $formatted : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
