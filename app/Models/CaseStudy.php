<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Memoji;
use App\Models\Concerns\HasLocalizedSlugs;
use App\Models\Concerns\HasRows;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\InvalidatesContentCache;
use App\Models\Concerns\Publishable;
use App\Site\Display;
use Database\Factories\CaseStudyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Un studiu de caz: cardul din galeria și din cutia primei pagini, cardul din
 * lista cazurilor și pagina lui. O secțiune fără text nu apare pe pagină.
 */
#[Fillable([
    'client', 'badge', 'summary', 'slug_ro', 'slug_en', 'industry', 'market', 'group_name', 'group_position', 'channels', 'card_meta', 'headline',
    'lead', 'website', 'figures', 'feature_label', 'feature_stats', 'context_title', 'context', 'work_title', 'work',
    'numbers_title', 'numbers_note', 'numbers_columns', 'numbers', 'quote', 'quote_author', 'quote_role', 'memoji', 'tilt',
    'next', 'card_image_id', 'hero_image_id', 'photo_image_id', 'is_featured', 'position', 'is_published', 'review_locales',
    'seo_title', 'seo_description', 'og_image_id', 'robots_index', 'robots_follow',
])]
class CaseStudy extends Model
{
    /** @use HasFactory<CaseStudyFactory> */
    use HasFactory, HasLocalizedSlugs, HasRows, HasSeo, HasTranslations, InvalidatesContentCache, Publishable;

    /** @var array<string, mixed> */
    protected $attributes = [
        'tilt' => 0,
        'position' => 0,
        'group_position' => 0,
        'is_featured' => false,
        'is_published' => false,
        'robots_index' => true,
        'robots_follow' => true,
    ];

    /** Coloanele cu rânduri sau cu liste de texte. */
    public const array LISTS = ['figures', 'feature_stats', 'work', 'numbers_columns', 'numbers', 'next'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            ...array_fill_keys([...$this->translatable(), ...self::LISTS], 'array'),
            ...$this->publishingCasts(),
            'memoji' => Memoji::class,
            'tilt' => 'float',
            'is_featured' => 'boolean',
            'group_position' => 'integer',
        ];
    }

    public function translatable(): array
    {
        return [
            'summary', 'industry', 'market', 'group_name', 'channels', 'card_meta', 'headline', 'lead', 'feature_label',
            'context_title', 'context', 'work_title', 'numbers_title', 'numbers_note', 'quote', 'quote_role', 'seo_title', 'seo_description',
        ];
    }

    /** Numele clientului e același în orice limbă; o pagină există acolo unde are titlu. */
    public function slugSource(): string
    {
        return 'summary';
    }

    public function publicPath(string $locale): ?string
    {
        $slug = $this->slug($locale);

        return blank($slug) ? null : '/'.$locale.'/'.config("site.segments.$locale.cases").'/'.$slug;
    }

    public function defaultSeoTitle(string $locale): ?string
    {
        return $this->client.': '.__('front.cases.seo_suffix', locale: $locale);
    }

    public function defaultSeoDescription(string $locale): ?string
    {
        $lead = $this->tr('lead', $locale) ?? $this->tr('summary', $locale);

        return $lead ? Str::limit(Display::plain($lead), 155, '…') : null;
    }

    /** „Dent Wolf · Auto”. */
    public function label(): string
    {
        return implode(' · ', array_filter([$this->client, $this->tr('industry', fallback: true)]));
    }

    /** „Dent Wolf · Auto, SUA” — pe cardul din cutia cu studii de caz. */
    public function marketLabel(): string
    {
        return implode(' · ', array_filter([$this->client, $this->tr('market', fallback: true) ?? $this->tr('industry', fallback: true)]));
    }

    /** Adresa site-ului fără protocol: „dentwolf.com”. */
    public function websiteHost(): ?string
    {
        return $this->website ? preg_replace('/^www\./', '', (string) parse_url($this->website, PHP_URL_HOST)) : null;
    }

    /** @return BelongsTo<Media, $this> */
    public function cardImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'card_image_id');
    }

    /** @return BelongsTo<Media, $this> */
    public function heroImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'hero_image_id');
    }

    /** @return BelongsTo<Media, $this> */
    public function photoImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'photo_image_id');
    }
}
