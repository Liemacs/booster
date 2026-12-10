<?php

namespace App\Dashboard\Support;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route middleware for pages with hundreds of icons (the component showcase):
 * every <x-ui.icon> of the response is drawn from the cached sprite
 * (config dashboard.icon_sprite) instead of repeating its SVG. Livewire
 * re-applies it on component updates of that page.
 */
final class UseIconSprite
{
    public function handle(Request $request, Closure $next): Response
    {
        config(['dashboard.icon_sprite' => true]);

        return $next($request);
    }
}
