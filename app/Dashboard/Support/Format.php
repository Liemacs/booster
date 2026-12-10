<?php

namespace App\Dashboard\Support;

use App\Dashboard\I18n\Localization;
use DateTimeInterface;
use Illuminate\Support\Carbon;

/**
 * Dates and numbers as the user reads them: in their language and, for
 * times, in their time zone (App\Dashboard\I18n\Localization). Stored
 * dates keep the app's time zone; only what is shown moves.
 *
 *   Format::date($user->created_at)           26 sept. 2026 / 26 Sep 2026 / 26 сент. 2026 г. — or the
 *                                             format chosen in the settings (short 26.09.2026, iso 2026-09-26)
 *   Format::date($d, 'long')                  26 septembrie 2026
 *   Format::time($savedAt)                    14:32 · 2:32 PM
 *   Format::dateTime($notification->at)       26 Sep 2026, 14:32
 *   Format::relative($lastSeen)               5 minutes ago · acum 5 minute · 5 минут назад
 *   Format::number(1284.5) · Format::currency(49, 'EUR') · Format::percent(2.14)
 *
 * Numbers use the same rules as NumberFormat (the browser rolls to them).
 */
final class Format
{
    private const DATE_FORMATS = ['short' => 'L', 'medium' => 'll', 'iso' => 'YYYY-MM-DD', 'long' => 'LL', 'full' => 'dddd, LL'];

    /** Date and time, for each format one can choose. */
    private const DATE_TIME_FORMATS = ['short' => 'L LT', 'medium' => 'lll', 'iso' => 'YYYY-MM-DD HH:mm'];

    /** A Carbon in the user's time zone and language, or null for nothing / nonsense. */
    public static function carbon(mixed $value): ?Carbon
    {
        $date = match (true) {
            $value instanceof DateTimeInterface => Carbon::instance($value),
            is_int($value) => Carbon::createFromTimestamp($value),
            is_string($value) && trim($value) !== '' => rescue(fn () => Carbon::parse($value), null, false),
            default => null,
        };

        return $date?->copy()->setTimezone(app(Localization::class)->timezone)->locale(app()->getLocale());
    }

    /** $style: short · medium · iso · long · full · an isoFormat pattern; null: the one chosen in the settings. */
    public static function date(mixed $value, ?string $style = null): string
    {
        $style ??= app(Localization::class)->dateFormat;

        return self::carbon($value)?->isoFormat(self::DATE_FORMATS[$style] ?? $style) ?? '';
    }

    public static function time(mixed $value): string
    {
        return self::carbon($value)?->isoFormat('LT') ?? '';
    }

    public static function dateTime(mixed $value): string
    {
        return self::carbon($value)?->isoFormat(self::DATE_TIME_FORMATS[app(Localization::class)->dateFormat] ?? 'lll') ?? '';
    }

    /** "5 minutes ago", "in 2 days" — and "just now" rather than "0 seconds ago". */
    public static function relative(mixed $value): string
    {
        return self::carbon($value)?->diffForHumans(['options' => Carbon::JUST_NOW]) ?? '';
    }

    public static function number(int|float $value, ?int $decimals = null): string
    {
        return NumberFormat::for($value, decimals: $decimals)[0];
    }

    public static function currency(int|float $value, string $currency = 'EUR', ?int $decimals = null): string
    {
        return NumberFormat::for($value, 'currency', $currency, $decimals)[0];
    }

    public static function percent(int|float $value, ?int $decimals = null): string
    {
        return NumberFormat::for($value, 'percent', decimals: $decimals)[0];
    }
}
