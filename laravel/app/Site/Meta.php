<?php

declare(strict_types=1);

namespace App\Site;

use App\Models\Media;
use App\Support\Locales;
use App\Support\Settings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Ce știe layoutul despre pagina pe care o afișează: titlul și descrierea
 * pentru motoarele de căutare, adresele ei în celelalte limbi (comutatorul
 * de limbă și hreflang), firul de navigare, datele publicării și
 * entitățile ei pentru datele structurate (JSON-LD).
 */
final readonly class Meta
{
    /**
     * @param  array<string, string>  $alternates  limbă → adresa completă a aceleiași pagini
     * @param  list<array{label: string, url: ?string}>  $breadcrumbs  de la prima pagină spre cea curentă
     * @param  string  $type  „website” sau „article” (Open Graph)
     * @param  string  $pageType  tipul schema.org al paginii: WebPage, AboutPage, ContactPage, CollectionPage, ItemPage…
     * @param  list<array<string, mixed>>  $nodes  entitățile proprii paginii (produs, articol, listă, întrebări), pentru JSON-LD
     */
    public function __construct(
        public string $title,
        public ?string $description = null,
        public string $robots = 'index, follow',
        public array $alternates = [],
        public ?Media $image = null,
        public array $breadcrumbs = [],
        public ?Carbon $updatedAt = null,
        public string $type = 'website',
        public string $pageType = 'WebPage',
        public array $nodes = [],
        public ?Carbon $publishedAt = null,
        public ?string $canonical = null,
    ) {}

    /**
     * Meta-datele unui model cu SEO propriu (pagină, vin, colecție, articol).
     *
     * @param  list<array{label: string, url: ?string}>  $breadcrumbs
     * @param  array<string, string>|null  $alternates  dacă adresele nu sunt cele ale modelului
     * @param  list<array<string, mixed>|null>  $nodes
     */
    public static function of(
        Model $model,
        array $breadcrumbs = [],
        ?Media $image = null,
        string $type = 'website',
        ?array $alternates = null,
        string $pageType = 'WebPage',
        array $nodes = [],
        ?Carbon $publishedAt = null,
    ): self {
        $locale = app()->getLocale();

        return new self(
            title: self::withBrand($model->seoTitle($locale) ?? ''),
            description: $model->seoDescription($locale),
            robots: $model->robots(),
            alternates: $alternates ?? self::alternatesOf($model),
            image: $model->loadMissing('ogImage')->ogImage ?? $image,
            breadcrumbs: $breadcrumbs,
            updatedAt: $model->updated_at,
            type: $type,
            pageType: $pageType,
            nodes: array_values(array_filter($nodes)),
            publishedAt: $publishedAt ?? $model->created_at,
        );
    }

    /** Aceeași pagină, cu altă indicație pentru roboți sau altă adresă canonică (liste filtrate, pagini următoare). */
    public function with(?string $robots = null, ?string $canonical = null): self
    {
        return new self(...[...get_object_vars($this), 'robots' => $robots ?? $this->robots, 'canonical' => $canonical ?? $this->canonical]);
    }

    /** Adresa canonică: cea dată anume sau cea a limbii curente. */
    public function canonical(): ?string
    {
        return $this->canonical ?? $this->alternates[app()->getLocale()] ?? null;
    }

    /** Versiunea Markdown a paginii (pentru agenții AI): aceeași adresă, cu „.md”. */
    public function markdownUrl(): ?string
    {
        $url = $this->alternates[app()->getLocale()] ?? null;

        return $url === null || ! $this->indexable() ? null : $url.'.md';
    }

    public function indexable(): bool
    {
        return ! str_contains($this->robots, 'noindex');
    }

    /** Cât încape dintr-un titlu în rezultatele căutării. */
    public const int TITLE_MAX = 60;

    /**
     * Titlul paginii urmat de numele firmei — dacă nu îl conține deja și dacă,
     * împreună, încap în rezultatele căutării (un titlu lung rămâne fără nume).
     */
    public static function withBrand(string $title): string
    {
        $brand = (string) Settings::get('company.name', config('app.name'));
        $full = $title.' — '.$brand;

        return match (true) {
            $title === '' => $brand,
            str_contains(mb_strtolower($title), mb_strtolower($brand)) => $title,
            mb_strlen($full) > self::TITLE_MAX && mb_strlen($title) >= 30 => $title,
            default => $full,
        };
    }

    /**
     * Adresele unui model în limbile în care este tradus.
     *
     * @return array<string, string>
     */
    public static function alternatesOf(Model $model): array
    {
        $urls = [];

        foreach (Locales::all() as $locale) {
            if ($model->isTranslatedIn($locale) && ($path = $model->publicPath($locale)) !== null) {
                $urls[$locale] = url($path);
            }
        }

        return $urls;
    }
}
