{{--
    Breadcrumbs — where the page sits. The last item is the current page.
    A long path folds its middle into a "…" menu; on phones only a link
    back to the parent shows.

    <x-navigation.breadcrumbs :items="[
        ['label' => 'Dashboard', 'href' => route('dashboard')],
        ['label' => 'Users', 'href' => route('users.index')],
        ['label' => 'Ana Popescu'],
    ]" />

    Without items it shows where the page sits in the navigation registry
    (the header does this on every page).

    Props: items (label + href, or label => href), max (items shown before
    folding, default 4), label (accessible name, default "Breadcrumb").
--}}
@props([
    'items' => null,
    'max' => 4,
    'label' => null,
])

@php
    $items ??= app(\App\Dashboard\Navigation\NavigationRegistry::class)->breadcrumbs();
    $items = collect($items)->map(fn ($item, $key) => is_array($item) ? $item : ['label' => $key, 'href' => $item])->values()->all();
    $count = count($items);
    $max = max(3, (int) $max);
    $folded = $count > $max ? array_slice($items, 1, $count - ($max - 1)) : [];
    $shown = $folded ? [$items[0], null, ...array_slice($items, $count - ($max - 2))] : $items;
    $parent = $count > 1 ? $items[$count - 2] : null;
@endphp

@if ($count)
    <nav aria-label="{{ $label ?? __('dashboard.navigation.breadcrumb') }}" {{ $attributes->class('min-w-0 text-sm') }}>
        @if ($parent && ($parent['href'] ?? null))
            <a href="{{ $parent['href'] }}" {{ \App\Dashboard\Support\Navigate::attributes($parent['href']) }} class="inline-flex items-center gap-1 py-0.5 text-muted-foreground transition-colors hover:text-foreground sm:hidden">
                <x-ui.icon name="chevron-left" size="sm" />
                <span class="sr-only">{{ __('dashboard.navigation.back_to', ['page' => $parent['label']]) }}</span>
                <span aria-hidden="true">{{ $parent['label'] }}</span>
            </a>
        @endif

        <ol @class(['min-w-0 flex-wrap items-center gap-1.5 text-muted-foreground', 'hidden sm:flex' => $parent && ($parent['href'] ?? null), 'flex' => ! ($parent && ($parent['href'] ?? null))])>
            @foreach ($shown as $item)
                <li class="flex min-w-0 items-center gap-1.5">
                    @unless ($loop->first)
                        <x-ui.icon name="chevron-right" size="xs" class="shrink-0 text-muted-foreground/70" />
                    @endunless

                    @if ($item === null)
                        <x-overlays.dropdown :label="__('dashboard.navigation.show_path')" icon="more-horizontal" icon-only size="xs" variant="ghost">
                            @foreach ($folded as $hidden)
                                <x-overlays.dropdown.item :href="$hidden['href'] ?? null">{{ $hidden['label'] }}</x-overlays.dropdown.item>
                            @endforeach
                        </x-overlays.dropdown>
                    @elseif ($loop->last)
                        <span aria-current="page" class="truncate font-medium text-foreground">{{ $item['label'] }}</span>
                    @elseif ($item['href'] ?? null)
                        <a href="{{ $item['href'] }}" {{ \App\Dashboard\Support\Navigate::attributes($item['href']) }} class="truncate rounded-xs py-0.5 transition-colors hover:text-foreground">{{ $item['label'] }}</a>
                    @else
                        <span class="truncate">{{ $item['label'] }}</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>
@endif
