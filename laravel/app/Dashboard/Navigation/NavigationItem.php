<?php

namespace App\Dashboard\Navigation;

/**
 * One entry of the navigation, as the registry resolved it for this
 * request: translated, permitted, with its link and its state.
 *
 * State (set by the registry):
 *   current  this item is where the page is (the most specific match)
 *   exact    …and the page is the item itself, not a page below it
 *            (users.index, not users.show) — aria-current="page"
 *   open     an item below it is current (its section stays expanded)
 *
 * `soon` items are shown but not linked: their route does not exist yet,
 * or the config says so ('soon' => true).
 */
final class NavigationItem
{
    public bool $current = false;

    public bool $exact = false;

    public bool $open = false;

    private bool $badgeResolved = false;

    private ?NavigationBadge $resolvedBadge = null;

    /**
     * @param  list<string>  $patterns  route name patterns (users.*) and URL patterns (/reports/*) that make it current
     * @param  list<string>  $keywords  extra words the command palette matches
     * @param  list<NavigationItem>  $children
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly ?string $href = null,
        public readonly ?string $icon = null,
        public readonly ?string $description = null,
        public readonly array $patterns = [],
        public readonly array $keywords = [],
        public readonly array $children = [],
        public readonly bool $hidden = false,
        public readonly bool $soon = false,
        public readonly bool $disabled = false,
        public readonly bool $external = false,
        public readonly bool $home = false,
        public readonly ?string $group = null,
        private readonly mixed $badgeSource = null,
    ) {}

    /** Resolved once, when something shows it. */
    public function badge(): ?NavigationBadge
    {
        if (! $this->badgeResolved) {
            $this->resolvedBadge = NavigationBadge::from($this->badgeSource);
            $this->badgeResolved = true;
        }

        return $this->resolvedBadge;
    }

    public function hasChildren(): bool
    {
        return $this->children !== [];
    }

    /** Children shown in menus (hidden ones only count for breadcrumbs and the palette). */
    public function visibleChildren(): array
    {
        return array_values(array_filter($this->children, fn (self $child) => ! $child->hidden));
    }

    /** Whether it leads somewhere: a link that is not "soon" or disabled. */
    public function isLink(): bool
    {
        return $this->href !== null && ! $this->soon && ! $this->disabled;
    }

    /** aria-current: "page" on the page itself, "true" on the section a deeper page belongs to. */
    public function ariaCurrent(): ?string
    {
        return $this->current ? ($this->exact ? 'page' : 'true') : null;
    }
}
