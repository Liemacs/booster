<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasLocalizedSlugs;
use App\Models\Concerns\HasRows;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\InvalidatesContentCache;
use App\Site\VisualEdit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;

/**
 * O pagină cu structură fixă (Acasă, Despre noi, Contact, paginile legale…).
 * `template` spune ce câmpuri are pagina (config/pages.php), iar `content`
 * le ține valorile: „hero.title” → text pe limbi, „hero.image” → id-ul imaginii.
 * Structura nu se schimbă din admin; textele și imaginile da.
 */
#[Fillable([
    'title', 'slug_ro', 'slug_en', 'content', 'is_published',
    'review_locales', 'seo_title', 'seo_description', 'og_image_id', 'robots_index', 'robots_follow',
])]
class Page extends Model
{
    use HasLocalizedSlugs, HasRows, HasSeo, HasTranslations, InvalidatesContentCache;

    /** Pagina de pornire: adresa ei este rădăcina limbii, fără slug. */
    public const string HOME = 'home';

    /**
     * Paginile-listă: adresa lor este segmentul secțiunii din config/site.php
     * (sub el stau și serviciile, cazurile, articolele), nu slug-ul paginii.
     *
     * @var list<string>
     */
    public const array SECTIONS = ['services', 'cases', 'articles'];

    /** @var array<string, mixed> */
    protected $attributes = [
        'is_published' => false,
        'robots_index' => true,
        'robots_follow' => true,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'title' => 'array',
            'content' => 'array',
            'review_locales' => 'array',
            'seo_title' => 'array',
            'seo_description' => 'array',
            'is_published' => 'boolean',
            'robots_index' => 'boolean',
            'robots_follow' => 'boolean',
        ];
    }

    public function translatable(): array
    {
        return ['title', 'seo_title', 'seo_description'];
    }

    public function slugSource(): string
    {
        return 'title';
    }

    public function isHome(): bool
    {
        return $this->key === self::HOME;
    }

    public function publicPath(string $locale): ?string
    {
        if ($this->isHome()) {
            return '/'.$locale;
        }

        if (in_array($this->key, self::SECTIONS, true)) {
            return '/'.$locale.'/'.config("site.segments.$locale.{$this->key}");
        }

        $slug = $this->slug($locale);

        return blank($slug) ? null : '/'.$locale.'/'.$slug;
    }

    public function defaultSeoTitle(string $locale): ?string
    {
        return $this->tr('title', $locale);
    }

    public function defaultSeoDescription(string $locale): ?string
    {
        // Primul text de prezentare al șablonului.
        $intro = $this->text('intro.text', $locale) ?? $this->text('body.text', $locale)
            ?? $this->text('hero.text', $locale) ?? $this->text('hero.lead', $locale);

        return $intro ? Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($intro))), 155, '…') : null;
    }

    /** Textul unui câmp de conținut într-o limbă: `$page->text('hero.title', 'ro')`. */
    public function text(string $field, ?string $locale = null): ?string
    {
        $value = ($this->content ?? [])[$field] ?? null;
        $locale ??= app()->getLocale();
        $text = is_array($value) ? ($value[$locale] ?? null) : null;

        return blank($text) ? null : VisualEdit::text($this, ['content', $field], $locale, $text);
    }

    /** Valoarea brută a unui câmp de conținut (de ex. id-ul unei imagini). */
    public function value(string $field): mixed
    {
        return ($this->content ?? [])[$field] ?? null;
    }

    /**
     * Imaginea unui câmp de conținut („hero.image”); toate imaginile paginii, și cele din rândurile
     * listelor, se încarcă o singură dată.
     */
    public function image(string $field): ?Media
    {
        return $this->rowMedia($this->value($field));
    }

    /**
     * Rândurile unei liste („numbers.items”), gata de afișat într-o limbă (HasRows).
     *
     * @return list<array<string, mixed>>
     */
    public function rows(string $field, ?string $locale = null): array
    {
        return $this->localizeRows((array) $this->value($field), $locale ?? app()->getLocale(), ['content', $field]);
    }

    /**
     * Textele unei liste cu un singur câmp („hero.stickers”).
     *
     * @return list<string>
     */
    public function lines(string $field, ?string $locale = null): array
    {
        return array_values(array_filter(array_column($this->rows($field, $locale), 'text')));
    }

    /** @return array<array-key, mixed> */
    protected function rowImageSources(): array
    {
        return $this->content ?? [];
    }

    /** @return MorphMany<Faq, $this> */
    public function faqs(): MorphMany
    {
        return $this->morphMany(Faq::class, 'faqable')->orderBy('position');
    }
}
