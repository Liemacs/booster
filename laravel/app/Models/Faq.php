<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\InvalidatesContentCache;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * O întrebare frecventă a unui vin, a unei colecții sau a unei pagini.
 * Secțiunea apare pe site (și în schema FAQPage) doar unde există
 * întrebări reale, introduse din admin.
 */
#[Fillable(['question', 'answer', 'position', 'is_published'])]
class Faq extends Model
{
    use HasTranslations, InvalidatesContentCache;

    /** @var array<string, mixed> */
    protected $attributes = ['position' => 0, 'is_published' => true];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'question' => 'array',
            'answer' => 'array',
            'position' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    public function translatable(): array
    {
        return ['question', 'answer'];
    }

    /** O întrebare apare într-o limbă doar cu întrebarea și răspunsul traduse. */
    public function requiredTranslations(): array
    {
        return ['question', 'answer'];
    }

    /** @return MorphTo<Model, $this> */
    public function faqable(): MorphTo
    {
        return $this->morphTo();
    }
}
