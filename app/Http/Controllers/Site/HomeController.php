<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Models\Page;
use App\Site\Meta;
use App\Site\Portfolio;
use App\Site\Schema;
use App\Site\SiteUrl;
use Illuminate\Contracts\View\View;

/** Prima pagină: galeria cu studiile de caz, clienții, serviciile, procesul, planificatorul, regulile, întrebările. */
final class HomeController extends SiteController
{
    /** Câte cazuri stau în cutia „Studii de caz". */
    private const int CASES = 3;

    public function __invoke(): View
    {
        $page = $this->page(Page::HOME)->load($this->publishedFaqs());
        $cases = Portfolio::cases();
        $services = Portfolio::services();
        $url = (string) SiteUrl::page(Page::HOME);

        return view('site.home', [
            'section' => 'home',
            'page' => $page,
            'cases' => $cases,
            'boxCases' => $cases->take(self::CASES),
            'services' => $services,
            'clients' => Portfolio::clients(),
            'meta' => Meta::of($page, image: $cases->first()?->heroImage, nodes: [
                Schema::faq($page->faqs, $url),
                Schema::itemList($url, $services->map(static fn ($service): array => ['name' => (string) $service->tr('name'), 'url' => SiteUrl::to($service)])),
            ]),
        ]);
    }
}
