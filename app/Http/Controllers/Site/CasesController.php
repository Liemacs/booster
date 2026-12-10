<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Models\CaseStudy;
use App\Site\Meta;
use App\Site\Portfolio;
use App\Site\Schema;
use App\Site\SiteUrl;
use Illuminate\Contracts\View\View;

/** „Studii de caz": cazul principal, cazurile pe industrii și pagina fiecăruia. */
final class CasesController extends SiteController
{
    public function index(): View
    {
        $page = $this->page('cases');
        $cases = Portfolio::cases();

        return view('site.cases.index', [
            'section' => 'cases',
            'page' => $page,
            'featured' => $cases->firstWhere('is_featured', true),
            'groups' => $cases->sortBy(['group_position', 'position'])->groupBy(static fn (CaseStudy $case): string => (string) $case->tr('group_name', fallback: true)),
            'meta' => Meta::of($page, $this->breadcrumbs([$page->tr('title') => null]), $cases->first()?->heroImage, pageType: 'CollectionPage', nodes: [
                Schema::itemList((string) SiteUrl::page('cases'), $cases->map(static fn (CaseStudy $case): array => [
                    'name' => $case->client,
                    'url' => SiteUrl::to($case),
                ]), $page->tr('title')),
            ]),
        ]);
    }

    public function show(string $case): View
    {
        $locale = app()->getLocale();
        $page = $this->page('cases');

        $current = CaseStudy::query()
            ->published()
            ->whereSlug($locale, $case)
            ->with(['heroImage', 'photoImage', 'ogImage'])
            ->firstOrFail();

        abort_unless($current->isTranslatedIn($locale), 404);

        $cases = Portfolio::cases();

        return view('site.cases.show', [
            'section' => 'cases',
            'page' => $page,
            'case' => $current,
            'number' => $cases->search(static fn (CaseStudy $item): bool => $item->is($current)) + 1,
            'total' => $cases->count(),
            'others' => $cases->reject(static fn (CaseStudy $item): bool => $item->is($current))->values(),
            'meta' => Meta::of(
                $current,
                $this->breadcrumbs([
                    SiteUrl::pageTitle('cases') ?? '' => SiteUrl::page('cases'),
                    $current->client => null,
                ]),
                $current->heroImage,
                'article',
                nodes: [Schema::caseStudy($current, (string) SiteUrl::to($current))],
            ),
        ]);
    }
}
