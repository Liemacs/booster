<?php

namespace App\Dashboard\Support;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route middleware for long pages (the component showcase): Blade templates
 * are indented for people, and on a page of thousands of elements that
 * indentation weighs hundreds of kilobytes. Every run of whitespace — between
 * tags, in text, between attributes — is shortened to one character, which
 * renders exactly the same. Attribute values, <pre>, <textarea>, <script>,
 * <style> and comments (Livewire's morph markers) are left as they are.
 */
final class CollapseWhitespace
{
    private const KEEP = '<(pre|textarea|script|style)\b.*?<\/\1\s*>|<!--.*?-->';

    /** A start or end tag; quoted attribute values may hold any character, ">" included. */
    private const TAG = '<\/?[a-zA-Z][^\s\/>]*+(?:[^>"\']++|"[^"]*+"|\'[^\']*+\')*+>';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (str_starts_with((string) $response->headers->get('Content-Type'), 'text/html') && is_string($html = $response->getContent())) {
            $response->setContent(self::collapse($html));
        }

        return $response;
    }

    public static function collapse(string $html): string
    {
        return preg_replace_callback('/(?:'.self::KEEP.')(*SKIP)(*FAIL)|'.self::TAG.'|\s{2,}/si', fn (array $match) => $match[0][0] === '<'
            ? preg_replace_callback('/"[^"]*+"|\'[^\']*+\'|\s{2,}/', fn (array $part) => self::shorten($part[0]), $match[0])
            : self::shorten($match[0]),
            $html) ?? $html;
    }

    private static function shorten(string $run): string
    {
        return match (true) {
            $run[0] === '"', $run[0] === "'" => $run, // an attribute value
            str_contains($run, "\n") => "\n",
            default => ' ',
        };
    }
}
