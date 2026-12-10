<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Media;
use App\Site\VisualEdit;
use App\Support\Locales;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

/**
 * Liste de rânduri ținute în coloane JSON (Field::list în admin): fiecare rând
 * are câmpurile lui — texte pe limbi, text simplu, comutatoare, imagini.
 * Aici se citesc gata de afișat într-o limbă.
 */
trait HasRows
{
    /** @var EloquentCollection<int, Media>|null imaginile din rânduri, odată încărcate */
    private ?EloquentCollection $rowImages = null;

    /**
     * Rândurile unei coloane, într-o limbă: textele pe limbi devin texte (cu limba implicită în lipsa
     * traducerii), imaginile devin modele Media. Rândurile fără niciun text rămân pe dinafară.
     *
     * @return list<array<string, mixed>>
     */
    public function rowsOf(string $attribute, ?string $locale = null): array
    {
        return $this->localizeRows((array) ($this->getAttribute($attribute) ?? []), $locale ?? app()->getLocale(), [$attribute]);
    }

    /**
     * @param  array<array-key, mixed>  $rows
     * @param  list<string>  $path  unde stă lista în model (pentru editarea pe pagină)
     * @return list<array<string, mixed>>
     */
    protected function localizeRows(array $rows, string $locale, array $path = []): array
    {
        $localized = [];

        foreach ($rows as $index => $row) {
            $values = [];

            foreach ((array) $row as $name => $value) {
                $values[$name] = match (true) {
                    is_int($value) => $this->rowMedia($value),
                    is_array($value) => blank($value[$locale] ?? null) ? ($value[Locales::default()] ?? null) : $value[$locale],
                    default => $value,
                };

                if (is_array($value) && is_string($values[$name]) && $path !== [] && is_int($index)) {
                    $values[$name] = VisualEdit::text($this, [...$path, $index, (string) $name], $locale, $values[$name]);
                }
            }

            if (array_filter($values, static fn (mixed $value): bool => is_string($value) && $value !== '') !== []) {
                $localized[] = $path === [] || ! is_int($index) ? $values : $values + VisualEdit::rowSource($this, [...$path, $index]);
            }
        }

        return $localized;
    }

    /** Coloanele în care pot sta imagini (id-uri Media). @return array<array-key, mixed> */
    protected function rowImageSources(): array
    {
        return [];
    }

    protected function rowMedia(mixed $id): ?Media
    {
        if ($this->rowImages === null) {
            $ids = [];
            $sources = $this->rowImageSources();
            array_walk_recursive($sources, static function (mixed $value) use (&$ids): void {
                if (is_int($value)) {
                    $ids[] = $value;
                }
            });

            $this->rowImages = $ids === [] ? new EloquentCollection : Media::query()->whereKey(array_unique($ids))->get()->keyBy('id');
        }

        return is_int($id) ? $this->rowImages->get($id) : null;
    }
}
