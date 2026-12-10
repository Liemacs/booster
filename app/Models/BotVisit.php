<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Support\Carbon;

/**
 * O vizită a unui crawler pe o pagină publică. Fără date despre oameni:
 * doar numele robotului, adresa cerută și răspunsul primit. Vizitele mai
 * vechi decât config('seo.bot_log_days') se șterg singure (model:prune).
 */
#[Fillable(['bot', 'path', 'status', 'visited_at'])]
class BotVisit extends Model
{
    use Prunable;

    public $timestamps = false;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => 'integer', 'visited_at' => 'datetime'];
    }

    /** Numele robotului urmărit care apare în User-Agent, dacă este unul. */
    public static function botIn(?string $userAgent): ?string
    {
        if (blank($userAgent)) {
            return null;
        }

        foreach (config('seo.tracked_bots') as $bot) {
            if (stripos($userAgent, $bot) !== false) {
                return $bot;
            }
        }

        return null;
    }

    /** @return Builder<static> */
    public function prunable(): Builder
    {
        return static::query()->where('visited_at', '<', Carbon::now()->subDays((int) config('seo.bot_log_days')));
    }
}
