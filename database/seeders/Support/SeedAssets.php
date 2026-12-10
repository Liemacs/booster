<?php

declare(strict_types=1);

namespace Database\Seeders\Support;

use App\Media\MediaLibrary;
use App\Models\Media;
use Illuminate\Database\Eloquent\Model;

/**
 * Datele și imaginile din database/seeders/{data,assets}, pentru seedere.
 *
 * O imagine se importă o singură dată: dacă biblioteca media are deja un
 * fișier cu același conținut și aceeași folosire, este refolosit — deci
 * seederul poate fi rulat din nou fără dubluri. Variantele publice se
 * generează la sfârșit, cu `php artisan media:process`.
 */
final class SeedAssets
{
    /** @return array<int|string, mixed> */
    public static function json(string $file): array
    {
        $path = database_path('seeders/data/'.$file);

        return is_file($path) ? (json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR) ?? []) : [];
    }

    public static function exists(?string $relative): bool
    {
        return $relative !== null && is_file(self::path($relative));
    }

    /**
     * @param  array<string, string>  $alt  limbă → text alternativ
     * @return int|null id-ul imaginii, sau null dacă fișierul lipsește
     */
    public static function image(?string $relative, array $alt, string $preset = 'photo', ?string $name = null): ?int
    {
        if (! self::exists($relative)) {
            return null;
        }

        $path = self::path($relative);

        return Media::query()->where('hash', sha1_file($path))->where('preset', $preset)->value('id')
            ?? app(MediaLibrary::class)->store($path, $alt, $preset, $name ?? pathinfo($relative, PATHINFO_FILENAME), processing: 'later')->getKey();
    }

    /** @param list<array{question: array<string, string>, answer: array<string, string>}> $faqs */
    public static function faqs(Model $owner, array $faqs): void
    {
        foreach ($faqs as $position => $faq) {
            $owner->faqs()->create([...$faq, 'position' => $position, 'is_published' => true]);
        }
    }

    private static function path(string $relative): string
    {
        return database_path('seeders/assets/'.ltrim($relative, '/'));
    }
}
