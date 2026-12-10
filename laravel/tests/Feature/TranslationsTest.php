<?php

namespace Tests\Feature;

use Illuminate\Support\Arr;
use Tests\TestCase;

/**
 * Every language of config('dashboard.locales') has every text: a key
 * added in English and forgotten elsewhere fails here, as does an empty
 * line or a plural line with the wrong number of forms.
 */
class TranslationsTest extends TestCase
{
    /** Forms a plural line needs (trans_choice): en one|other, ro one|few|other, ru one|few|many. */
    private const PLURAL_FORMS = ['en' => 2, 'ro' => 3, 'ru' => 3];

    /** Texts of the public site: they exist in the site's languages (config/site.php), not in every admin language. */
    private const SITE_ONLY = ['front.php'];

    private function lines(string $locale, string $file): array
    {
        return Arr::dot(require lang_path("$locale/$file"));
    }

    /** @return list<string> the languages a file must exist in, besides English */
    private function others(string $file): array
    {
        $locales = in_array($file, self::SITE_ONLY, true) ? array_keys(config('site.locales')) : array_keys(config('dashboard.locales'));

        return array_values(array_diff($locales, ['en']));
    }

    public function test_every_language_has_every_file_and_key(): void
    {
        $this->assertSame(['en', 'ro', 'ru'], array_keys(config('dashboard.locales')));
        $this->assertSame(['ro', 'en'], array_keys(config('site.locales')));

        foreach (glob(lang_path('en/*.php')) as $path) {
            $file = basename($path);
            $english = $this->lines('en', $file);

            foreach ($this->others($file) as $locale) {
                $this->assertFileExists(lang_path("$locale/$file"), "lang/$locale/$file is missing.");
                $other = $this->lines($locale, $file);

                $this->assertSame([], array_values(array_diff(array_keys($english), array_keys($other))), "Missing in lang/$locale/$file.");
                $this->assertSame([], array_values(array_diff(array_keys($other), array_keys($english))), "Only in lang/$locale/$file (not in English).");
                $this->assertSame([], array_keys(array_filter($other, fn ($line) => $line === '')), "Empty lines in lang/$locale/$file.");
            }
        }
    }

    public function test_placeholders_and_plural_forms_match_the_english_lines(): void
    {
        foreach (glob(lang_path('en/*.php')) as $path) {
            $file = basename($path);

            foreach ($this->lines('en', $file) as $key => $english) {
                if (! is_string($english)) {
                    continue;
                }
                preg_match_all('/:([a-z_]+)/', $english, $wanted);

                foreach ($this->others($file) as $locale) {
                    $line = $this->lines($locale, $file)[$key];
                    foreach (array_unique($wanted[1]) as $placeholder) {
                        $this->assertStringContainsString(":$placeholder", $line, "lang/$locale/$file → $key lost :$placeholder.");
                    }

                    // Plural lines (with :count and several forms) need the language's forms.
                    if (str_contains($english, '|') && str_contains($english, ':count') && ! str_starts_with($english, '{')) {
                        $this->assertCount(self::PLURAL_FORMS[$locale], explode('|', $line), "lang/$locale/$file → $key: wrong number of plural forms.");
                    }
                }
            }
        }
    }

    public function test_plurals_pick_the_right_form(): void
    {
        $words = fn (string $locale, int $count) => trans_choice('dashboard.forms.editor.words', $count, [], $locale);

        $this->assertSame(['1 word', '2 words'], [$words('en', 1), $words('en', 2)]);
        $this->assertSame(['1 cuvânt', '2 cuvinte', '20 de cuvinte', '101 cuvinte'], [$words('ro', 1), $words('ro', 2), $words('ro', 20), $words('ro', 101)]);
        $this->assertSame(['1 слово', '3 слова', '5 слов', '21 слово', '111 слов'], [$words('ru', 1), $words('ru', 3), $words('ru', 5), $words('ru', 21), $words('ru', 111)]);
    }
}
