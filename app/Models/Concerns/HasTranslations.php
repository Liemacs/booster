<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Site\VisualEdit;
use App\Support\Locales;

/**
 * Texte pe limbi, ținute în coloane JSON (limbă → text) și convertite în
 * tablouri prin casts(). Modelul spune care atribute sunt traduse
 * (translatable()) și care sunt obligatorii ca o limbă să fie considerată
 * tradusă (requiredTranslations()).
 *
 * O limbă fără traducerile obligatorii nu se publică: pagina nu există în
 * acea limbă (fără conținut gol sau duplicat).
 */
trait HasTranslations
{
    /** @return list<string> */
    abstract public function translatable(): array;

    /** @return list<string> atributele fără de care o limbă nu este tradusă */
    public function requiredTranslations(): array
    {
        return array_slice($this->translatable(), 0, 1);
    }

    /** Textul unui atribut într-o limbă; cu $fallback, în limba implicită dacă lipsește. */
    public function tr(string $attribute, ?string $locale = null, bool $fallback = false): ?string
    {
        $locale ??= app()->getLocale();
        $values = $this->getAttribute($attribute) ?? [];
        $text = $values[$locale] ?? null;

        if (($text === null || $text === '') && $fallback) {
            $text = $values[Locales::default()] ?? null;
        }

        return $text === '' ? null : VisualEdit::text($this, [$attribute], $locale, $text);
    }

    /**
     * Elementele unei liste de texte pe limbi (de ex. aromele unui vin), într-o limbă; un element fără
     * traducere ia textul din limba implicită.
     *
     * @return list<string>
     */
    public function trList(string $attribute, ?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $items = [];

        foreach ((array) ($this->getAttribute($attribute) ?? []) as $index => $item) {
            $text = is_array($item) ? ($item[$locale] ?? null) : null;
            $text = blank($text) && is_array($item) ? ($item[Locales::default()] ?? null) : $text;

            if (filled($text)) {
                $items[] = (string) VisualEdit::text($this, [$attribute, $index], $locale, (string) $text);
            }
        }

        return $items;
    }

    public function isTranslatedIn(string $locale): bool
    {
        foreach ($this->requiredTranslations() as $attribute) {
            if (blank($this->tr($attribute, $locale))) {
                return false;
            }
        }

        return true;
    }

    /** @return list<string> limbile în care există traducerile obligatorii */
    public function translatedLocales(): array
    {
        return array_values(array_filter(Locales::all(), $this->isTranslatedIn(...)));
    }

    /** Traducerea într-o limbă așteaptă să fie verificată de cineva (marcată în admin). */
    public function needsReviewIn(string $locale): bool
    {
        return in_array($locale, $this->getAttribute('review_locales') ?? [], true);
    }
}
