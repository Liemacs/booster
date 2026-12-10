<?php

namespace App\Dashboard\I18n;

use DateTimeZone;
use Illuminate\Http\Request;

/**
 * The language and time zone of this request, as the interface shows it.
 *
 * Language: the `dashboard_locale` cookie (the language switcher), then the
 * signed-in user's `locale`, then config('app.locale') — always one of
 * config('dashboard.locales'). Time zone: the one chosen in the settings
 * (`dashboard_timezone`), then the browser's own (`dashboard_tz`, written
 * by resources/js/core/i18n.js), then config('dashboard.display_timezone'),
 * then config('app.timezone'). Date format: medium (26 Sep 2026), short
 * (26.09.2026, as the language writes it) or iso (2026-09-26), chosen in
 * the settings (`dashboard_date_format`).
 * Dates stay stored in the app's time zone; they are shown in this one
 * (App\Dashboard\Support\Format).
 */
final class Localization
{
    public const LOCALE_COOKIE = 'dashboard_locale';

    public const TIMEZONE_COOKIE = 'dashboard_tz';

    /** A time zone chosen in the settings: it wins over the browser's. */
    public const CHOSEN_TIMEZONE_COOKIE = 'dashboard_timezone';

    public const DATE_FORMAT_COOKIE = 'dashboard_date_format';

    public const DATE_FORMATS = ['medium', 'short', 'iso'];

    public function __construct(
        public readonly string $locale,
        public readonly string $timezone,
        public readonly string $dateFormat = 'medium',
        public readonly ?string $chosenTimezone = null,
    ) {}

    /** @return array<string, string> code → name in its own language */
    public static function available(): array
    {
        return config('dashboard.locales', ['en' => 'English']);
    }

    /** @return array<string, array{label: string, lang: string}> the languages as options, each name marked with its language (read in its own voice) */
    public static function options(): array
    {
        return collect(self::available())->map(fn (string $name, string $code) => ['label' => $name, 'lang' => $code])->all();
    }

    public static function fromRequest(Request $request): self
    {
        $available = array_keys(self::available());
        $candidates = [
            $request->cookie(self::LOCALE_COOKIE),
            $request->user()?->locale ?? null,
            config('app.locale'),
        ];
        $locale = collect($candidates)->first(fn ($code) => is_string($code) && in_array($code, $available, true)) ?? $available[0];

        $chosen = $request->cookie(self::CHOSEN_TIMEZONE_COOKIE);
        $chosen = is_string($chosen) && self::validTimezone($chosen) ? $chosen : null;
        $zones = [$chosen, $request->cookie(self::TIMEZONE_COOKIE), config('dashboard.display_timezone'), config('app.timezone')];
        $timezone = collect($zones)->first(fn ($zone) => is_string($zone) && self::validTimezone($zone)) ?? 'UTC';

        $format = $request->cookie(self::DATE_FORMAT_COOKIE);
        $format = in_array($format, self::DATE_FORMATS, true) ? $format : self::DATE_FORMATS[0];

        return new self($locale, $timezone, $format, $chosen);
    }

    public static function validTimezone(string $zone): bool
    {
        return in_array($zone, DateTimeZone::listIdentifiers(), true) || $zone === 'UTC';
    }
}
