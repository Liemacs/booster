<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Carbon;

/**
 * Setările site-ului, citite toate odată și ținute în cache-ul de conținut
 * (se reîmprospătează singure la orice salvare din admin).
 *
 *   Settings::get('contact.phone')
 *   Settings::text('contact.address', 'ro')      o valoare pe limbi
 *   Settings::put(['contact.phone' => '+373 …'])
 */
final class Settings
{
    /** @return array<string, mixed> */
    public static function all(): array
    {
        return app(RequestMemo::class)->remember('settings', static fn (): array => ContentCache::remember(
            'settings',
            static fn (): array => Setting::query()->get(['key', 'value'])->pluck('value', 'key')->all(),
        ));
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::all()[$key] ?? null;

        return $value === null || $value === '' || $value === [] ? $default : $value;
    }

    /** Textul unei setări traduse (limbă → text), cu limba implicită ca rezervă. */
    public static function text(string $key, ?string $locale = null): ?string
    {
        $value = self::get($key);

        if (! is_array($value)) {
            return is_string($value) ? $value : null;
        }

        $text = $value[$locale ?? app()->getLocale()] ?? $value[Locales::default()] ?? null;

        return blank($text) ? null : $text;
    }

    /** @param array<string, mixed> $values cheie → valoare */
    public static function put(array $values): void
    {
        $now = Carbon::now();

        Setting::query()->upsert(
            collect($values)->map(static fn (mixed $value, string $key): array => [
                'key' => $key,
                'value' => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'created_at' => $now,
                'updated_at' => $now,
            ])->values()->all(),
            ['key'],
            ['value', 'updated_at'],
        );

        // upsert() nu declanșează evenimentele modelului: cache-ul se învechește explicit.
        ContentCache::flush();
        self::forget();
    }

    /** Uită ce s-a citit în această cerere (după o salvare). */
    public static function forget(): void
    {
        app(RequestMemo::class)->forget('settings');
    }
}
