<?php

declare(strict_types=1);

namespace App\Site;

use App\Models\Page;
use App\Support\ContentCache;
use App\Support\Locales;
use App\Support\Settings;
use Illuminate\Database\Eloquent\Model;

/**
 * Adresele site-ului public. Paginile fixe se cer după cheia lor („about”,
 * „contact”), nu după slug: slug-ul se poate schimba din admin, cheia nu.
 */
final class SiteUrl
{
    /** Adresa unei pagini fixe într-o limbă; null dacă pagina nu este publicată sau tradusă. */
    public static function page(string $key, ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();
        $page = self::pages()[$key] ?? null;

        if ($page === null || ! $page['published'] || blank($page['title'][$locale] ?? null)) {
            return null;
        }

        return match (true) {
            $key === Page::HOME => url('/'.$locale),
            in_array($key, Page::SECTIONS, true) => url('/'.$locale.'/'.config("site.segments.$locale.$key")),
            blank($page['slug'][$locale] ?? null) => null,
            default => url('/'.$locale.'/'.$page['slug'][$locale]),
        };
    }

    /** Titlul unei pagini fixe într-o limbă (eticheta ei din meniu). */
    public static function pageTitle(string $key, ?string $locale = null): ?string
    {
        return self::pages()[$key]['title'][$locale ?? app()->getLocale()] ?? null;
    }

    /** Adresa publică a unui serviciu, a unui caz, a unui articol sau a unei pagini. */
    public static function to(Model $model, ?string $locale = null): ?string
    {
        $path = $model->publicPath($locale ?? app()->getLocale());

        return $path === null ? null : url($path);
    }

    /** Adresa întreagă a unei căi de pe site („/ro/servicii”), pe domeniul site-ului (APP_URL), oricare ar fi gazda cererii. */
    public static function path(string $path): string
    {
        return rtrim((string) config('app.url'), '/').'/'.ltrim($path, '/');
    }

    /** Linkul WhatsApp al firmei, cu un mesaj deja scris dacă este dat. */
    public static function whatsapp(?string $message = null): string
    {
        $number = preg_replace('/\D/', '', (string) (Settings::get('contact.whatsapp') ?: Settings::get('contact.phone', '')));

        return 'https://wa.me/'.$number.(filled($message) ? '?text='.rawurlencode($message) : '');
    }

    /**
     * Ce trebuie știut despre paginile fixe ca să li se scrie adresele,
     * ținut în cache-ul de conținut (se golește la orice salvare din admin).
     *
     * @return array<string, array{published: bool, title: array<string, string>, slug: array<string, ?string>}>
     */
    private static function pages(): array
    {
        return ContentCache::remember('site.pages', static fn (): array => Page::query()
            ->get(['id', 'key', 'is_published', 'title', 'slug_ro', 'slug_en'])
            ->mapWithKeys(static fn (Page $page): array => [$page->key => [
                'published' => $page->is_published,
                'title' => $page->title ?? [],
                'slug' => array_combine(Locales::all(), array_map($page->slug(...), Locales::all())),
            ]])
            ->all());
    }
}
