<?php

namespace App\Dashboard\Http\Middleware;

use App\Dashboard\I18n\Localization;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;
use Symfony\Component\HttpFoundation\Response;

/**
 * Speaks the user's language: the interface, validation messages, dates
 * ("3 minutes ago") and numbers follow the Localization of the request.
 * In the `web` group, so Livewire updates get it too.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $localization = app(Localization::class);

        app()->setLocale($localization->locale);
        Carbon::setLocale($localization->locale);
        Number::useLocale($localization->locale);

        return $next($request);
    }
}
