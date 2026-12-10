<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasLocalizedSlugs;
use App\Models\Concerns\HasRows;
use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\InvalidatesContentCache;
use App\Site\Display;
use Database\Factories\ArticleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Un articol din blog. Conținutul (`body`, `closing`) este HTML scris în
 * editorul din admin și curățat la salvare. Între text și încheiere pot sta
 * cazul din proiecte și lista de verificare. Un articol fără text apare în
 * listă, dar nu are pagină.
 */
#[Fillable([
    'article_category_id', 'title', 'slug_ro', 'slug_en', 'excerpt', 'body', 'case_study_id', 'case_title', 'case_text', 'case_stats',
    'checklist_title', 'checklist', 'closing', 'cover_image_id', 'minutes', 'is_featured', 'is_published', 'published_at', 'review_locales', 'seo_title', 'seo_description', 'og_image_id',
    'robots_index', 'robots_follow',
])]
class Article extends Model
{
    /** @use HasFactory<ArticleFactory> */
    use HasFactory, HasLocalizedSlugs, HasRows, HasSeo, HasTranslations, InvalidatesContentCache;

    /** @var array<string, mixed> */
    protected $attributes = [
        'is_published' => false,
        'is_featured' => false,
        'robots_index' => true,
        'robots_follow' => true,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'title' => 'array',
            'excerpt' => 'array',
            'body' => 'array',
            'case_title' => 'array',
            'case_text' => 'array',
            'case_stats' => 'array',
            'checklist_title' => 'array',
            'checklist' => 'array',
            'closing' => 'array',
            'minutes' => 'integer',
            'is_featured' => 'boolean',
            'review_locales' => 'array',
            'seo_title' => 'array',
            'seo_description' => 'array',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
            'robots_index' => 'boolean',
            'robots_follow' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Un articol publicat fără dată primește data publicării.
        static::saving(static function (self $article): void {
            if ($article->is_published && $article->published_at === null) {
                $article->published_at = Carbon::now();
            }
        });
    }

    public function translatable(): array
    {
        return ['title', 'excerpt', 'body', 'case_title', 'case_text', 'checklist_title', 'closing', 'seo_title', 'seo_description'];
    }

    public function slugSource(): string
    {
        return 'title';
    }

    public function publicPath(string $locale): ?string
    {
        $slug = $this->slug($locale);

        return blank($slug) ? null : '/'.$locale.'/'.config("site.segments.$locale.articles").'/'.$slug;
    }

    public function defaultSeoTitle(string $locale): ?string
    {
        return $this->tr('title', $locale);
    }

    public function defaultSeoDescription(string $locale): ?string
    {
        $text = $this->tr('excerpt', $locale) ?? $this->tr('body', $locale);

        return $text ? Str::limit(Display::plain(strip_tags($text)), 155, '…') : null;
    }

    /** @return BelongsTo<ArticleCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ArticleCategory::class, 'article_category_id');
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /** @return BelongsTo<Media, $this> */
    public function coverImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_image_id');
    }

    /** @return BelongsToMany<Article, $this> articolele asemănătoare, alese în admin */
    public function related(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'article_related', 'article_id', 'related_article_id')
            ->withPivot('position')->orderByPivot('position');
    }

    /** @return BelongsTo<CaseStudy, $this> cazul din blocul „Din proiectele noastre" */
    public function caseStudy(): BelongsTo
    {
        return $this->belongsTo(CaseStudy::class);
    }

    /** Are pagină proprie (text) în limba dată? Altfel apare doar în listă. */
    public function hasPage(?string $locale = null): bool
    {
        return filled(trim(strip_tags((string) $this->tr('body', $locale))));
    }

    /** Minutele de lectură: cele scrise în admin sau, în lipsa lor, după text (200 de cuvinte pe minut). */
    public function readingMinutes(?string $locale = null): int
    {
        if ($this->minutes) {
            return $this->minutes;
        }

        $text = implode(' ', array_filter([
            $this->tr('title', $locale, fallback: true),
            strip_tags(str_replace('<', ' <', $this->tr('body', $locale, fallback: true).' '.$this->tr('closing', $locale, fallback: true))),
        ]));
        $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return max(1, (int) round(count($words) / 200));
    }

    /** @param Builder<static> $query Publicate și cu data publicării ajunsă. */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)->where('published_at', '<=', Carbon::now());
    }
}
