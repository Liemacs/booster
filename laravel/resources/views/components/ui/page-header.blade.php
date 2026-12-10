{{--
    Page header — the one h1 of a page, its description and page actions.

    <x-ui.page-header title="Users" description="Who can access the dashboard.">
        <x-slot:actions>
            <x-ui.button variant="outline" icon="download">Export</x-ui.button>
            <x-ui.button icon="plus">New user</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.page-header title="Alex Morgan" back="/users" :back-label="__('Users')">
        <x-slot:meta><x-ui.badge tone="success">Active</x-ui.badge></x-slot:meta>
    </x-ui.page-header>

    <x-ui.page-header />       title and description of the page's item in the navigation registry

    Props: title, description, back (URL of the parent page), back-label.
    Without a title, the registry's item for this page gives both (only
    for the page itself — a page below it, such as users/42, names itself).
    Slots: actions (right side; wraps under the title on small screens),
           meta (next to the title: badges, status), breadcrumbs (above),
           leading (before the title and description: an avatar, an icon).

    <x-ui.page-header title="Ana Popescu" description="Product designer">
        <x-slot:leading><x-ui.avatar name="Ana Popescu" size="xl" /></x-slot:leading>
    </x-ui.page-header>
--}}
@props([
    'title' => null,
    'description' => null,
    'back' => null,
    'backLabel' => null,
])

@php
    if ($title === null) {
        $page = app(\App\Dashboard\Navigation\NavigationRegistry::class)->current();
        $page = $page?->exact ? $page : null;
        $title = $page?->label ?? '';
        $description ??= $page?->description;
    }
@endphp

<header {{ $attributes->class('flex flex-col gap-4 pb-6 sm:flex-row sm:items-end sm:justify-between') }}>
    <div class="min-w-0 space-y-1.5">
        @isset($breadcrumbs)
            <div class="mb-2">{{ $breadcrumbs }}</div>
        @elseif ($back)
            <a href="{{ $back }}" {{ \App\Dashboard\Support\Navigate::attributes($back) }}
               class="-ms-1 mb-1 inline-flex items-center gap-1 rounded-sm px-1 py-0.5 text-muted-foreground transition-colors hover:text-foreground">
                <x-ui.icon name="chevron-left" size="sm" />
                {{ $backLabel ?? __('dashboard.layout.back') }}
            </a>
        @endisset

        <div class="flex min-w-0 items-center gap-4">
            @isset($leading)
                <div class="shrink-0">{{ $leading }}</div>
            @endisset
            <div class="min-w-0 space-y-1.5">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                    <x-ui.heading level="1" size="xl" class="min-w-0 break-words">{{ $title }}</x-ui.heading>
                    @isset($meta)
                        <div class="flex items-center gap-2">{{ $meta }}</div>
                    @endisset
                </div>

                @if ($description)
                    <p class="max-w-2xl text-muted-foreground">{{ $description }}</p>
                @endif
            </div>
        </div>
    </div>

    @isset($actions)
        <div class="flex shrink-0 flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</header>
