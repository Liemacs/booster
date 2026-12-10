<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Site\IndexNow;
use App\Site\Llms;
use App\Site\Robots;
use App\Site\Sitemap;
use App\Support\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Fișierele pe care le citesc motoarele de căutare și cele AI, generate
 * din cod și din baza de date: robots.txt, sitemap-urile, manifestul
 * site-ului, llms.txt și cheia IndexNow. Rutele lor nu pornesc sesiunea.
 */
final class FilesController
{
    public function robots(): Response
    {
        return $this->text(Robots::render());
    }

    public function sitemapIndex(): Response
    {
        return $this->xml(Sitemap::index());
    }

    public function sitemap(string $type): Response
    {
        return $this->xml(Sitemap::render($type));
    }

    public function llms(): Response
    {
        return $this->text(Llms::index(), 'text/markdown');
    }

    public function llmsFull(): Response
    {
        return $this->text(Llms::full(), 'text/markdown');
    }

    public function manifest(): JsonResponse
    {
        $name = (string) Settings::get('company.name', config('app.name'));

        return response()->json([
            'name' => $name,
            'short_name' => $name,
            'start_url' => '/',
            'display' => 'browser',
            'background_color' => '#ffffff',
            'theme_color' => '#ff7f02',
            'icons' => [
                ['src' => '/icons/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png'],
                ['src' => '/icons/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png'],
                ['src' => '/icons/icon-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json', 'Cache-Control' => 'public, max-age=86400'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** Fișierul prin care IndexNow verifică proprietatea: /{cheie}.txt conține cheia. */
    public function indexNowKey(string $key): Response
    {
        abort_unless(app(IndexNow::class)->key() === $key, 404);

        return $this->text($key);
    }

    private function text(string $content, string $type = 'text/plain'): Response
    {
        return response($content, 200, ['Content-Type' => $type.'; charset=UTF-8', 'Cache-Control' => 'public, max-age=3600']);
    }

    private function xml(string $content): Response
    {
        return response($content, 200, ['Content-Type' => 'application/xml; charset=UTF-8', 'Cache-Control' => 'public, max-age=3600', 'X-Robots-Tag' => 'noindex']);
    }
}
