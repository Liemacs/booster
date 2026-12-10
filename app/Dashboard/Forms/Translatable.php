<?php

namespace App\Dashboard\Forms;

/**
 * A text written in several languages (config('dashboard.content_locales')),
 * held as locale => text: ['en' => 'Chair', 'ro' => 'Scaun', 'ru' => ''].
 * Goes with <x-forms.translatable>.
 *
 *   public array $name = [];                                  // in the Livewire component
 *   $this->name = Translatable::blank();                      // or Translatable::fill($product->name)
 *
 *   $this->validate(
 *       Translatable::rules('name', rules: ['string', 'max:80']),              // main language required
 *       attributes: Translatable::attributes('name', 'Name'),                  // "Name (Română)"
 *   );
 *
 *   Translatable::rules('bio', required: false)          nothing required
 *   Translatable::rules('bio', required: true)           every language
 *   Translatable::rules('bio', required: ['en', 'ro'])   these languages
 */
final class Translatable
{
    /** @return array<string, string> locale => name */
    public static function locales(): array
    {
        return config('dashboard.content_locales') ?: [config('app.locale') => config('app.locale')];
    }

    /** The main language: first in the list. */
    public static function primary(): string
    {
        return (string) array_key_first(self::locales());
    }

    /** @return array<string, string> an empty text in every language */
    public static function blank(): array
    {
        return array_fill_keys(array_keys(self::locales()), '');
    }

    /** Every language, from a stored value (missing languages empty, unknown ones dropped). @return array<string, string> */
    public static function fill(?array $value): array
    {
        return array_map(
            fn (string $locale) => (string) ($value[$locale] ?? ''),
            array_combine(array_keys(self::locales()), array_keys(self::locales())),
        );
    }

    /**
     * @param  bool|string|list<string>|null  $required  null: the main language only
     * @param  list<mixed>  $rules  the rules of each language's text
     * @return array<string, list<mixed>>
     */
    public static function rules(string $field, bool|string|array|null $required = null, array $rules = []): array
    {
        $locales = array_keys(self::locales());
        $required = match (true) {
            $required === null => [self::primary()],
            $required === true => $locales,
            $required === false => [],
            default => (array) $required,
        };

        // Only the known languages may be sent.
        $result = [$field => ['array:'.implode(',', $locales)]];

        foreach ($locales as $locale) {
            $result["$field.$locale"] = [in_array($locale, $required, true) ? 'required' : 'nullable', ...$rules];
        }

        return $result;
    }

    /** Names for the error messages: "Name (Română)". @return array<string, string> */
    public static function attributes(string $field, string $label): array
    {
        $result = [$field => $label];

        foreach (self::locales() as $locale => $name) {
            $result["$field.$locale"] = "$label ($name)";
        }

        return $result;
    }

    /** @return list<string> the languages that have text */
    public static function filled(?array $value): array
    {
        return array_keys(array_filter(self::fill($value), fn (string $text) => trim(strip_tags($text)) !== ''));
    }
}
