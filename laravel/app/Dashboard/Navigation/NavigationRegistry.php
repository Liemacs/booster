<?php

namespace App\Dashboard\Navigation;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * The navigation, in one place: config('dashboard.navigation') resolved
 * for the current request. The sidebar, the breadcrumbs, the page header
 * and the command palette all read it — a page added here appears in each.
 *
 *   app(NavigationRegistry::class)->menu()          groups for the sidebar
 *   app(NavigationRegistry::class)->current()       the item of this page
 *   app(NavigationRegistry::class)->breadcrumbs(['Ana Popescu'])
 *
 * Items (config/dashboard.php documents every key):
 *   label, description, icon      translated when they are translation keys
 *   route | url                    'users.index', ['reports.show', ['report' => 'sales']], '/help'
 *   active                         route / URL patterns that make it current;
 *                                  default: users.index → users.*, settings → settings.*
 *   children                       nested items (one level is what the sidebar draws)
 *   badge, can, feature            see NavigationBadge; a Gate ability; a dashboard.features flag
 *   hidden, soon, disabled         only in breadcrumbs / palette; shown unlinked; greyed
 *   external, home, keywords, key
 *
 * An item whose route does not exist yet is shown as "soon" instead of
 * breaking the page. The most specific match is current: users.create
 * beats users.*, the page's own URL beats both.
 */
final class NavigationRegistry
{
    /** @var list<NavigationGroup>|null */
    private ?array $groups = null;

    /** @var list<NavigationItem> root → current */
    private array $trail = [];

    /** @param  list<array<string, mixed>>  $config */
    public function __construct(
        private readonly array $config,
        private readonly Request $request,
    ) {}

    public static function fromConfig(Request $request): self
    {
        return new self(config('dashboard.navigation', []), self::pageRequest($request));
    }

    /**
     * During a Livewire update the request is Livewire's own: the page is
     * the one the component was rendered on.
     */
    private static function pageRequest(Request $request): Request
    {
        if (! class_exists(Livewire::class) || ! Livewire::isLivewireRequest()) {
            return $request;
        }

        $page = Request::create(Livewire::originalUrl());
        try {
            $route = Route::getRoutes()->match($page);
            $page->setRouteResolver(fn () => $route);
        } catch (HttpException) {
            // Not a known page: nothing is current.
        }

        return $page;
    }

    /** @return list<NavigationGroup> every group the user may see, hidden items included */
    public function groups(): array
    {
        if ($this->groups === null) {
            $this->groups = $this->build();
            $this->markCurrent();
        }

        return $this->groups;
    }

    /** @return list<NavigationGroup> groups for menus: hidden items and emptied groups left out */
    public function menu(): array
    {
        $menu = [];
        foreach ($this->groups() as $group) {
            if ($items = $group->visibleItems()) {
                $menu[] = new NavigationGroup($group->key, $group->label, $items);
            }
        }

        return $menu;
    }

    /** @return list<NavigationItem> every item, depth first */
    public function items(): array
    {
        $flat = [];
        $walk = function (array $items) use (&$walk, &$flat) {
            foreach ($items as $item) {
                $flat[] = $item;
                $walk($item->children);
            }
        };
        foreach ($this->groups() as $group) {
            $walk($group->items);
        }

        return $flat;
    }

    /** @return list<NavigationItem> items that lead somewhere (for the command palette) */
    public function links(): array
    {
        return array_values(array_filter($this->items(), fn (NavigationItem $item) => $item->isLink()));
    }

    public function find(string $key): ?NavigationItem
    {
        foreach ($this->items() as $item) {
            if ($item->key === $key) {
                return $item;
            }
        }

        return null;
    }

    public function current(): ?NavigationItem
    {
        $this->groups();

        return $this->trail === [] ? null : end($this->trail);
    }

    /** @return list<NavigationItem> from the top-level item to the current one */
    public function trail(): array
    {
        $this->groups();

        return $this->trail;
    }

    public function home(): ?NavigationItem
    {
        foreach ($this->items() as $item) {
            if ($item->home) {
                return $item;
            }
        }

        return null;
    }

    /**
     * Breadcrumbs for <x-navigation.breadcrumbs>: home, the trail, then
     * what the page adds below its item (['Ana Popescu'] or ['Edit' => $url]).
     *
     * @return list<array{label: string, href: ?string}>
     */
    public function breadcrumbs(array $extra = []): array
    {
        $trail = $this->trail();
        $home = $this->home();
        $items = $home !== null && ($trail[0] ?? null) !== $home ? [$home, ...$trail] : $trail;

        $crumbs = array_map(fn (NavigationItem $item) => [
            'label' => $item->label,
            'href' => $item->isLink() ? $item->href : null,
        ], $items);

        foreach ($extra as $key => $value) {
            $crumbs[] = is_int($key) ? ['label' => (string) $value, 'href' => null] : ['label' => (string) $key, 'href' => $value];
        }

        return $crumbs;
    }

    /** @return list<NavigationGroup> */
    private function build(): array
    {
        $groups = [];
        foreach ($this->config as $index => $group) {
            if (! $this->permitted($group)) {
                continue;
            }

            $label = isset($group['label']) ? __($group['label']) : null;
            $key = $group['key'] ?? (isset($group['label']) ? Str::slug(Str::afterLast($group['label'], '.')) : "group-$index");
            $items = $this->buildItems($group['items'] ?? [], $label);

            if ($items !== []) {
                $groups[] = new NavigationGroup($key, $label, $items);
            }
        }

        return $groups;
    }

    /** @return list<NavigationItem> */
    private function buildItems(array $items, ?string $group): array
    {
        $built = [];
        foreach ($items as $item) {
            if (! $this->permitted($item)) {
                continue;
            }

            $children = $this->buildItems($item['children'] ?? [], $group);
            [$href, $missing] = $this->link($item);

            // A parent that only gathers others goes when none of them is left.
            if (($item['children'] ?? []) !== [] && $children === [] && $href === null && ! $missing) {
                continue;
            }

            $built[] = new NavigationItem(
                key: $item['key'] ?? $this->keyFor($item),
                label: __($item['label']),
                href: $href,
                icon: $item['icon'] ?? null,
                description: isset($item['description']) ? __($item['description']) : null,
                patterns: $this->patterns($item),
                keywords: $this->keywords((array) ($item['keywords'] ?? [])),
                children: $children,
                hidden: (bool) ($item['hidden'] ?? false),
                soon: $missing || (bool) ($item['soon'] ?? false),
                disabled: (bool) ($item['disabled'] ?? false),
                external: (bool) ($item['external'] ?? false),
                home: (bool) ($item['home'] ?? false),
                group: $group,
                badgeSource: $item['badge'] ?? null,
            );
        }

        return $built;
    }

    private function permitted(array $entry): bool
    {
        if (isset($entry['feature']) && ! config('dashboard.features.'.$entry['feature'])) {
            return false;
        }

        if (isset($entry['can'])) {
            $arguments = (array) $entry['can'];

            return Gate::allows(array_shift($arguments), $arguments);
        }

        return true;
    }

    /** @return array{0: ?string, 1: bool} the href, and whether its route is missing */
    private function link(array $item): array
    {
        if (isset($item['url'])) {
            return [url($item['url']), false];
        }

        if (! isset($item['route'])) {
            return [null, false];
        }

        [$name, $parameters] = $this->route($item);

        return Route::has($name) ? [route($name, $parameters), false] : [null, true];
    }

    /** @return array{0: string, 1: array} */
    private function route(array $item): array
    {
        return is_array($item['route']) ? [$item['route'][0], $item['route'][1] ?? []] : [$item['route'], []];
    }

    /** @return list<string> */
    private function patterns(array $item): array
    {
        if (isset($item['active'])) {
            return array_values((array) $item['active']);
        }

        if (isset($item['route'])) {
            $name = $this->route($item)[0];

            return [str_ends_with($name, '.index') ? Str::beforeLast($name, '.index').'.*' : $name.'.*'];
        }

        if (isset($item['url']) && ! ($item['external'] ?? false)) {
            $path = trim((string) parse_url($item['url'], PHP_URL_PATH), '/');

            return $path === '' ? [] : ["/$path/*"];
        }

        return [];
    }

    /** Words or translation keys; a translation may hold several, separated by commas. */
    private function keywords(array $keywords): array
    {
        $words = [];
        foreach ($keywords as $keyword) {
            foreach (explode(',', __($keyword)) as $word) {
                if (($word = trim($word)) !== '') {
                    $words[] = $word;
                }
            }
        }

        return $words;
    }

    private function keyFor(array $item): string
    {
        if (isset($item['route'])) {
            [$name, $parameters] = $this->route($item);

            return implode('-', [$name, ...array_map('strval', $parameters)]);
        }

        if (isset($item['url'])) {
            // https://status.example.com → status-example-com, /help/faq → help-faq
            return Str::slug(str_replace(['.', '/'], ' ', preg_replace('#^[a-z]+://#i', '', $item['url'])));
        }

        return Str::slug(Str::afterLast($item['label'], '.'));
    }

    /**
     * How well an item matches the page: its own URL wins, then the
     * longest matching pattern. 0 = no match.
     */
    private function score(NavigationItem $item): int
    {
        if ($item->href !== null && ! $item->external && $this->isThePage($item->href)) {
            return PHP_INT_MAX;
        }

        $best = 0;
        foreach ($item->patterns as $pattern) {
            $matches = str_starts_with($pattern, '/')
                ? $this->request->is(ltrim($pattern, '/'))
                : $this->request->routeIs($pattern);

            if ($matches) {
                $best = max($best, strlen(rtrim($pattern, '.*/')) + 1);
            }
        }

        return $best;
    }

    private function isThePage(string $href): bool
    {
        return trim((string) parse_url($href, PHP_URL_PATH), '/') === trim($this->request->path(), '/');
    }

    private function markCurrent(): void
    {
        $best = null;
        $bestScore = 0;
        $bestPath = [];

        $walk = function (array $items, array $path) use (&$walk, &$best, &$bestScore, &$bestPath) {
            foreach ($items as $item) {
                $score = $this->score($item);
                if ($score > $bestScore) {
                    [$best, $bestScore, $bestPath] = [$item, $score, $path];
                }
                $walk($item->children, [...$path, $item]);
            }
        };
        foreach ($this->groups as $group) {
            $walk($group->items, []);
        }

        if ($best === null) {
            return;
        }

        $best->current = true;
        $best->exact = $bestScore === PHP_INT_MAX;
        foreach ($bestPath as $ancestor) {
            $ancestor->open = true;
        }
        $this->trail = [...$bestPath, $best];
    }
}
