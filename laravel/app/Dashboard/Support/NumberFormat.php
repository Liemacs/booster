<?php

namespace App\Dashboard\Support;

use Illuminate\Support\Number;

/**
 * A number shown in the page's language — once by the server (PHP intl)
 * and again by the browser while it rolls to a new value (Intl in
 * resources/js/data/count-up.js). Both sides get matching settings, so
 * the text does not jump when the animation takes over.
 *
 *   [$text, $raw, $intl] = NumberFormat::for(48210.5, 'currency', 'EUR');
 *   // "€48,210.50", 48210.5, ['style' => 'currency', 'currency' => 'EUR', …]
 *
 * Formats: number (default) · currency · percent (2.1 means 2.1%) · compact (48K).
 */
final class NumberFormat
{
    /** @return array{0: string, 1: int|float, 2: array<string, mixed>} */
    public static function for(int|float $value, string $format = 'number', ?string $currency = null, ?int $decimals = null): array
    {
        $locale = app()->getLocale();

        return match ($format) {
            'currency' => [
                Number::currency($value, $currency ?? 'EUR', $locale, $decimals),
                $value,
                ['style' => 'currency', 'currency' => $currency ?? 'EUR', ...self::digits($decimals)],
            ],
            'percent' => [
                Number::percentage($value, $decimals ?? 1, locale: $locale),
                $value / 100,
                ['style' => 'percent', 'minimumFractionDigits' => $decimals ?? 1, 'maximumFractionDigits' => $decimals ?? 1],
            ],
            'compact' => [
                Number::abbreviate($value, maxPrecision: $decimals ?? 1),
                $value,
                ['notation' => 'compact', 'maximumFractionDigits' => $decimals ?? 1],
            ],
            default => [
                Number::format($value, maxPrecision: $decimals ?? 2, locale: $locale),
                $value,
                ['maximumFractionDigits' => $decimals ?? 2],
            ],
        };
    }

    private static function digits(?int $decimals): array
    {
        return $decimals === null ? [] : ['minimumFractionDigits' => $decimals, 'maximumFractionDigits' => $decimals];
    }
}
