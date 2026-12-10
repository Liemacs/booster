<?php

namespace App\Dashboard\Support;

use Illuminate\View\ComponentAttributeBag;

/**
 * In-app navigation without full reloads (Livewire wire:navigate), on while
 * config('dashboard.features.spa_navigation') is: links inside the app get
 * `wire:navigate.hover` — the page is fetched when the pointer rests on the
 * link, swapped in on click, with the progress bar and Back / Forward.
 *
 *   <a href="{{ $url }}" {{ Navigate::attributes($url) }}>
 *
 * Links to other sites, #anchors and files keep the browser's own loading.
 * Scripts use the same rule: resources/js/core/navigate.js visit(href).
 */
final class Navigate
{
    public static function enabled(): bool
    {
        return (bool) config('dashboard.features.spa_navigation');
    }

    /** Whether the link leads to a page of this app (same site, not an anchor, not a file). */
    public static function internal(?string $href): bool
    {
        if ($href === null || $href === '' || str_starts_with($href, '#')) {
            return false;
        }

        $path = (string) parse_url($href, PHP_URL_PATH);
        if (preg_match('/\.[a-z0-9]{2,5}$/i', $path)) {
            return false; // a file: icons.svg, report.csv…
        }

        return str_starts_with($href, '/') && ! str_starts_with($href, '//')
            || str_starts_with($href, rtrim(url('/'), '/').'/')
            || $href === url('/');
    }

    /** The attributes for a link: wire:navigate.hover when both apply, nothing otherwise. */
    public static function attributes(?string $href, bool $prefetch = true): ComponentAttributeBag
    {
        return new ComponentAttributeBag(self::enabled() && self::internal($href)
            ? [$prefetch ? 'wire:navigate.hover' : 'wire:navigate' => true]
            : []);
    }
}
