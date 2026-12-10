<?php

declare(strict_types=1);

namespace App\Site;

use App\Support\Settings;

/**
 * robots.txt, generat din cod: regula generală, roboții numiți (permiși sau
 * opriți, după config/seo.php și alegerile din admin), paginile de căutare
 * ținute în afara indexului și adresa sitemap-ului. Cât site-ul nu este
 * indexabil (orice mediu în afara producției), închide tot.
 */
final class Robots
{
    /**
     * Roboții numiți și dacă sunt permiși: alegerea din admin, altfel cea din oficiu.
     *
     * @return array<string, bool>
     */
    public static function bots(): array
    {
        $bots = [];

        foreach (config('seo.bots') as $name => $allowed) {
            $chosen = Settings::get('seo.bots.'.$name);

            $bots[$name] = $chosen === null ? (bool) $allowed : (bool) $chosen;
        }

        return $bots;
    }

    public static function render(): string
    {
        if (! config('site.indexable')) {
            return "# Acest site nu este încă deschis indexării.\nUser-agent: *\nDisallow: /\n";
        }

        $lines = ['User-agent: *', 'Allow: /'];

        $bots = self::bots();

        foreach ([true, false] as $allowed) {
            $names = array_keys(array_filter($bots, static fn (bool $state): bool => $state === $allowed));

            if ($names === []) {
                continue;
            }

            $lines[] = '';

            foreach ($names as $name) {
                $lines[] = 'User-agent: '.$name;
            }

            $lines[] = $allowed ? 'Allow: /' : 'Disallow: /';
        }

        $lines[] = '';
        $lines[] = 'Sitemap: '.url('/sitemap.xml');

        return implode("\n", $lines)."\n";
    }
}
