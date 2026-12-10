<?php

declare(strict_types=1);

namespace App\Support;

/** Limbile site-ului public (config/site.php), într-un singur loc. */
final class Locales
{
    /** @return list<string> */
    public static function all(): array
    {
        return array_keys(config('site.locales'));
    }

    public static function default(): string
    {
        return config('site.default_locale');
    }

    /** @return list<string> limbile în afară de cea implicită */
    public static function secondary(): array
    {
        return array_values(array_diff(self::all(), [self::default()]));
    }

    public static function has(?string $locale): bool
    {
        return $locale !== null && in_array($locale, self::all(), true);
    }

    public static function name(string $locale): string
    {
        return config("site.locales.$locale.name", strtoupper($locale));
    }

    /** @return array<string, string> cod → nume, pentru selecturi */
    public static function options(): array
    {
        return array_map(static fn (array $locale): string => $locale['name'], config('site.locales'));
    }
}
