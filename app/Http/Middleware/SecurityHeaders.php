<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Dashboard\Support\AdminArea;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Antetele de securitate pe orice răspuns: Content-Security-Policy cu nonce
 * (scripturile Vite, Livewire și cel mic din <head> primesc nonce-ul cererii;
 * nimic inline fără el), HSTS în producție, nosniff, Referrer-Policy,
 * Permissions-Policy, interzicerea încadrării în alte site-uri.
 *
 * Site-ul public are politica strictă. Adminul mai cere `unsafe-eval`:
 * Alpine (din templatul de admin, prin Livewire) își evaluează expresiile
 * din atribute (x-data, @click) cu `new Function`; varianta „CSP safe” a
 * Alpine nu acceptă expresiile scrise inline în componentele templatului.
 */
final class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // Înainte de redarea paginii: @vite, Livewire și layouturile citesc nonce-ul de aici.
        Vite::useCspNonce();

        $response = $next($request);

        $headers = $response->headers;
        $headers->set('Content-Security-Policy', $this->policy($request), false);
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $headers->set('Permissions-Policy', 'accelerometer=(), camera=(), geolocation=(), gyroscope=(), magnetometer=(), microphone=(), payment=(), usb=()');

        if ($request->isSecure() && app()->isProduction()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    private function policy(Request $request): string
    {
        $nonce = "'nonce-".Vite::cspNonce()."'";
        $admin = $this->isAdmin($request);

        // Serverul Vite de dezvoltare (npm run dev), doar local.
        $hot = Vite::isRunningHot() ? rtrim((string) file_get_contents(public_path('hot'))) : null;
        $hotWs = $hot ? preg_replace('#^http#', 'ws', $hot) : null;

        // Fișierele publice (imaginile din biblioteca media) au adresa din APP_URL;
        // CSS-ul, JS-ul, fonturile și imaginile din build vin de pe CDN, dacă există (ASSET_URL).
        $app = self::origin(config('app.url'));
        $cdn = self::origin(config('app.asset_url'));

        // 'strict-dynamic': scripturile încărcate de cele cu nonce (Turnstile, analiza) sunt permise;
        // 'self' și https: rămân doar pentru browserele care nu îl cunosc.
        $script = ["'self'", $nonce, "'strict-dynamic'", 'https:', $cdn, $hot];

        if ($admin) {
            $script[] = "'unsafe-eval'";
        }

        $directives = [
            'default-src' => ["'self'"],
            'script-src' => $script,
            'style-src' => ["'self'", "'unsafe-inline'", $cdn, $hot],
            // Google Analytics și Tag Manager (doar după acordul pentru cookie-uri, resources/js/site/analytics.js).
            'img-src' => ["'self'", $app, $cdn, 'data:', 'blob:', 'https://www.google-analytics.com', 'https://*.google-analytics.com', 'https://*.googletagmanager.com', 'https://*.google.com', 'https://*.doubleclick.net'],
            'font-src' => ["'self'", 'data:', $cdn, $hot],
            'media-src' => ["'self'", $app],
            'connect-src' => ["'self'", $cdn, 'https://challenges.cloudflare.com', 'https://*.google-analytics.com', 'https://*.analytics.google.com', 'https://*.googletagmanager.com', 'https://*.google.com', 'https://*.doubleclick.net', $hot, $hotWs],
            // Turnstile; Tag Manager pentru modul de previzualizare (Tag Assistant).
            'frame-src' => ['https://challenges.cloudflare.com', 'https://*.googletagmanager.com', 'https://tagassistant.google.com'],
            'worker-src' => ["'self'", 'blob:'],
            'manifest-src' => ["'self'"],
            'object-src' => ["'none'"],
            'base-uri' => ["'self'"],
            // Formularul trimis fără JavaScript continuă în WhatsApp.
            'form-action' => ["'self'", 'https://wa.me', 'https://api.whatsapp.com'],
            'frame-ancestors' => ["'none'"],
        ];

        $policy = [];

        foreach ($directives as $name => $sources) {
            $policy[] = $name.' '.implode(' ', array_filter($sources));
        }

        if (app()->isProduction()) {
            $policy[] = 'upgrade-insecure-requests';
        }

        return implode('; ', $policy);
    }

    /** Doar schema și domeniul unei adrese („https://cdn.booster.md”); null dacă adresa lipsește. */
    private static function origin(mixed $url): ?string
    {
        return filled($url) ? preg_replace('#^(https?://[^/]+).*$#', '$1', (string) $url) : null;
    }

    private function isAdmin(Request $request): bool
    {
        return AdminArea::owns($request);
    }
}
