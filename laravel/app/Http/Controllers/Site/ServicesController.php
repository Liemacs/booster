<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Models\Service;
use App\Site\Meta;
use App\Site\Portfolio;
use App\Site\Schema;
use App\Site\SiteUrl;
use Illuminate\Contracts\View\View;

/** „Servicii": lista serviciilor și pagina fiecăruia. */
final class ServicesController extends SiteController
{
    public function index(): View
    {
        $page = $this->page('services');
        $services = Portfolio::services();

        return view('site.services.index', [
            'section' => 'services',
            'page' => $page,
            'services' => $services,
            'meta' => Meta::of($page, $this->breadcrumbs([$page->tr('title') => null]), pageType: 'CollectionPage', nodes: [
                Schema::itemList((string) SiteUrl::page('services'), $services->map(static fn (Service $service): array => [
                    'name' => (string) $service->tr('name'),
                    'url' => SiteUrl::to($service),
                ]), $page->tr('title')),
            ]),
        ]);
    }

    public function show(string $service): View
    {
        $locale = app()->getLocale();
        $page = $this->page('services')->load($this->publishedFaqs());

        $current = Service::query()
            ->published()
            ->whereSlug($locale, $service)
            ->with([...$this->publishedFaqs(), 'ogImage'])
            ->with(['highlightedCase', 'cases' => Portfolio::caseCards(...)])
            ->firstOrFail();

        abort_unless($current->isTranslatedIn($locale), 404);

        // Întrebările serviciului, apoi cele comune tuturor serviciilor (puse la pagina „Servicii").
        $faqs = $current->faqs->concat($page->faqs);

        return view('site.services.show', [
            'section' => 'services',
            'page' => $page,
            'service' => $current,
            'faqs' => $faqs,
            'others' => Portfolio::services()->whereNotIn('id', [$current->getKey()])->values(),
            'clients' => Portfolio::clients(),
            'meta' => Meta::of(
                $current,
                $this->breadcrumbs([
                    SiteUrl::pageTitle('services') ?? '' => SiteUrl::page('services'),
                    $current->tr('name') => null,
                ]),
                pageType: 'ItemPage',
                nodes: [
                    Schema::service($current, (string) SiteUrl::to($current)),
                    Schema::faq($faqs, (string) SiteUrl::to($current)),
                ],
            ),
        ]);
    }
}
