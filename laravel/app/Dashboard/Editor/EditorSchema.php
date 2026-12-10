<?php

namespace App\Dashboard\Editor;

use InvalidArgumentException;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * What a rich text field may contain — one list that drives both sides:
 *
 *   - the browser: which Tiptap extensions and toolbar buttons exist
 *     (toArray(), read by resources/js/editor/editor.js);
 *   - the server: which elements and attributes survive sanitize().
 *
 *   EditorSchema::preset('full')->sanitize($request->input('body'));
 *
 * Content from the browser is never trusted: whatever the editor allowed,
 * sanitize() keeps only this allowlist (links: http, https, mailto and
 * relative; images: http, https and relative; every link gets
 * rel="noopener noreferrer nofollow").
 */
final class EditorSchema
{
    public const PRESETS = [
        'basic' => ['bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList'],
        'full' => [
            'bold', 'italic', 'underline', 'code', 'link',
            'heading', 'bulletList', 'orderedList', 'blockquote', 'codeBlock', 'horizontalRule', 'image',
        ],
    ];

    /** Elements (and their attributes) each feature brings. */
    private const ELEMENTS = [
        'bold' => ['strong' => []],
        'italic' => ['em' => []],
        'underline' => ['u' => []],
        'code' => ['code' => []],
        'link' => ['a' => ['href', 'title']],
        'heading' => ['h2' => [], 'h3' => []],
        'bulletList' => ['ul' => [], 'li' => []],
        'orderedList' => ['ol' => ['start'], 'li' => []],
        'blockquote' => ['blockquote' => []],
        'codeBlock' => ['pre' => [], 'code' => []],
        'horizontalRule' => ['hr' => []],
        'image' => ['img' => ['src', 'alt', 'title']],
    ];

    /** Harmless wrappers: when not allowed, the tag goes but its text stays (a pasted <div>, an <h1> in "basic"). */
    private const UNWRAPPED = [
        'div', 'span', 'section', 'article', 'header', 'footer', 'main', 'aside', 'nav', 'address',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'b', 'i', 's', 'strike', 'del', 'ins', 'small', 'big', 'sub', 'sup',
        'mark', 'font', 'center', 'abbr', 'cite', 'q', 'kbd', 'samp', 'var', 'time', 'label', 'figure', 'figcaption',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'td', 'th', 'caption', 'dl', 'dt', 'dd', 'details', 'summary',
        'blockquote', 'pre', 'code', 'ul', 'ol', 'li', 'strong', 'em', 'u', 'a',
    ];

    /** Removed together with everything inside them. */
    private const DROPPED = [
        'script', 'style', 'iframe', 'object', 'embed', 'template', 'noscript',
        'svg', 'math', 'form', 'input', 'button', 'select', 'textarea', 'head', 'title', 'meta', 'link',
    ];

    public const MAX_LENGTH = 500_000;

    /** @param list<string> $features */
    public function __construct(public readonly array $features) {}

    public static function preset(string $name): self
    {
        return new self(self::PRESETS[$name] ?? throw new InvalidArgumentException("Unknown editor preset [$name]."));
    }

    public function has(string $feature): bool
    {
        return in_array($feature, $this->features, true);
    }

    public function without(string ...$features): self
    {
        return new self(array_values(array_diff($this->features, $features)));
    }

    /** For the browser. */
    public function toArray(): array
    {
        return ['features' => $this->features, 'headings' => [2, 3]];
    }

    /** @return array<string, list<string>> element => allowed attributes */
    public function allowedElements(): array
    {
        $elements = ['p' => [], 'br' => []];

        foreach ($this->features as $feature) {
            foreach (self::ELEMENTS[$feature] ?? [] as $element => $attributes) {
                $elements[$element] = array_values(array_unique([...($elements[$element] ?? []), ...$attributes]));
            }
        }

        return $elements;
    }

    public function sanitize(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $clean = trim($this->sanitizer()->sanitize($html));

        // An editor left empty still sends an empty paragraph.
        return preg_match('#^(<p>\s*(<br\s*/?>)?\s*</p>\s*)*$#', $clean) ? '' : $clean;
    }

    private function sanitizer(): HtmlSanitizer
    {
        $config = (new HtmlSanitizerConfig)
            ->allowLinkSchemes(['https', 'http', 'mailto'])
            ->allowRelativeLinks()
            ->allowMediaSchemes(['https', 'http'])
            ->allowRelativeMedias()
            ->withMaxInputLength(self::MAX_LENGTH);

        $allowed = $this->allowedElements();

        foreach ($allowed as $element => $attributes) {
            $config = $config->allowElement($element, $attributes);
        }

        foreach (array_diff(self::UNWRAPPED, array_keys($allowed)) as $element) {
            $config = $config->blockElement($element);
        }

        foreach (self::DROPPED as $element) {
            $config = $config->dropElement($element);
        }

        if ($this->has('link')) {
            $config = $config->forceAttribute('a', 'rel', 'noopener noreferrer nofollow');
        }

        return new HtmlSanitizer($config);
    }
}
