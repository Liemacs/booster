<?php

declare(strict_types=1);

namespace App\Site;

use App\Models\Redirect;
use App\Support\Locales;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Ce primește o adresă a site-ului public care nu există:
 *
 *  - dacă adresa s-a mutat (tabela de redirecționări, completată automat la
 *    schimbarea unui slug sau de mână, din admin) — un 301 către cea nouă;
 *  - dacă a fost scoasă definitiv — 410, cu aceeași pagină utilă;
 *  - altfel pagina 404 a site-ului, în limba din adresă, cu meniu și căutare.
 *
 * Adresele adminului și cererile care așteaptă JSON rămân cu răspunsul obișnuit.
 */
final class NotFound
{
    /** Cererea este pentru site-ul public (nu pentru admin, Livewire sau un client care așteaptă JSON)? */
    public static function isPublic(Request $request): bool
    {
        $admin = trim((string) config('dashboard.path'), '/');

        return ! $request->expectsJson() && ! $request->is($admin, $admin.'/*', 'livewire/*', 'livewire-*');
    }

    public static function response(Request $request): ?Response
    {
        if (! self::isPublic($request)) {
            return null;
        }

        $redirect = $request->isMethodSafe() ? self::moved($request) : null;

        if ($redirect !== null && $redirect->status_code !== 410) {
            return redirect()->to($redirect->to_path, $redirect->status_code === 302 ? 302 : 301);
        }

        return self::page($request, $redirect !== null ? 410 : 404);
    }

    /** Redirecționarea notată pentru adresa cerută; îi numără și vizita. */
    private static function moved(Request $request): ?Redirect
    {
        try {
            $redirect = Redirect::query()->where('from_path', Redirect::normalize($request->getPathInfo()))->first();

            // Numărat direct în bază: fără evenimente de model, deci fără golirea cache-ului de conținut.
            $redirect?->newQuery()->whereKey($redirect->getKey())->toBase()->update([
                'hits' => DB::raw('hits + 1'),
                'last_hit_at' => Carbon::now(),
            ]);

            return $redirect;
        } catch (Throwable $e) {
            // Fără bază de date (o eroare de pornire), rămâne pagina 404.
            report($e);

            return null;
        }
    }

    private static function page(Request $request, int $status): Response
    {
        $locale = Locales::has($request->segment(1)) ? $request->segment(1) : Locales::default();

        app()->setLocale($locale);

        return response()->view('site.errors.404', [
            'section' => null,
            'gone' => $status === 410,
            'meta' => new Meta(
                title: Meta::withBrand(__($status === 410 ? 'front.gone.title' : 'front.not_found.title')),
                robots: 'noindex, follow',
            ),
        ], $status);
    }
}
