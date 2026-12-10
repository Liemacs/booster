<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Models\Page;
use App\Site\Meta;
use App\Site\Schema;
use App\Site\SiteUrl;
use Illuminate\Contracts\View\View;

/**
 * Paginile fixe care au adresă proprie: Contact și paginile de text
 * (confidențialitate, cookie-uri). Șablonul paginii alege vizualizarea;
 * prima pagină și paginile-listă au controlerele lor.
 */
final class PageController extends SiteController
{
    /** Tipul schema.org al paginii, după șablonul ei. */
    private const array PAGE_TYPES = ['contact' => 'ContactPage'];

    public function __invoke(string $page): View
    {
        $locale = app()->getLocale();

        $current = Page::query()
            ->whereSlug($locale, $page)
            ->where('is_published', true)
            ->whereNotIn('key', [Page::HOME, ...Page::SECTIONS])
            ->first();

        abort_if($current === null || ! $current->isTranslatedIn($locale), 404);

        $current->load($this->publishedFaqs());

        return view('site.pages.'.$current->template, [
            'section' => $current->key,
            'page' => $current,
            'meta' => Meta::of(
                $current,
                $this->breadcrumbs([$current->tr('title') => null]),
                pageType: self::PAGE_TYPES[$current->template] ?? 'WebPage',
                nodes: [Schema::faq($current->faqs, (string) SiteUrl::to($current))],
            ),
        ]);
    }
}
