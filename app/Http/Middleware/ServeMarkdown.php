<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Site\Markdown;
use App\Support\Locales;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Versiunea Markdown a paginilor publice, pentru agenții AI: aceeași
 * adresă cu „.md” la capăt (/ro/vinuri/onest.md) sau cererea obișnuită cu
 * „Accept: text/markdown”. Pagina se redă ca de obicei, apoi conținutul ei
 * (fără meniu și subsol) se întoarce ca Markdown. Versiunea Markdown nu se
 * indexează: adresa canonică rămâne cea HTML.
 */
final class ServeMarkdown
{
    public function handle(Request $request, Closure $next): Response
    {
        $suffix = $request->isMethod('GET') && str_ends_with($request->getPathInfo(), '.md');
        $first = preg_replace('/\.md$/', '', (string) $request->segment(1));

        if (! Locales::has($first) || ! ($suffix || $this->prefersMarkdown($request))) {
            return $next($request);
        }

        if ($suffix) {
            $request = $this->withoutSuffix($request);
        }

        $response = $next($request);

        if ($response->getStatusCode() !== 200 || ! str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            return $response;
        }

        $url = $request->url();

        return response(Markdown::fromPage((string) $response->getContent(), $url), 200, [
            'Content-Type' => 'text/markdown; charset=UTF-8',
            'Link' => '<'.$url.'>; rel="canonical"',
            'X-Robots-Tag' => 'noindex',
            'Vary' => 'Accept',
        ]);
    }

    /** „Accept” cere Markdown și nu cere HTML (un browser nu ajunge niciodată aici). */
    private function prefersMarkdown(Request $request): bool
    {
        $accept = (string) $request->headers->get('Accept');

        return $request->isMethod('GET') && str_contains($accept, 'text/markdown') && ! str_contains($accept, 'text/html');
    }

    /** Aceeași cerere, către adresa fără „.md” — pe ea o va potrivi routerul. */
    private function withoutSuffix(Request $request): Request
    {
        $server = $request->server->all();
        $server['REQUEST_URI'] = preg_replace('/\.md(?=\?|$)/', '', (string) $request->server->get('REQUEST_URI'), 1);

        unset($server['PATH_INFO'], $server['ORIG_PATH_INFO'], $server['UNENCODED_URL'], $server['HTTP_X_ORIGINAL_URL'], $server['HTTP_X_REWRITE_URL']);

        return $request->duplicate(server: $server);
    }
}
