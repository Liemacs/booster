<?php

declare(strict_types=1);

namespace App\Dashboard\Support;

use Illuminate\Http\Request;

/**
 * Unde stă panoul de administrare: sub un prefix pe domeniul site-ului (ADMIN_PATH, „admin” →
 * /admin/login) sau pe un subdomeniu al lui (ADMIN_DOMAIN, „admin.booster.md” → admin.booster.md/login).
 * Rutele, antetele de securitate și pagina 404 întreabă de aici, ca să nu presupună un prefix.
 */
final class AdminArea
{
    /** Subdomeniul panoului, dacă are unul. */
    public static function domain(): ?string
    {
        $domain = config('dashboard.domain');

        return filled($domain) ? (string) $domain : null;
    }

    /** Adresa relativă a unei pagini din panou: „dashboard” → /admin/dashboard, pe subdomeniu /dashboard. */
    public static function path(string $path = ''): string
    {
        return '/'.trim(trim((string) config('dashboard.path'), '/').'/'.ltrim($path, '/'), '/');
    }

    /** Cererea este pentru panou (sau pentru Livewire, care îl deservește)? */
    public static function owns(Request $request): bool
    {
        if ($request->is('livewire/*', 'livewire-*')) {
            return true;
        }

        if (($domain = self::domain()) !== null) {
            return $request->getHost() === $domain;
        }

        $prefix = trim((string) config('dashboard.path'), '/');

        return $request->is($prefix, $prefix.'/*');
    }
}
