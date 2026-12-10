<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Media;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Meta SEO editabile din admin: titlu și descriere pe limbi, imagine Open
 * Graph, index/follow. Unde nu sunt completate, modelul dă valorile
 * automate (defaultSeoTitle / defaultSeoDescription).
 *
 * Coloane: seo_title, seo_description (JSON), og_image_id, robots_index, robots_follow.
 */
trait HasSeo
{
    abstract public function defaultSeoTitle(string $locale): ?string;

    abstract public function defaultSeoDescription(string $locale): ?string;

    /** @return BelongsTo<Media, $this> */
    public function ogImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'og_image_id');
    }

    public function seoTitle(string $locale): ?string
    {
        return filled($this->seo_title[$locale] ?? null) ? $this->seo_title[$locale] : $this->defaultSeoTitle($locale);
    }

    public function seoDescription(string $locale): ?string
    {
        return filled($this->seo_description[$locale] ?? null) ? $this->seo_description[$locale] : $this->defaultSeoDescription($locale);
    }

    /** Valoarea pentru <meta name="robots">. */
    public function robots(): string
    {
        return ($this->robots_index ? 'index' : 'noindex').', '.($this->robots_follow ? 'follow' : 'nofollow');
    }
}
