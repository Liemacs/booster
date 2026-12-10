<?php

namespace App\Dashboard\Navigation;

/**
 * A titled block of the navigation ("Manage", "Settings"). The first
 * group usually has no label: the top-level items.
 */
final class NavigationGroup
{
    /** @param  list<NavigationItem>  $items */
    public function __construct(
        public readonly string $key,
        public readonly ?string $label,
        public readonly array $items,
    ) {}

    /** Items shown in menus. */
    public function visibleItems(): array
    {
        return array_values(array_filter($this->items, fn (NavigationItem $item) => ! $item->hidden));
    }

    /** Whether the page is in this group. */
    public function isOpen(): bool
    {
        foreach ($this->items as $item) {
            if ($item->current || $item->open) {
                return true;
            }
        }

        return false;
    }
}
