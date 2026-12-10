<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Models\Page;
use App\Site\SiteUrl;
use Closure;

/**
 * Ce au în comun paginile publice: pagina fixă după cheie (404 dacă nu
 * este publicată sau tradusă în limba adresei) și firul de navigare.
 */
abstract class SiteController
{
    protected function page(string $key): Page
    {
        $page = Page::query()->where('key', $key)->where('is_published', true)->first();

        abort_if($page === null || ! $page->isTranslatedIn(app()->getLocale()), 404);

        return $page;
    }

    /**
     * Firul de navigare: prima pagină, apoi pașii dați (etichetă → adresă; null pentru pagina curentă).
     *
     * @param  array<string, ?string>  $steps
     * @return list<array{label: string, url: ?string}>
     */
    protected function breadcrumbs(array $steps): array
    {
        $crumbs = [['label' => SiteUrl::pageTitle(Page::HOME) ?? config('app.name'), 'url' => SiteUrl::page(Page::HOME)]];

        foreach ($steps as $label => $url) {
            $crumbs[] = ['label' => (string) $label, 'url' => $url];
        }

        return $crumbs;
    }

    /**
     * Întrebările publicate ale unei pagini sau ale unui serviciu, pentru with() / load().
     *
     * @return array<string, Closure>
     */
    protected function publishedFaqs(): array
    {
        return ['faqs' => static fn ($faqs) => $faqs->where('is_published', true)];
    }
}
