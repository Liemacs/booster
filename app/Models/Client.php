<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\InvalidatesContentCache;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un client din banda „Afaceri care ne-au ales". Logo-ul e unul din cele ale
 * proiectului (vectorial, resources/images/clients) sau o imagine încărcată.
 */
#[Fillable(['name', 'logo', 'logo_image_id', 'scale', 'position', 'is_published'])]
class Client extends Model
{
    use InvalidatesContentCache;

    /** @var array<string, mixed> */
    protected $attributes = ['scale' => 1, 'position' => 0, 'is_published' => true, 'logo' => null, 'logo_image_id' => null];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['scale' => 'float', 'position' => 'integer', 'is_published' => 'boolean'];
    }

    /** @return BelongsTo<Media, $this> */
    public function logoImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'logo_image_id');
    }

    /** @param Builder<static> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /** @param Builder<static> $query */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('position')->orderBy('id');
    }
}
