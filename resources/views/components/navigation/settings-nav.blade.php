{{--
    Settings nav — the pages of a section (the children of a navigation
    item: Settings by default), as a column beside the content on wide
    screens and a row that scrolls sideways on narrow ones.

    <x-navigation.settings-nav />
    <x-navigation.settings-nav item="account" />

    Props: item (the key of the navigation item whose pages it lists).
--}}
@props([
    'item' => 'settings',
])

@php
    $parent = app(\App\Dashboard\Navigation\NavigationRegistry::class)->find($item);
@endphp

@if ($parent)
    <nav aria-label="{{ $parent->label }}" {{ $attributes->class('min-w-0') }}>
        <ul role="list" x-data="settingsNav" class="scrollbar-none -mx-1 flex gap-1 overflow-x-auto px-1 py-0.5 @3xl/main:sticky @3xl/main:top-20 @3xl/main:mx-0 @3xl/main:flex-col @3xl/main:overflow-visible @3xl/main:px-0">
            @foreach ($parent->visibleChildren() as $link)
                <li class="shrink-0">
                    @if ($link->isLink())
                        <a href="{{ $link->href }}" {{ \App\Dashboard\Support\Navigate::attributes($link->href) }}
                           @if ($link->current) aria-current="page" data-current @endif
                           class="flex items-center gap-2.5 whitespace-nowrap rounded-md px-3 py-2 text-muted-foreground transition-colors duration-fast hover:bg-subtle hover:text-foreground focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring data-current:bg-subtle data-current:font-medium data-current:text-foreground">
                            @if ($link->icon)
                                <x-ui.icon :name="$link->icon" size="sm" />
                            @endif
                            {{ $link->label }}
                        </a>
                    @else
                        <span aria-disabled="true" class="flex items-center gap-2.5 whitespace-nowrap rounded-md px-3 py-2 text-muted-foreground/70">
                            @if ($link->icon)
                                <x-ui.icon :name="$link->icon" size="sm" />
                            @endif
                            {{ $link->label }}
                            @if ($link->soon)
                                <span class="text-xs">{{ __('dashboard.navigation.soon') }}</span>
                            @endif
                        </span>
                    @endif
                </li>
            @endforeach
        </ul>
    </nav>
@endif
