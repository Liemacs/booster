<?php

declare(strict_types=1);

namespace App\Site;

use App\Support\Settings;

/**
 * Cookie-urile și datele pe care site-ul le ține în browser, pentru Politica
 * de cookie-uri. Lista vine din ce face codul, ca textul și site-ul să nu se
 * despartă.
 */
final class CookieList
{
    /** @return list<array{name: string, type: string, purpose: string, duration: string}> */
    public static function rows(): array
    {
        $session = self::lifetime((int) config('session.lifetime'));

        $rows = [
            ['name' => (string) config('session.cookie'), 'type' => 'cookie_necessary', 'purpose' => 'session', 'duration' => $session],
            ['name' => 'XSRF-TOKEN', 'type' => 'cookie_necessary', 'purpose' => 'xsrf', 'duration' => $session],
            ['name' => 'booster-cookie-consent', 'type' => 'storage_necessary', 'purpose' => 'consent', 'duration' => trans_choice('front.cookies.days', (int) config('site.consent_days'))],
        ];

        // Măsurarea vizitelor există doar dacă în admin e trecut un ID Google Analytics.
        if (Settings::get('seo.analytics_id')) {
            $rows[] = ['name' => '_ga, _ga_*', 'type' => 'cookie_analytics', 'purpose' => 'analytics', 'duration' => __('front.cookies.durations.analytics')];
        }

        // Google Tag Manager: cookie-urile vin de la etichetele din container, după acord.
        if (Settings::get('seo.gtm_id')) {
            $rows[] = ['name' => '_ga, _ga_*, _gcl_*', 'type' => 'cookie_analytics', 'purpose' => 'tag_manager', 'duration' => __('front.cookies.durations.analytics')];
        }

        return array_map(static fn (array $row): array => [
            'name' => $row['name'],
            'type' => __('front.cookies.types.'.$row['type']),
            'purpose' => __('front.cookies.purposes.'.$row['purpose']),
            'duration' => $row['duration'],
        ], $rows);
    }

    /** Durata sesiunii: în ore, dacă se împarte exact, altfel în minute. */
    private static function lifetime(int $minutes): string
    {
        return $minutes % 60 === 0
            ? trans_choice('front.cookies.hours', intdiv($minutes, 60))
            : trans_choice('front.cookies.minutes', $minutes);
    }
}
