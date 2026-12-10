<?php

declare(strict_types=1);

namespace App\Site;

use App\Models\Page;
use App\Support\ContentCache;
use App\Support\Locales;
use App\Support\Settings;
use Illuminate\View\View;

/**
 * Ce înconjoară fiecare pagină publică: meniul din antet, datele din subsol
 * și comutatorul de limbă. Se atașează vizualizărilor site-ului (site.*) și
 * se calculează o singură dată pe pagină.
 */
final class Chrome
{
    /** Paginile din meniu, în ordinea din antet. */
    private const array MENU = ['services', 'cases', 'articles', 'contact'];

    public function compose(View $view): void
    {
        $locale = app()->getLocale();
        $data = $view->getData();

        // Layoutul și bucățile incluse primesc `$chrome` de la pagina care le folosește.
        if (array_key_exists('chrome', $data)) {
            return;
        }

        $section = $data['section'] ?? null;
        $meta = $data['meta'] ?? null;
        $menu = [];

        foreach (self::MENU as $key) {
            if (($url = SiteUrl::page($key, $locale)) !== null) {
                $menu[] = ['key' => $key, 'label' => SiteUrl::pageTitle($key, $locale), 'url' => $url, 'active' => $section === $key];
            }
        }

        $view->with('chrome', [
            'home' => SiteUrl::page(Page::HOME, $locale) ?? url('/'.$locale),
            'menu' => $menu,
            'languages' => $this->languages($locale, $meta instanceof Meta ? $meta->alternates : []),
            'company' => [
                'name' => Settings::get('company.name', config('app.name')),
                'legalName' => Settings::get('company.legal_name'),
                'about' => Settings::text('company.about', $locale),
                'address' => Settings::text('contact.address', $locale),
                'phone' => Settings::get('contact.phone'),
                'email' => Settings::get('contact.email'),
                'hours' => collect(Settings::get('contact.hours', []))->map(static fn (mixed $line): ?string => is_array($line) ? ($line[$locale] ?? $line[Locales::default()] ?? null) : null)->filter()->first(),
            ],
            'whatsapp' => SiteUrl::whatsapp(),
            'services' => $this->services($locale),
            'policies' => $this->links(config('site.footer_policies'), $locale),
            'contact' => SiteUrl::page('contact', $locale),
        ]);
    }

    /**
     * Celelalte limbi ale paginii curente; dacă pagina (și prima pagină) nu există într-o limbă, adresa e null.
     *
     * @param  array<string, string>  $alternates
     * @return list<array{code: string, name: string, url: ?string, current: bool}>
     */
    private function languages(string $current, array $alternates): array
    {
        return array_map(static fn (string $locale): array => [
            'code' => $locale,
            'name' => Locales::name($locale),
            'url' => $alternates[$locale] ?? SiteUrl::page(Page::HOME, $locale),
            'current' => $locale === $current,
        ], Locales::all());
    }

    /**
     * Serviciile din subsol: doar numele și adresa, din cache-ul de conținut.
     *
     * @return list<array{label: string, url: string}>
     */
    private function services(string $locale): array
    {
        return ContentCache::remember('chrome.services.'.$locale, static fn (): array => Portfolio::services()
            ->map(static fn ($service): array => [
                'label' => $service->tr('menu_label') ?? (string) $service->tr('name'),
                'url' => (string) SiteUrl::to($service),
            ])
            ->all());
    }

    /**
     * Paginile de text publicate, în ordinea dată.
     *
     * @param  list<string>  $keys
     * @return list<array{label: string, url: string}>
     */
    private function links(array $keys, string $locale): array
    {
        $links = [];

        foreach ($keys as $key) {
            if (($url = SiteUrl::page($key, $locale)) !== null) {
                $links[] = ['label' => (string) SiteUrl::pageTitle($key, $locale), 'url' => $url];
            }
        }

        return $links;
    }
}
