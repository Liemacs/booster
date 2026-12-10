<?php

namespace App\Dashboard\Navigation;

use Illuminate\Http\Request;

/**
 * The sidebar's width, chosen by the user (full or a rail of icons) and
 * kept in a cookie written by resources/js/navigation/sidebar.js — read
 * here so the page is drawn at the right width from the first paint.
 */
final class Sidebar
{
    public const COOKIE = 'dashboard_sidebar';

    public static function collapsed(Request $request): bool
    {
        return $request->cookie(self::COOKIE) === 'collapsed';
    }
}
