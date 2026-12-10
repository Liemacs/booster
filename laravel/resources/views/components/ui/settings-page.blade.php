{{--
    Settings page — the frame of one settings page: "Settings" as the page
    title, the settings nav beside the content, and the page's own name
    and description heading the content. Both come from the navigation
    registry (the current item and the one above it).

    <x-ui.settings-page>
        <x-ui.section title="Workspace">…</x-ui.section>
        <x-ui.save-bar save="save" />
    </x-ui.settings-page>

    Props: item (the navigation item whose pages the nav lists, default settings).
    Slots: actions (beside the section's heading).
--}}
@props([
    'item' => 'settings',
])

@php
    $registry = app(\App\Dashboard\Navigation\NavigationRegistry::class);
    $parent = $registry->find($item);
    $page = $registry->current();
@endphp

<x-ui.page :title="$parent?->label" :description="$parent?->description" :attributes="$attributes">
    <div class="grid gap-6 @3xl/main:grid-cols-[12rem_minmax(0,1fr)] @3xl/main:gap-10">
        <x-navigation.settings-nav :$item />

        <div class="min-w-0 max-w-3xl space-y-6">
            @if ($page && $page !== $parent)
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div class="min-w-0 space-y-1">
                        <x-ui.heading level="2" size="lg">{{ $page->label }}</x-ui.heading>
                        @if ($page->description)
                            <p class="text-muted-foreground">{{ $page->description }}</p>
                        @endif
                    </div>
                    @isset($actions)
                        <div class="flex shrink-0 items-center gap-2">{{ $actions }}</div>
                    @endisset
                </div>
            @endif

            {{ $slot }}
        </div>
    </div>
</x-ui.page>
