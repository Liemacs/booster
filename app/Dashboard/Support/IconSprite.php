<?php

namespace App\Dashboard\Support;

use App\View\Components\Ui\Icon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Every icon of one weight in one SVG file, as <symbol id="dashboard-icon-{name}">
 * (routes dashboard.icons and dashboard.icons.solid). Lists that show many
 * icons — the icon picker, the command palette, pages in sprite mode
 * (config dashboard.icon_sprite) — point at it with
 * <use href="…/icons.svg?v=…#dashboard-icon-users"> instead of repeating each
 * SVG: the browser loads the file once and keeps it. The version in the URL
 * changes with the icon files, so an added or edited icon is never stale.
 */
final class IconSprite
{
    public const PREFIX = 'dashboard-icon-';

    /** @var array<string, string> variant → version */
    private static array $versions = [];

    /** URL of an icon's symbol; without a name, the prefix scripts append a name to. */
    public static function url(string $name = '', string $variant = 'outline'): string
    {
        $route = $variant === 'solid' ? 'dashboard.icons.solid' : 'dashboard.icons';

        return route($route, ['v' => self::version($variant)], false).'#'.self::PREFIX.$name;
    }

    /** Short hash of the icon files (names and modification times). */
    public static function version(string $variant = 'outline'): string
    {
        return self::$versions[$variant] ??= substr(md5(implode('|', array_map(
            fn (string $name) => $name.':'.filemtime(Icon::path($name, $variant)),
            Icon::names($variant),
        ))), 0, 8);
    }

    public static function build(string $variant = 'outline'): string
    {
        $symbols = array_map(function (string $name) use ($variant) {
            $svg = trim((string) file_get_contents(Icon::path($name, $variant)));
            preg_match('/<svg\b([^>]*)>(.*)<\/svg>/s', $svg, $parts);
            preg_match('/viewBox="([^"]+)"/', $parts[1] ?? '', $viewBox);
            preg_match('/\sfill="([^"]+)"/', $parts[1] ?? '', $fill);

            // Ids inside an icon (clip paths, gradients) must stay unique in the whole sprite.
            $inner = preg_replace(
                ['/id="([^"]+)"/', '/url\(#([^)]+)\)/', '/href="#([^"]+)"/', '/>\s+</'],
                ["id=\"$name-\$1\"", "url(#$name-\$1)", "href=\"#$name-\$1\"", '><'],
                $parts[2] ?? '',
            );

            return sprintf('<symbol id="%s%s" viewBox="%s" fill="%s">%s</symbol>', self::PREFIX, $name, $viewBox[1] ?? '0 0 24 24', $fill[1] ?? 'none', $inner);
        }, Icon::names($variant));

        return '<svg xmlns="http://www.w3.org/2000/svg">'.implode('', $symbols).'</svg>';
    }

    public function __invoke(Request $request, string $variant = 'outline'): Response
    {
        $svg = self::build($variant);
        $etag = '"'.md5($svg).'"';

        if ($request->headers->get('If-None-Match') === $etag) {
            return response('', 304, ['ETag' => $etag]);
        }

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'public, max-age=86400',
            'ETag' => $etag,
        ]);
    }
}
