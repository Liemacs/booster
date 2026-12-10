<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ArticleTone;
use App\Models\Concerns\HasLocalizedSlugs;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\InvalidatesContentCache;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** O categorie de articole. Pe site este un filtru al listei de articole, nu o pagină separată. */
#[Fillable(['name', 'slug_ro', 'slug_en', 'tone', 'position'])]
class ArticleCategory extends Model
{
    use HasLocalizedSlugs, HasTranslations, InvalidatesContentCache;

    /** @var array<string, mixed> */
    protected $attributes = ['position' => 0, 'tone' => 'ads'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['name' => 'array', 'position' => 'integer', 'tone' => ArticleTone::class];
    }

    public function translatable(): array
    {
        return ['name'];
    }

    public function slugSource(): string
    {
        return 'name';
    }

    /** Categoria filtrează lista (parametru în adresă), deci nu are adresă proprie de redirecționat. */
    public function publicPath(string $locale): ?string
    {
        return null;
    }

    /** @return HasMany<Article, $this> */
    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }
}
