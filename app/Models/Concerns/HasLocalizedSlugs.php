<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Redirect;
use App\Support\Locales;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Slug-uri traduse: câte o coloană pe limbă (slug_ro, slug_en), unică în
 * domeniul modelului. Un slug gol se generează din numele în limba
 * respectivă; unul scris de mână este curățat. Când slug-ul unui element
 * public se schimbă, adresa veche primește automat un redirect 301 spre
 * cea nouă (tabela `redirects`), deci linkurile existente nu se rup.
 */
trait HasLocalizedSlugs
{
    /** Atributul tradus din care se generează slug-ul. */
    abstract public function slugSource(): string;

    /** Adresa publică într-o limbă (fără domeniu), sau null dacă nu are pagină în ea. */
    abstract public function publicPath(string $locale): ?string;

    /**
     * Coloanele care delimitează unicitatea slug-ului (de ex. colecția, la vinuri).
     *
     * @return list<string>
     */
    public function slugScope(): array
    {
        return [];
    }

    public static function bootHasLocalizedSlugs(): void
    {
        static::saving(static function (self $model): void {
            foreach (Locales::all() as $locale) {
                $model->fillSlug($locale);
            }
        });

        static::updating(static function (self $model): void {
            $model->rememberPathsBeforeChange();
        });

        static::updated(static function (self $model): void {
            $model->redirectChangedPaths();
        });
    }

    public function slug(?string $locale = null): ?string
    {
        return $this->getAttribute('slug_'.($locale ?? app()->getLocale()));
    }

    /** @param Builder<static> $query */
    public function scopeWhereSlug(Builder $query, string $locale, string $slug): void
    {
        $query->where('slug_'.$locale, $slug);
    }

    private function fillSlug(string $locale): void
    {
        $column = 'slug_'.$locale;
        $typed = Str::slug((string) $this->getAttribute($column));
        $source = Str::slug((string) ($this->getAttribute($this->slugSource())[$locale] ?? ''));

        // Fără nume în această limbă nu există nici pagină, deci nici slug.
        if ($source === '' && $typed === '') {
            $this->setAttribute($column, null);

            return;
        }

        $this->setAttribute($column, $this->uniqueSlug($column, $typed !== '' ? $typed : $source));
    }

    private function uniqueSlug(string $column, string $slug): string
    {
        $base = Str::limit($slug, 110, '');
        $candidate = $base;
        $suffix = 2;

        while ($this->slugIsTaken($column, $candidate)) {
            $candidate = $base.'-'.$suffix++;
        }

        return $candidate;
    }

    private function slugIsTaken(string $column, string $slug): bool
    {
        $query = static::query()->where($column, $slug);

        foreach ($this->slugScope() as $scope) {
            $query->where($scope, $this->getAttribute($scope));
        }

        if ($this->exists) {
            $query->whereKeyNot($this->getKey());
        }

        return $query->exists();
    }

    /** @var array<string, string|null> limbă → adresa de dinaintea salvării */
    private array $pathsBeforeChange = [];

    private function rememberPathsBeforeChange(): void
    {
        $this->pathsBeforeChange = [];

        $changed = array_filter(Locales::all(), fn (string $locale): bool => $this->isDirty('slug_'.$locale));
        if ($changed === []) {
            return;
        }

        // Adresele vechi se compun din valorile de dinaintea schimbării.
        $before = (clone $this)->setRawAttributes($this->getRawOriginal());
        $before->exists = true;

        foreach ($changed as $locale) {
            $this->pathsBeforeChange[$locale] = $before->publicPath($locale);
        }
    }

    private function redirectChangedPaths(): void
    {
        foreach ($this->pathsBeforeChange as $locale => $old) {
            $new = $this->publicPath($locale);

            if ($old !== null && $new !== null && $old !== $new) {
                Redirect::recordMove($old, $new);
            }
        }

        $this->pathsBeforeChange = [];
    }
}
