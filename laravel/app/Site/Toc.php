<?php

declare(strict_types=1);

namespace App\Site;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Textul unui articol, cu cuprinsul lui: fiecare titlu H2 primește un id și
 * o intrare în cuprins (fără numărul din față: „1. Intenția…" → „Intenția…").
 */
final readonly class Toc
{
    /** @param list<array{id: string, label: string}> $items */
    private function __construct(public ?HtmlString $html, public array $items) {}

    public static function of(?string $html): self
    {
        $items = [];

        $body = preg_replace_callback('#<h2>(.*?)</h2>#su', static function (array $match) use (&$items): string {
            $label = trim((string) preg_replace('/^\d+[.)]\s*/u', '', html_entity_decode(strip_tags($match[1]), ENT_QUOTES | ENT_HTML5)));
            $id = Str::slug($label) ?: 'sectiunea-'.(count($items) + 1);
            $items[] = ['id' => $id, 'label' => $label];

            return '<h2 id="'.e($id).'">'.$match[1].'</h2>';
        }, (string) $html);

        return new self(Rich::html($body), $items);
    }
}
