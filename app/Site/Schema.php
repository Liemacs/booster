<?php

declare(strict_types=1);

namespace App\Site;

use App\Models\Article;
use App\Models\CaseStudy;
use App\Models\Faq;
use App\Models\Media;
use App\Models\Page;
use App\Models\Service;
use App\Support\Locales;
use App\Support\Settings;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Datele structurate (JSON-LD) ale unei pagini: un singur bloc @graph, cu
 * entitățile legate între ele prin @id stabile — firma este aceeași
 * entitate pe orice pagină. Totul vine din aceleași câmpuri ca textul
 * vizibil (setări, pagini, servicii, articole), deci nu pot apărea nepotriviri.
 */
final class Schema
{
    /** Blocul <script type="application/ld+json"> al paginii, gata de pus în <head>. */
    public static function script(Meta $meta): HtmlString
    {
        // HEX_TAG / HEX_AMP: niciun text din conținut nu poate închide scriptul.
        $json = json_encode(self::graph($meta), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR);

        return new HtmlString($json);
    }

    /** @return array{'@context': string, '@graph': list<array<string, mixed>>} */
    public static function graph(Meta $meta): array
    {
        $locale = app()->getLocale();
        $url = $meta->canonical();
        $graph = [self::organization($locale), self::website($locale)];

        if ($url !== null) {
            $image = $meta->image?->isReady() ? self::image($meta->image, $url.'#primaryimage') : null;

            $graph[] = self::clean([
                '@type' => $meta->pageType,
                '@id' => $url.'#webpage',
                'url' => $url,
                'name' => $meta->title,
                'description' => $meta->description,
                'inLanguage' => $locale,
                'isPartOf' => ['@id' => self::siteId()],
                'about' => ['@id' => self::organizationId()],
                'primaryImageOfPage' => $image ? ['@id' => $image['@id']] : null,
                'datePublished' => $meta->publishedAt?->toAtomString(),
                'dateModified' => $meta->updatedAt?->toAtomString(),
                'breadcrumb' => count($meta->breadcrumbs) > 1 ? ['@id' => $url.'#breadcrumb'] : null,
            ]);

            if ($image) {
                $graph[] = $image;
            }

            if (count($meta->breadcrumbs) > 1) {
                $graph[] = self::breadcrumbs($meta->breadcrumbs, $url);
            }
        }

        return ['@context' => 'https://schema.org', '@graph' => [...$graph, ...array_map(self::clean(...), $meta->nodes)]];
    }

    public static function organizationId(): string
    {
        return self::root().'/#organization';
    }

    public static function siteId(): string
    {
        return self::root().'/#website';
    }

    /**
     * Firma: o agenție (schema.org/ProfessionalService), cu aceleași date de contact ca în subsol și pe pagina de contact.
     *
     * @return array<string, mixed>
     */
    public static function organization(string $locale): array
    {
        $latitude = Settings::get('contact.latitude');
        $longitude = Settings::get('contact.longitude');

        return self::clean([
            '@type' => 'ProfessionalService',
            '@id' => self::organizationId(),
            'name' => Settings::get('company.name', config('app.name')),
            'legalName' => Settings::get('company.legal_name'),
            'url' => SiteUrl::page(Page::HOME, Locales::default()) ?? self::root(),
            'logo' => ['@type' => 'ImageObject', '@id' => self::root().'/#logo', 'url' => asset('icons/logo.png'), 'width' => 608, 'height' => 132],
            'image' => ['@id' => self::root().'/#logo'],
            'email' => Settings::get('contact.email'),
            'telephone' => Settings::get('contact.phone'),
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => Settings::text('contact.address', $locale),
                'addressCountry' => config('site.country'),
            ],
            'geo' => is_numeric($latitude) && is_numeric($longitude)
                ? ['@type' => 'GeoCoordinates', 'latitude' => (float) $latitude, 'longitude' => (float) $longitude]
                : null,
            'openingHours' => self::openingHours(Settings::get('contact.opening_hours')),
            'foundingDate' => filled($founded = Settings::get('company.founded')) ? (string) $founded : null,
            'taxID' => Settings::get('company.tax_id'),
            'areaServed' => ['MD', 'RO', 'EU', 'US'],
            'knowsAbout' => Portfolio::services()->map(static fn (Service $service): ?string => $service->tr('name'))->filter()->values()->all(),
            'sameAs' => array_values(array_filter(array_map(
                static fn (string $network): mixed => Settings::get('social.'.$network),
                ['facebook', 'instagram', 'youtube', 'linkedin', 'google_business'],
            ))),
        ]);
    }

    /** @return array<string, mixed> */
    public static function website(string $locale): array
    {
        return self::clean([
            '@type' => 'WebSite',
            '@id' => self::siteId(),
            'url' => SiteUrl::page(Page::HOME, $locale) ?? self::root(),
            'name' => Settings::get('company.name', config('app.name')),
            'inLanguage' => $locale,
            'publisher' => ['@id' => self::organizationId()],
        ]);
    }

    /**
     * @param  list<array{label: string, url: ?string}>  $crumbs
     * @return array<string, mixed>
     */
    public static function breadcrumbs(array $crumbs, string $url): array
    {
        $items = [];

        foreach ($crumbs as $index => $crumb) {
            $items[] = ['@type' => 'ListItem', 'position' => $index + 1, 'name' => $crumb['label'], 'item' => $crumb['url'] ?? $url];
        }

        return ['@type' => 'BreadcrumbList', '@id' => $url.'#breadcrumb', 'itemListElement' => $items];
    }

    /**
     * O imagine din biblioteca media, la cea mai mare variantă de rezervă (JPEG / PNG).
     *
     * @return array<string, mixed>|null
     */
    public static function image(?Media $media, string $id): ?array
    {
        if ($media === null || ! $media->isReady()) {
            return null;
        }

        $variants = $media->variantsOf($media->fallbackFormat());
        $largest = end($variants);

        return $largest === false ? null : self::clean([
            '@type' => 'ImageObject',
            '@id' => $id,
            'url' => $media->url($largest['path']),
            'contentUrl' => $media->url($largest['path']),
            'width' => $largest['width'],
            'height' => $largest['height'],
            'caption' => $media->tr('alt', fallback: true),
        ]);
    }

    /**
     * Un serviciu al agenției, cu formatele lui.
     *
     * @return array<string, mixed>
     */
    public static function service(Service $service, string $url): array
    {
        return [
            '@type' => 'Service',
            '@id' => $url.'#service',
            'url' => $url,
            'name' => $service->tr('name'),
            'description' => Display::plain($service->tr('lead')),
            'serviceType' => $service->tr('name'),
            'provider' => ['@id' => self::organizationId()],
            'areaServed' => ['MD', 'RO', 'EU', 'US'],
            'hasOfferCatalog' => [
                '@type' => 'OfferCatalog',
                'name' => Display::plain($service->tr('formats_title')),
                'itemListElement' => array_map(
                    static fn (array $format): array => ['@type' => 'Offer', 'itemOffered' => ['@type' => 'Service', 'name' => $format['name'] ?? null, 'description' => $format['text'] ?? null]],
                    $service->rowsOf('formats'),
                ),
            ],
            'mainEntityOfPage' => ['@id' => $url.'#webpage'],
        ];
    }

    /** @return array<string, mixed> */
    public static function caseStudy(CaseStudy $case, string $url): array
    {
        return [
            '@type' => 'Article',
            '@id' => $url.'#case',
            'url' => $url,
            'headline' => Str::limit(Display::plain($case->tr('headline') ?? $case->tr('summary')), 110, ''),
            'description' => $case->seoDescription(app()->getLocale()),
            'about' => ['@type' => 'Organization', 'name' => $case->client, 'url' => $case->website],
            'inLanguage' => app()->getLocale(),
            'image' => $case->heroImage?->isReady() ? ['@id' => $url.'#primaryimage'] : null,
            'datePublished' => $case->created_at?->toAtomString(),
            'dateModified' => $case->updated_at?->toAtomString(),
            'author' => ['@id' => self::organizationId()],
            'publisher' => ['@id' => self::organizationId()],
            'mainEntityOfPage' => ['@id' => $url.'#webpage'],
        ];
    }

    /**
     * O listă de elemente ale paginii (serviciile, cazurile, articolele).
     *
     * @param  iterable<array{name: string, url?: ?string}>  $items
     * @return array<string, mixed>|null
     */
    public static function itemList(string $url, iterable $items, ?string $name = null): ?array
    {
        $elements = [];

        foreach ($items as $item) {
            $elements[] = array_filter(['@type' => 'ListItem', 'position' => count($elements) + 1, 'name' => $item['name'], 'url' => $item['url'] ?? null]);
        }

        return $elements === [] ? null : [
            '@type' => 'ItemList',
            '@id' => $url.'#list',
            'name' => $name,
            'numberOfItems' => count($elements),
            'itemListElement' => $elements,
            'mainEntityOfPage' => ['@id' => $url.'#webpage'],
        ];
    }

    /** @return array<string, mixed> */
    public static function article(Article $article, string $url): array
    {
        return [
            '@type' => 'BlogPosting',
            '@id' => $url.'#article',
            'url' => $url,
            'headline' => Str::limit((string) $article->tr('title'), 110, ''),
            'description' => $article->seoDescription(app()->getLocale()),
            'articleSection' => $article->category?->tr('name', fallback: true),
            'inLanguage' => app()->getLocale(),
            'image' => $article->coverImage?->isReady() ? ['@id' => $url.'#primaryimage'] : null,
            'datePublished' => $article->published_at?->toAtomString(),
            'dateModified' => ($article->updated_at ?? $article->published_at)?->toAtomString(),
            // Articolele sunt semnate de agenție: nu există pagini de autor.
            'author' => ['@id' => self::organizationId()],
            'publisher' => ['@id' => self::organizationId()],
            'mainEntityOfPage' => ['@id' => $url.'#webpage'],
            'wordCount' => str_word_count(strip_tags((string) $article->tr('body'))) ?: null,
        ];
    }

    /**
     * Întrebările frecvente ale paginii, aceleași care se văd pe ea.
     *
     * @param  iterable<Faq>  $faqs
     * @return array<string, mixed>|null
     */
    public static function faq(iterable $faqs, string $url): ?array
    {
        $questions = [];

        foreach ($faqs as $faq) {
            if (filled($faq->tr('question')) && filled($faq->tr('answer'))) {
                $questions[] = [
                    '@type' => 'Question',
                    'name' => $faq->tr('question'),
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq->tr('answer')],
                ];
            }
        }

        return $questions === [] ? null : ['@type' => 'FAQPage', '@id' => $url.'#faq', 'mainEntity' => $questions, 'isPartOf' => ['@id' => $url.'#webpage']];
    }

    /**
     * Programul în forma schema.org („Mo-Fr 09:00-18:00”), scris în admin cu „;” între intervale.
     *
     * @return list<string>
     */
    private static function openingHours(mixed $value): array
    {
        $items = is_array($value) ? $value : (preg_split('/\s*;\s*/', (string) $value) ?: []);

        return array_values(array_filter(array_map(static fn (mixed $item): string => trim((string) $item), $items)));
    }

    private static function root(): string
    {
        return rtrim(url('/'), '/');
    }

    /**
     * Scoate câmpurile goale (null, text gol, listă goală), la orice adâncime.
     *
     * @param  array<array-key, mixed>  $node
     * @return array<array-key, mixed>
     */
    private static function clean(array $node): array
    {
        $list = array_is_list($node);

        foreach ($node as $key => $value) {
            if (is_array($value)) {
                $value = self::clean($value);
                $node[$key] = $value;
            }

            if ($value === null || $value === '' || $value === []) {
                unset($node[$key]);
            }
        }

        return $list ? array_values($node) : $node;
    }
}
