<?php

declare(strict_types=1);

namespace App\Site;

use Illuminate\Support\HtmlString;

/**
 * Titlurile scrise în admin ca text simplu: un cuvânt între steluțe
 * (*așa*) devine portocaliu (<em>), iar un rând nou rupe titlul (<br>).
 * Textul se escapează întâi; singurul HTML adăugat este cel de aici.
 */
final class Display
{
    /** Literele care seamănă cu o rețea socială devin logo-ul ei la hover (resources/js/site/logo-swap.js). */
    private const array LOGOS = ['C' => 'telegram', 'o' => 'instagram', 'e' => 'facebook', 'a' => 'threads', 'd' => 'tiktok'];

    public static function title(?string $text): ?HtmlString
    {
        if (blank($text)) {
            return null;
        }

        $html = preg_replace('/\*([^*\n]+)\*/u', '<em>$1</em>', e(trim((string) $text)));

        return new HtmlString((string) preg_replace('/\s*\R\s*/u', '<br> ', (string) $html));
    }

    /**
     * Titlul, cu primul rând separat de restul (pentru scânteia de lângă el).
     *
     * @return array{0: ?HtmlString, 1: ?HtmlString}
     */
    public static function split(?string $text): array
    {
        $lines = self::lines($text);

        return count($lines) < 2
            ? [null, self::title($text)]
            : [self::title($lines[0]), self::title(implode("\n", array_slice($lines, 1)))];
    }

    /**
     * Titlul mare al primei pagini: cuvântul dintre steluțe se desenează animat
     * (Tech Text), iar literele celorlalte cuvinte își pot schimba locul cu un logo.
     */
    public static function heroTitle(?string $text): ?HtmlString
    {
        if (blank($text)) {
            return null;
        }

        $html = '';

        foreach (preg_split('/(\*[^*\n]+\*)/u', trim((string) $text), flags: PREG_SPLIT_DELIM_CAPTURE) ?: [] as $part) {
            if (preg_match('/^\*(.+?)([.!?]*)\*$/u', $part, $match) === 1) {
                $html .= '<em><span data-tech-text>'.e($match[1]).'</span>'.e($match[2]).'</em>';

                continue;
            }

            foreach (mb_str_split($part) as $letter) {
                $html .= isset(self::LOGOS[$letter])
                    ? '<span class="logo-swap" data-logo="'.self::LOGOS[$letter].'">'.$letter.'</span>'
                    : e($letter);
            }
        }

        return new HtmlString($html);
    }

    /** Același text pe un singur rând, fără steluțe (pentru motoare de căutare, atribute, emailuri). */
    public static function plain(?string $text): string
    {
        return trim((string) preg_replace(['/\*([^*\n]+)\*/u', '/\s+/u'], ['$1', ' '], (string) $text));
    }

    /** @return list<string> rândurile unui text scris pe mai multe rânduri (de pildă punctele unei etape) */
    public static function lines(?string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R+/u', (string) $text) ?: [])));
    }
}
