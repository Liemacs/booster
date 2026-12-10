<?php

namespace App\Dashboard\Support;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

/**
 * Connects the button passed in a `trigger` slot (dropdown, popover) to its
 * Alpine component: the binding is written into the button's opening tag,
 * so the ARIA state (aria-expanded, aria-controls) lives on the button
 * itself and survives Livewire morphs — the author only writes the button.
 *
 *   Trigger::bind('<button class="…">Options</button>')
 *   → <button x-bind="trigger" class="…">Options</button>
 */
final class Trigger
{
    /** The first <button> or <a> gets the binding; null when there is none. */
    public static function bind(Htmlable|string $html, string $binding = 'x-bind="trigger"'): ?HtmlString
    {
        $html = $html instanceof Htmlable ? $html->toHtml() : $html;

        $bound = preg_replace('/<(button|a)(?=[\s>])/i', '<$1 '.$binding, $html, 1, $count);

        return $count === 1 ? new HtmlString($bound) : null;
    }
}
