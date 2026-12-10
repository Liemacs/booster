<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * Limba site-ului public vine din adresă (/ro/…, /en/…), nu din sesiune:
 * aceeași adresă arată la fel oricui, deci poate fi indexată și păstrată
 * în cache. Rulează după middleware-ul de limbă al adminului și îl înlocuiește.
 */
final class SetSiteLocale
{
    public function handle(Request $request, Closure $next, string $locale): Response
    {
        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
