<?php

declare(strict_types=1);

namespace App\Site;

use App\Support\RequestMemo;
use ArrayObject;
use Illuminate\Support\HtmlString;
use InvalidArgumentException;

/**
 * Pictogramele site-ului (resources/svg/site — fișiere ale proiectului, nu
 * conținut încărcat de cineva). Paginile le cer prin `use()`; la sfârșitul
 * paginii, `sprite()` pune o singură dată doar pictogramele folosite de ea.
 */
final class Svg
{
    private const string USED = 'svg.used';

    /** Notează pictograma ca folosită și întoarce id-ul simbolului ei. */
    public static function use(string $name): string
    {
        $used = app(RequestMemo::class)->remember(self::USED, static fn (): ArrayObject => new ArrayObject);
        $used[$name] = true;

        return 'i-'.$name;
    }

    /** Sprite-ul paginii: fiecare pictogramă folosită devine un <symbol id="i-…">. */
    public static function sprite(): HtmlString
    {
        $used = app(RequestMemo::class)->remember(self::USED, static fn (): ArrayObject => new ArrayObject);
        $symbols = array_map(self::symbol(...), array_keys($used->getArrayCopy()));
        app(RequestMemo::class)->forget(self::USED);

        return new HtmlString('<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">'.implode('', $symbols).'</svg>');
    }

    /**
     * Un sprite ascuns cu pictogramele date, sub alt prefix decât cel al paginilor publice
     * (alegerile cu pictograme din admin: <use href="#site-icon-…">).
     *
     * @param  list<string>  $names
     */
    public static function symbols(array $names, string $prefix): HtmlString
    {
        $symbols = array_map(static fn (string $name): string => self::symbol($name, $prefix), $names);

        return new HtmlString('<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">'.implode('', $symbols).'</svg>');
    }

    private static function symbol(string $name, string $prefix = 'i-'): string
    {
        $svg = self::file($name);
        $open = substr($svg, 0, (int) strpos($svg, '>'));
        $body = substr($svg, strlen($open) + 1, -strlen('</svg>'));
        $kept = preg_replace('/\s(?:xmlns|width|height)="[^"]*"/', '', substr($open, strlen('<svg')));

        return '<symbol id="'.$prefix.$name.'"'.$kept.'>'.trim($body).'</symbol>';
    }

    private static function file(string $name): string
    {
        $path = resource_path("svg/site/{$name}.svg");

        if (preg_match('/^[a-z0-9-]+$/', $name) !== 1 || ! is_file($path)) {
            throw new InvalidArgumentException("Pictogramă necunoscută: {$name}");
        }

        return trim((string) file_get_contents($path));
    }
}
