<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Memoji;
use App\Enums\ServiceIcon;
use App\Enums\ServiceVisual;
use App\Enums\Tint;
use App\Models\Concerns\HasLocalizedSlugs;
use App\Models\Concerns\HasRows;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\InvalidatesContentCache;
use App\Models\Concerns\Publishable;
use App\Site\Display;
use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

/**
 * Un serviciu Booster: cardul din evantaiul primei pagini, cardul din pagina
 * „Servicii" și pagina lui proprie, în ordinea secțiunilor ei.
 */
#[Fillable([
    'name', 'slug_ro', 'slug_en', 'tint', 'icon', 'visual', 'memoji', 'tag', 'menu_label', 'headline', 'lead', 'facts',
    'stickers', 'card_title', 'card_text', 'card_items', 'steps_title', 'steps', 'formats_eyebrow', 'formats_title',
    'formats_lead', 'formats', 'problems', 'stages', 'reasons', 'field_placeholder', 'case_study_id', 'position',
    'is_published', 'review_locales', 'seo_title', 'seo_description', 'og_image_id', 'robots_index', 'robots_follow',
])]
class Service extends Model
{
    /** @use HasFactory<ServiceFactory> */
    use HasFactory, HasLocalizedSlugs, HasRows, HasSeo, HasTranslations, InvalidatesContentCache, Publishable;

    /** @var array<string, mixed> */
    protected $attributes = [
        'tint' => 'peach',
        'icon' => 'megaphone',
        'visual' => 'ads',
        'position' => 0,
        'is_published' => false,
        'robots_index' => true,
        'robots_follow' => true,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            ...array_fill_keys([...$this->translatable(), ...self::LISTS], 'array'),
            ...$this->publishingCasts(),
            'tint' => Tint::class,
            'icon' => ServiceIcon::class,
            'visual' => ServiceVisual::class,
            'memoji' => Memoji::class,
        ];
    }

    /** Coloanele cu rânduri sau cu liste de texte. */
    public const array LISTS = ['facts', 'stickers', 'card_items', 'steps', 'formats', 'problems', 'stages', 'reasons'];

    public function translatable(): array
    {
        return [
            'name', 'tag', 'menu_label', 'headline', 'lead', 'card_title', 'card_text', 'steps_title', 'formats_eyebrow',
            'formats_title', 'formats_lead', 'field_placeholder', 'seo_title', 'seo_description',
        ];
    }

    public function slugSource(): string
    {
        return 'name';
    }

    public function publicPath(string $locale): ?string
    {
        $slug = $this->slug($locale);

        return blank($slug) ? null : '/'.$locale.'/'.config("site.segments.$locale.services").'/'.$slug;
    }

    public function defaultSeoTitle(string $locale): ?string
    {
        return $this->tr('name', $locale);
    }

    public function defaultSeoDescription(string $locale): ?string
    {
        $lead = $this->tr('lead', $locale);

        return $lead ? Str::limit(Display::plain($lead), 155, '…') : null;
    }

    /** Numele de pe cardul mic și din subsol, unde nu încape numele întreg. */
    public function shortName(): string
    {
        return $this->tr('card_title') ?? (string) $this->tr('name', fallback: true);
    }

    /** @return BelongsTo<CaseStudy, $this> cazul de pe al doilea buton */
    public function highlightedCase(): BelongsTo
    {
        return $this->belongsTo(CaseStudy::class, 'case_study_id');
    }

    /** @return BelongsToMany<CaseStudy, $this> */
    public function cases(): BelongsToMany
    {
        return $this->belongsToMany(CaseStudy::class)->withPivot('position')->orderByPivot('position');
    }
}
