<?php

declare(strict_types=1);

namespace App\Site;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Cloudflare Turnstile: confirmă pe serverul Cloudflare că răspunsul primit
 * odată cu formularul vine de la un om. Fără chei în .env verificarea este
 * oprită (dezvoltare).
 */
final class Turnstile
{
    public function enabled(): bool
    {
        return filled(config('services.turnstile.site_key')) && filled(config('services.turnstile.secret_key'));
    }

    public function siteKey(): ?string
    {
        return $this->enabled() ? (string) config('services.turnstile.site_key') : null;
    }

    /** Răspunsul widgetului este valid? Un răspuns lipsă sau o eroare de rețea înseamnă „nu”. */
    public function passes(?string $token, ?string $ip): bool
    {
        if (! $this->enabled()) {
            return true;
        }

        if (blank($token) || strlen($token) > 2048) {
            return false;
        }

        try {
            // Apel extern: timp limitat și cel mult două încercări, ca formularul să nu rămână agățat.
            $response = Http::asForm()
                ->timeout(5)
                ->connectTimeout(3)
                ->retry(2, 250, throw: false)
                ->post((string) config('services.turnstile.verify_url'), array_filter([
                    'secret' => config('services.turnstile.secret_key'),
                    'response' => $token,
                    'remoteip' => $ip,
                ]));
        } catch (ConnectionException $e) {
            Log::warning('Turnstile nu a putut fi verificat.', ['error' => $e->getMessage()]);

            return false;
        }

        return $response->successful() && $response->json('success') === true;
    }
}
