<?php

declare(strict_types=1);

namespace App\Site;

use Illuminate\Support\HtmlString;

/**
 * Singurul loc prin care HTML ajunge neschimbat în paginile publice.
 * Textele formatate sunt curățate la salvare, în admin (EditorSchema →
 * sanitize): aici ajunge doar ce a trecut de acea curățare.
 */
final class Rich
{
    /** Textul formatat al unui câmp, gata de pus în pagină; null dacă este gol. */
    public static function html(?string $html): ?HtmlString
    {
        if ($html === null || trim(strip_tags($html, '<img>')) === '') {
            return null;
        }

        // Imaginile din text nu țin pagina în loc și nu se încarcă până nu se apropie de ecran.
        $html = preg_replace('/<img(?![^>]*\bloading=)/i', '<img loading="lazy" decoding="async"', $html);

        return new HtmlString($html);
    }

    /** Un text simplu pe mai multe rânduri → paragrafe (cu escape). */
    public static function paragraphs(?string $text): ?HtmlString
    {
        $lines = array_filter(array_map('trim', preg_split('/\R+/', (string) $text) ?: []));

        return $lines === []
            ? null
            : new HtmlString(implode('', array_map(static fn (string $line): string => '<p>'.e($line).'</p>', $lines)));
    }
}
