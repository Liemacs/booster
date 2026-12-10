<?php

declare(strict_types=1);

namespace App\Site;

use App\Support\Locales;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

/**
 * Auditul SEO al paginilor publice: fiecare pagină indexabilă este redată
 * (în fiecare limbă în care există) și verificată — titlu și descriere
 * lipsă sau prea lungi, <h1> lipsă sau dublu, imagini fără text alternativ,
 * pagini fără linkuri interne, conținut prea scurt. Se pornește din admin
 * (SEO → Audit); rezultatul rămâne până la următoarea rulare.
 */
final class Audit
{
    public const int TITLE_MAX = 60;

    public const int DESCRIPTION_MAX = 160;

    /** Sub atâtea cuvinte, conținutul paginii este socotit prea scurt. */
    public const int MIN_WORDS = 60;

    private const string CACHE = 'seo.audit';

    /**
     * Ultimul audit: când a rulat și ce a găsit.
     *
     * @return array{ran_at: string, rows: list<array<string, mixed>>}|null
     */
    public static function last(): ?array
    {
        return Cache::get(self::CACHE);
    }

    /** @return array{ran_at: string, rows: list<array<string, mixed>>} */
    public static function run(): array
    {
        @set_time_limit(180);

        $rows = [];

        foreach (Documents::all() as [$type, $model]) {
            foreach (Locales::all() as $locale) {
                if (! $model->isTranslatedIn($locale) || ($path = $model->publicPath($locale)) === null) {
                    continue;
                }

                try {
                    $html = Documents::in($locale, static fn (): string => Documents::render($model));
                } catch (HttpException|ModelNotFoundException) {
                    // Pagina nu există în această limbă.
                    continue;
                } catch (Throwable $e) {
                    report($e);
                    $html = null;
                }

                $rows[] = [
                    'type' => $type,
                    'id' => $model->getKey(),
                    'label' => Documents::label($model, $locale),
                    'locale' => $locale,
                    'url' => url($path),
                    ...($html === null ? ['issues' => [['code' => 'error']], 'title' => 0, 'description' => 0, 'words' => 0] : self::inspect($html)),
                ];
            }
        }

        $result = ['ran_at' => Carbon::now()->toIso8601String(), 'rows' => self::markDuplicates($rows)];

        Cache::forever(self::CACHE, $result);

        return $result;
    }

    /**
     * Ce se vede în HTML-ul unei pagini.
     *
     * @return array{issues: list<array{code: string, count?: int}>, title: int, description: int, words: int}
     */
    public static function inspect(string $html): array
    {
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
        $xpath = new DOMXPath($document);

        $title = trim($xpath->evaluate('string(//head/title)'));
        $description = trim($xpath->evaluate('string(//head/meta[@name="description"]/@content)'));
        $headings = (int) $xpath->evaluate('count(//h1)');
        $missingAlt = (int) $xpath->evaluate('count(//main//img[not(@alt)])');

        // Linkurile din conținut către alte pagini ale site-ului (fără firul de navigare, fără ancore, email și telefon).
        $internal = 0;

        foreach ($xpath->query('//main//a[@href][not(ancestor::nav)]') ?: [] as $link) {
            /** @var DOMElement $link */
            $href = $link->getAttribute('href');

            if (str_starts_with($href, url('/')) || (str_starts_with($href, '/') && ! str_starts_with($href, '//'))) {
                $internal++;
            }
        }

        $text = '';

        foreach ($xpath->query('//main//text()[not(ancestor::script)][not(ancestor::style)][not(ancestor::nav)][not(ancestor::form)]') ?: [] as $node) {
            $text .= ' '.$node->nodeValue;
        }

        $words = count(preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: []);

        $issues = array_values(array_filter([
            $title === '' ? ['code' => 'title_missing'] : null,
            mb_strlen($title) > self::TITLE_MAX ? ['code' => 'title_long', 'count' => mb_strlen($title)] : null,
            $description === '' ? ['code' => 'description_missing'] : null,
            mb_strlen($description) > self::DESCRIPTION_MAX ? ['code' => 'description_long', 'count' => mb_strlen($description)] : null,
            $headings === 0 ? ['code' => 'h1_missing'] : null,
            $headings > 1 ? ['code' => 'h1_multiple', 'count' => $headings] : null,
            $missingAlt > 0 ? ['code' => 'images_without_alt', 'count' => $missingAlt] : null,
            $internal === 0 ? ['code' => 'no_internal_links'] : null,
            $words < self::MIN_WORDS ? ['code' => 'thin_content', 'count' => $words] : null,
        ]));

        return ['issues' => $issues, 'title' => mb_strlen($title), 'description' => mb_strlen($description), 'words' => $words, 'title_text' => $title, 'description_text' => $description];
    }

    /**
     * Același titlu sau aceeași descriere pe mai multe pagini: motoarele nu le mai deosebesc.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private static function markDuplicates(array $rows): array
    {
        foreach (['title' => 'title_duplicate', 'description' => 'description_duplicate'] as $field => $code) {
            $key = static fn (array $row): string => ($row['locale'] ?? '').'|'.($row[$field.'_text'] ?? '');
            $counts = array_count_values(array_map($key, array_filter($rows, static fn (array $row): bool => ($row[$field.'_text'] ?? '') !== '')));

            foreach ($rows as $index => $row) {
                $text = (string) ($row[$field.'_text'] ?? '');

                if ($text !== '' && ($counts[$key($row)] ?? 0) > 1) {
                    $rows[$index]['issues'][] = ['code' => $code, 'count' => $counts[$key($row)]];
                }
            }
        }

        return array_map(static function (array $row): array {
            unset($row['title_text'], $row['description_text']);

            return $row;
        }, $rows);
    }
}
