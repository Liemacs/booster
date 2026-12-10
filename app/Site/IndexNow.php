<?php

declare(strict_types=1);

namespace App\Site;

use App\Jobs\SubmitToIndexNow;
use App\Support\Settings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * IndexNow: la publicarea sau modificarea unei pagini, adresa ei se trimite
 * motoarelor care susțin protocolul (Bing, Yandex, Seznam…), prin coadă.
 * Fără cheie sau cât site-ul nu este indexabil nu se trimite nimic.
 */
final class IndexNow
{
    /** Cheia din admin (SEO) sau din INDEXNOW_KEY. */
    public function key(): ?string
    {
        $key = Settings::get('seo.indexnow_key') ?: config('seo.indexnow.key');

        return is_string($key) && preg_match('/^[A-Za-z0-9-]{8,128}$/', $key) === 1 ? $key : null;
    }

    public function enabled(): bool
    {
        return config('site.indexable') && $this->key() !== null;
    }

    /** Pune în coadă anunțarea adreselor unui model publicat (toate limbile lui). */
    public function announce(Model $model): void
    {
        if (! $this->enabled()) {
            return;
        }

        $urls = array_values(Meta::alternatesOf($model));

        if ($urls !== []) {
            SubmitToIndexNow::dispatch($urls)->afterCommit();
        }
    }

    /**
     * Trimite adresele. Întoarce true dacă serviciul le-a primit.
     *
     * @param  list<string>  $urls
     */
    public function submit(array $urls): bool
    {
        $key = $this->key();

        if ($key === null || $urls === []) {
            return false;
        }

        $host = (string) parse_url(url('/'), PHP_URL_HOST);

        try {
            // Apel extern: timp limitat și cel mult două încercări.
            $response = Http::timeout(8)->connectTimeout(4)->retry(2, 500, throw: false)->post((string) config('seo.indexnow.endpoint'), [
                'host' => $host,
                'key' => $key,
                'keyLocation' => url('/'.$key.'.txt'),
                'urlList' => array_values(array_unique($urls)),
            ]);
        } catch (ConnectionException $e) {
            Log::warning('IndexNow nu a putut fi contactat.', ['error' => $e->getMessage()]);

            return false;
        }

        if (! $response->successful()) {
            Log::warning('IndexNow a refuzat adresele.', ['status' => $response->status(), 'urls' => $urls]);
        }

        return $response->successful();
    }
}
