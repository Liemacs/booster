<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Support\ContentCache;

/** Orice salvare sau ștergere a modelului învechește cache-ul conținutului public. */
trait InvalidatesContentCache
{
    public static function bootInvalidatesContentCache(): void
    {
        static::saved(static fn () => ContentCache::flush());
        static::deleted(static fn () => ContentCache::flush());
    }
}
