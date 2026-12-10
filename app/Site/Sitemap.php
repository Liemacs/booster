<?php

declare(strict_types=1);

namespace App\Site;

use App\Models\Article;
use App\Models\CaseStudy;
use App\Models\Media;
use App\Models\Page;
use App\Models\Service;
use App\Support\ContentCache;
use Closure;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Sitemap-urile, generate din baza de date: un index și câte unul pe fel de
 * conținut (pagini, vinuri, articole) plus unul pentru imagini. Fiecare
 * adresă are data reală a ultimei modificări și legăturile hreflang către
 * celelalte limbi. Intră doar ce este publicat, tradus și lăsat la indexare.
 * Rezultatul stă în cache-ul de conținut, deci se reface la orice salvare.
 */
final class Sitemap
{
    public const array TYPES = ['pages', 'services', 'cases', 'articles', 'images'];

    public static function index(): string
    {
        return ContentCache::remember('sitemap.index', static function (): string {
            $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

            foreach (self::TYPES as $type) {
                $entries = $type === 'images' ? self::all() : self::entries($type);

                if ($entries === []) {
                    continue;
                }

                $latest = max(array_map(static fn (array $entry): int => $entry['lastmod']?->getTimestamp() ?? 0, $entries));

                $xml .= '  <sitemap><loc>'.self::e(url("/sitemap-$type.xml")).'</loc>'
                    .($latest > 0 ? '<lastmod>'.Carbon::createFromTimestamp($latest)->toAtomString().'</lastmod>' : '')
                    ."</sitemap>\n";
            }

            return $xml.'</sitemapindex>'."\n";
        });
    }

    public static function render(string $type): string
    {
        return ContentCache::remember('sitemap.'.$type, static fn (): string => $type === 'images'
            ? self::imagesXml(self::all())
            : self::urlsXml(self::entries($type)));
    }

    /**
     * Toate adresele site-ului care se indexează, pe feluri de conținut.
     *
     * @return list<array{urls: array<string, string>, lastmod: ?DateTimeInterface, images: list<string>}>
     */
    public static function all(): array
    {
        return array_merge(...array_map(self::entries(...), array_values(array_diff(self::TYPES, ['images']))));
    }

    /**
     * @return list<array{urls: array<string, string>, lastmod: ?DateTimeInterface, images: list<string>}>
     */
    public static function entries(string $type): array
    {
        return match ($type) {
            'pages' => self::pages(),
            'services' => self::services(),
            'cases' => self::cases(),
            'articles' => self::articles(),
            default => [],
        };
    }

    /** @return list<array{urls: array<string, string>, lastmod: ?DateTimeInterface, images: list<string>}> */
    private static function pages(): array
    {
        $entries = [];

        foreach (Page::query()->where('is_published', true)->where('robots_index', true)->orderBy('id')->get() as $page) {
            $images = array_filter(array_map(
                static fn (mixed $value, string $field): ?Media => is_int($value) ? $page->image($field) : null,
                $page->content ?? [],
                array_keys($page->content ?? []),
            ));

            $entries[] = self::entry(Meta::alternatesOf($page), $page->updated_at, $images);
        }

        return array_values(array_filter($entries));
    }

    /** @return list<array{urls: array<string, string>, lastmod: ?DateTimeInterface, images: list<string>}> */
    private static function services(): array
    {
        return self::models(Service::query()->published()->ordered()->where('robots_index', true)->get());
    }

    /** @return list<array{urls: array<string, string>, lastmod: ?DateTimeInterface, images: list<string>}> */
    private static function cases(): array
    {
        $cases = CaseStudy::query()->published()->ordered()->where('robots_index', true)->with(['heroImage', 'cardImage'])->get();

        return self::models($cases, static fn (CaseStudy $case): array => [$case->heroImage, $case->cardImage]);
    }

    /**
     * @param  iterable<Model>  $models
     * @param  (Closure(Model): list<?Media>)|null  $images
     * @return list<array{urls: array<string, string>, lastmod: ?DateTimeInterface, images: list<string>}>
     */
    private static function models(iterable $models, ?Closure $images = null): array
    {
        $entries = [];

        foreach ($models as $model) {
            $entries[] = self::entry(Meta::alternatesOf($model), $model->updated_at, array_filter($images ? $images($model) : []));
        }

        return array_values(array_filter($entries));
    }

    /** @return list<array{urls: array<string, string>, lastmod: ?DateTimeInterface, images: list<string>}> */
    private static function articles(): array
    {
        // Doar articolele cu text au pagină.
        $articles = Article::query()->published()->where('robots_index', true)->with('coverImage')->orderByDesc('published_at')->get()
            ->filter(static fn (Article $article): bool => $article->hasPage(config('site.default_locale')));

        return self::models($articles, static fn (Article $article): array => [$article->coverImage]);
    }

    /**
     * @param  array<string, string>  $urls  limbă → adresă
     * @param  iterable<Media>  $images
     * @return array{urls: array<string, string>, lastmod: ?DateTimeInterface, images: list<string>}|null
     */
    private static function entry(array $urls, ?DateTimeInterface $lastmod, iterable $images = []): ?array
    {
        if ($urls === []) {
            return null;
        }

        $files = [];

        foreach ($images as $image) {
            $variants = $image->isReady() ? $image->variantsOf($image->fallbackFormat()) : [];

            if ($variants !== []) {
                $files[] = $image->url(end($variants)['path']);
            }
        }

        return ['urls' => $urls, 'lastmod' => $lastmod, 'images' => array_values(array_unique($files))];
    }

    /** @param list<array{urls: array<string, string>, lastmod: ?DateTimeInterface, images: list<string>}> $entries */
    private static function urlsXml(array $entries): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">'."\n";

        foreach ($entries as $entry) {
            foreach ($entry['urls'] as $url) {
                $xml .= "  <url>\n    <loc>".self::e($url)."</loc>\n";

                if ($entry['lastmod']) {
                    $xml .= '    <lastmod>'.$entry['lastmod']->format(DATE_ATOM)."</lastmod>\n";
                }

                foreach ($entry['urls'] as $locale => $alternate) {
                    $xml .= '    <xhtml:link rel="alternate" hreflang="'.self::e((string) config("site.locales.$locale.hreflang", $locale)).'" href="'.self::e($alternate).'"/>'."\n";
                }

                if ($default = $entry['urls'][config('site.default_locale')] ?? null) {
                    $xml .= '    <xhtml:link rel="alternate" hreflang="x-default" href="'.self::e($default).'"/>'."\n";
                }

                $xml .= "  </url>\n";
            }
        }

        return $xml.'</urlset>'."\n";
    }

    /** @param list<array{urls: array<string, string>, lastmod: ?DateTimeInterface, images: list<string>}> $entries */
    private static function imagesXml(array $entries): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">'."\n";

        foreach ($entries as $entry) {
            if ($entry['images'] === []) {
                continue;
            }

            foreach ($entry['urls'] as $url) {
                $xml .= "  <url>\n    <loc>".self::e($url)."</loc>\n";

                foreach ($entry['images'] as $image) {
                    $xml .= '    <image:image><image:loc>'.self::e($image)."</image:loc></image:image>\n";
                }

                $xml .= "  </url>\n";
            }
        }

        return $xml.'</urlset>'."\n";
    }

    private static function e(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
