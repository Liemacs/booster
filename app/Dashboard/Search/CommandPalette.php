<?php

namespace App\Dashboard\Search;

use App\Dashboard\Navigation\NavigationItem;
use App\Dashboard\Navigation\NavigationRegistry;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Livewire\Attributes\Renderless;
use Livewire\Component;

/**
 * The command palette (⌘K / Ctrl K, "/", or the header's search): go to a
 * page, run an action, open something found on the server. The pages
 * and actions are sent with the page and filtered in the browser as you
 * type (resources/js/overlays/command-palette.js); search() asks the
 * SearchProviders once two letters are typed.
 *
 * Pages come from the navigation registry; actions and search providers
 * from config('dashboard.command_palette').
 *
 * <livewire:dashboard.command-palette />   (layouts/app draws it)
 */
class CommandPalette extends Component
{
    /** @return list<array{label: string, results: list<array<string, string|int|null>>}> */
    #[Renderless]
    public function search(string $query): array
    {
        return GlobalSearch::fromConfig()->search(Str::limit($query, 100, ''));
    }

    /** @return list<array<string, mixed>> every page that leads somewhere, with where it sits */
    private function pages(): array
    {
        $pages = [];
        $walk = function (array $items, ?string $hint, ?string $icon) use (&$walk, &$pages) {
            foreach ($items as $item) {
                /** @var NavigationItem $item */
                if ($item->isLink()) {
                    $pages[] = [
                        'key' => 'page:'.$item->key,
                        'label' => $item->label,
                        'hint' => $hint,
                        'href' => $item->href,
                        'icon' => $item->icon ?? $icon,
                        'external' => $item->external,
                        'keywords' => implode(' ', array_filter([...$item->keywords, $item->description])),
                    ];
                }
                $walk($item->children, $item->label, $item->icon ?? $icon);
            }
        };

        foreach (app(NavigationRegistry::class)->groups() as $group) {
            $walk($group->items, $group->label, null);
        }

        return $pages;
    }

    /** @return list<array<string, mixed>> the configured actions the user may run */
    private function actions(): array
    {
        $actions = [];
        foreach (config('dashboard.command_palette.actions', []) as $index => $action) {
            if (isset($action['feature']) && ! config('dashboard.features.'.$action['feature'])) {
                continue;
            }
            if (isset($action['can'])) {
                $arguments = (array) $action['can'];
                if (! Gate::allows(array_shift($arguments), $arguments)) {
                    continue;
                }
            }

            $href = match (true) {
                isset($action['route']) => Route::has(((array) $action['route'])[0]) ? route(...(array) $action['route']) : false,
                isset($action['url']) => url($action['url']),
                default => null,
            };
            if ($href === false || ($href === null && empty($action['run']))) {
                continue; // a page that does not exist yet, or nothing to do
            }

            $actions[] = [
                'key' => 'action:'.($action['key'] ?? $index),
                'label' => __($action['label']),
                'href' => $href,
                'run' => $action['run'] ?? null,
                'icon' => $action['icon'] ?? null,
                'shortcut' => $action['shortcut'] ?? null,
                'keywords' => implode(' ', array_map(fn ($word) => __($word), (array) ($action['keywords'] ?? []))),
            ];
        }

        return $actions;
    }

    public function render()
    {
        return view('livewire.dashboard.command-palette', [
            'pages' => $this->pages(),
            'actions' => $this->actions(),
            'searches' => config('dashboard.command_palette.search', []) !== [],
        ]);
    }
}
