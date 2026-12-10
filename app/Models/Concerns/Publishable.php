<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Faq;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** Ce au în comun tipurile de conținut cu publicare și ordine: „doar cele publicate", „în ordinea din admin", întrebările. */
trait Publishable
{
    /** @return array<string, string> */
    protected function publishingCasts(): array
    {
        return [
            'position' => 'integer',
            'is_published' => 'boolean',
            'review_locales' => 'array',
            'seo_title' => 'array',
            'seo_description' => 'array',
            'robots_index' => 'boolean',
            'robots_follow' => 'boolean',
        ];
    }

    /** @param Builder<static> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where($this->qualifyColumn('is_published'), true);
    }

    /** @param Builder<static> $query */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy($this->qualifyColumn('position'))->orderBy($this->qualifyColumn('id'));
    }

    /** @return MorphMany<Faq, $this> */
    public function faqs(): MorphMany
    {
        return $this->morphMany(Faq::class, 'faqable')->orderBy('position');
    }
}
