<?php

declare(strict_types=1);

namespace App\Site;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/**
 * Versiunea Markdown a unei pagini publice, pentru agenții AI: conținutul
 * din <main>, fără meniu, subsol, formulare și decor. Se face din HTML-ul
 * paginii, deci spune exact ce vede un vizitator (aceleași texte, aceleași
 * linkuri, aceleași date).
 */
final class Markdown
{
    /** Ce nu are sens într-un text: navigare, formulare, butoane, scripturi, decor. */
    private const array SKIPPED = ['nav', 'form', 'button', 'script', 'style', 'svg', 'video', 'select', 'input', 'textarea', 'label', 'noscript', 'iframe', 'template'];

    private const array HEADINGS = ['h1' => '#', 'h2' => '##', 'h3' => '###', 'h4' => '####', 'h5' => '#####', 'h6' => '######'];

    public function __construct(private readonly string $base) {}

    /** Markdownul paginii al cărei HTML complet este dat; adresa ei servește la linkurile relative. */
    public static function fromPage(string $html, string $url): string
    {
        $document = new DOMDocument;

        // „<?xml encoding” face ca DOMDocument să citească textul ca UTF-8.
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);

        $main = $document->getElementsByTagName('main')->item(0) ?? $document->getElementsByTagName('body')->item(0);

        if (! $main instanceof DOMElement) {
            return '';
        }

        $markdown = (new self($url))->block($main);

        // Rânduri goale la rând, spații la capăt de rând.
        $markdown = preg_replace(['/[ \t]+\n/', '/\n{3,}/'], ["\n", "\n\n"], $markdown) ?? $markdown;

        return trim($markdown)."\n";
    }

    /** Un element care ține alte blocuri: fiecare copil, pe rândurile lui. */
    private function block(DOMNode $node): string
    {
        $output = '';

        foreach ($node->childNodes as $child) {
            $output .= $this->node($child);
        }

        return $output;
    }

    private function node(DOMNode $node): string
    {
        if ($node instanceof DOMText) {
            $text = $this->squish($node->nodeValue ?? '');

            return $text === '' ? '' : $text."\n\n";
        }

        if (! $node instanceof DOMElement || $this->hidden($node)) {
            return '';
        }

        $tag = strtolower($node->tagName);

        return match (true) {
            in_array($tag, self::SKIPPED, true) => '',
            isset(self::HEADINGS[$tag]) => ($text = $this->inline($node)) === '' ? '' : self::HEADINGS[$tag].' '.$text."\n\n",
            $tag === 'p', $tag === 'address' && ! $this->hasBlocks($node) => ($text = $this->inline($node)) === '' ? '' : $text."\n\n",
            $tag === 'ul', $tag === 'ol' => $this->list($node, $tag === 'ol'),
            $tag === 'blockquote' => $this->quote($node),
            $tag === 'table' => $this->table($node),
            $tag === 'dl' => $this->definitions($node),
            $tag === 'details' => $this->details($node),
            $tag === 'hr' => "---\n\n",
            $tag === 'img' => ($image = $this->image($node)) === '' ? '' : $image."\n\n",
            $tag === 'a' => ($link = $this->link($node)) === '' ? '' : $link."\n\n",
            $tag === 'time', $tag === 'span', $tag === 'strong', $tag === 'em', $tag === 'b', $tag === 'i' => ($text = $this->inline($node)) === '' ? '' : $text."\n\n",
            $this->hasBlocks($node) => $this->block($node),
            default => ($text = $this->inline($node)) === '' ? '' : $text."\n\n",
        };
    }

    /** Textul dintr-un element, pe un singur rând, cu linkurile și accentele păstrate. */
    private function inline(DOMNode $node): string
    {
        $output = '';

        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMText) {
                $output .= preg_replace('/\s+/u', ' ', $child->nodeValue ?? '');

                continue;
            }

            if (! $child instanceof DOMElement || $this->hidden($child)) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::SKIPPED, true)) {
                continue;
            }

            $output .= match ($tag) {
                'br' => "  \n",
                'strong', 'b' => ($text = trim($this->inline($child))) === '' ? '' : '**'.$text.'**',
                'em', 'i' => ($text = trim($this->inline($child))) === '' ? '' : '*'.$text.'*',
                'a' => $this->link($child),
                'img' => $this->image($child),
                'code' => '`'.trim($child->textContent).'`',
                default => $this->separated($child),
            };
        }

        return trim(preg_replace('/ {2,}(?!\n)/', ' ', $output) ?? $output);
    }

    /** Un element dintr-un rând: copiii lui bloc (într-un card, de pildă) se despart prin spații. */
    private function separated(DOMElement $node): string
    {
        $text = $this->inline($node);

        return $text === '' ? '' : ' '.$text.' ';
    }

    private function link(DOMElement $node): string
    {
        $text = $this->squish($this->inline($node));
        $href = trim($node->getAttribute('href'));

        if ($text === '') {
            $text = trim($node->getAttribute('aria-label'));
        }

        if ($text === '' || $href === '' || str_starts_with($href, '#') || str_starts_with($href, 'javascript:')) {
            return $text;
        }

        // Fără imagini în textul unui link (cardurile): rămâne doar textul.
        $text = trim(preg_replace('/!\[[^\]]*\]\([^)]*\)/', '', $text) ?? $text) ?: $text;

        return '['.$text.']('.$this->absolute($href).')';
    }

    private function image(DOMElement $node): string
    {
        $alt = trim($node->getAttribute('alt'));
        $src = trim($node->getAttribute('src'));

        // Imaginile fără text alternativ sunt decor.
        return $alt === '' || $src === '' ? '' : '!['.$alt.']('.$this->absolute($src).')';
    }

    private function list(DOMElement $node, bool $ordered, int $depth = 0): string
    {
        $output = '';
        $number = 0;

        foreach ($node->childNodes as $item) {
            if (! $item instanceof DOMElement || strtolower($item->tagName) !== 'li' || $this->hidden($item)) {
                continue;
            }

            $nested = '';
            $inline = clone $item;

            foreach (iterator_to_array($inline->childNodes) as $child) {
                if ($child instanceof DOMElement && in_array(strtolower($child->tagName), ['ul', 'ol'], true)) {
                    $inline->removeChild($child);
                }
            }

            foreach ($item->childNodes as $child) {
                if ($child instanceof DOMElement && in_array(strtolower($child->tagName), ['ul', 'ol'], true)) {
                    $nested .= $this->list($child, strtolower($child->tagName) === 'ol', $depth + 1);
                }
            }

            $text = $this->squish(str_replace("\n", ' ', $this->hasBlocks($inline) ? $this->flat($inline) : $this->inline($inline)));

            if ($text === '' && $nested === '') {
                continue;
            }

            $output .= str_repeat('  ', $depth).($ordered ? (++$number).'. ' : '- ').$text."\n".$nested;
        }

        return $output === '' ? '' : $output.($depth === 0 ? "\n" : '');
    }

    /** Un element cu blocuri înăuntru (un card), adus pe un singur rând. */
    private function flat(DOMNode $node): string
    {
        return $this->squish(preg_replace('/\s*\n+\s*/', ' — ', trim($this->block($node))) ?? '');
    }

    private function quote(DOMElement $node): string
    {
        $text = trim($this->hasBlocks($node) ? $this->block($node) : $this->inline($node));

        return $text === '' ? '' : '> '.str_replace("\n", "\n> ", $text)."\n\n";
    }

    private function table(DOMElement $node): string
    {
        $rows = [];

        foreach ($node->getElementsByTagName('tr') as $row) {
            $cells = [];

            foreach ($row->childNodes as $cell) {
                if ($cell instanceof DOMElement && in_array(strtolower($cell->tagName), ['th', 'td'], true)) {
                    $cells[] = str_replace(['|', "\n"], ['\\|', ' '], $this->inline($cell));
                }
            }

            if ($cells !== []) {
                $rows[] = $cells;
            }
        }

        if ($rows === []) {
            return '';
        }

        $columns = max(array_map('count', $rows));
        $line = static fn (array $cells): string => '| '.implode(' | ', array_pad($cells, $columns, '')).' |';

        return $line($rows[0])."\n".'|'.str_repeat(' --- |', $columns)."\n".implode("\n", array_map($line, array_slice($rows, 1)))."\n\n";
    }

    /** Liste de definiții (fișa unui vin): „**Termen**: valoare”. */
    private function definitions(DOMElement $node): string
    {
        $output = '';

        foreach ($node->getElementsByTagName('dt') as $term) {
            $name = $this->inline($term);
            $value = '';

            for ($sibling = $term->nextSibling; $sibling !== null; $sibling = $sibling->nextSibling) {
                if ($sibling instanceof DOMElement) {
                    if (strtolower($sibling->tagName) === 'dd') {
                        $value = $this->inline($sibling);
                    }

                    break;
                }
            }

            if ($name !== '' && $value !== '') {
                $output .= '**'.$name.'**: '.$value."\n\n";
            }
        }

        return $output;
    }

    /** Întrebările frecvente: întrebarea ca titlu, răspunsul dedesubt. */
    private function details(DOMElement $node): string
    {
        $summary = $node->getElementsByTagName('summary')->item(0);
        $question = $summary ? $this->inline($summary) : '';
        $answer = '';

        foreach ($node->childNodes as $child) {
            if ($child !== $summary) {
                $answer .= $this->node($child);
            }
        }

        return $question === '' ? $answer : '### '.$question."\n\n".$answer;
    }

    private function hasBlocks(DOMNode $node): bool
    {
        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMElement && in_array(strtolower($child->tagName), [
                'p', 'div', 'section', 'article', 'header', 'footer', 'ul', 'ol', 'dl', 'table', 'blockquote', 'figure', 'details', 'address', 'picture',
                'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
            ], true)) {
                return true;
            }
        }

        return false;
    }

    private function hidden(DOMElement $node): bool
    {
        // Textul doar pentru cititoarele de ecran (sr-only) rămâne: el este textul accesibil al locului
        // (de pildă titlul primei pagini, ale cărui litere mari sunt aria-hidden).
        return $node->getAttribute('aria-hidden') === 'true'
            || $node->hasAttribute('hidden')
            || $node->hasAttribute('data-md-skip');
    }

    private function absolute(string $url): string
    {
        if (preg_match('#^(https?:)?//#i', $url) === 1 || preg_match('#^(mailto|tel):#i', $url) === 1) {
            return $url;
        }

        $origin = preg_replace('#^(https?://[^/]+).*$#i', '$1', $this->base) ?? '';

        return str_starts_with($url, '/') ? $origin.$url : rtrim($this->base, '/').'/'.$url;
    }

    private function squish(string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }
}
