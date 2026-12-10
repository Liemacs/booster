{{--
    Header — the bar above every page (layouts/app draws it): where the
    page sits, the search that opens the command palette, the
    notifications (<livewire:dashboard.notifications-menu>) and actions.
    Sticky; a hairline appears once the page scrolls under it.

    Breadcrumbs come from the navigation registry; a page adds what lies
    below its item, or turns them off, through the layout:
        <x-layouts::app :breadcrumbs="['Ana Popescu']">
        <x-layouts::app :breadcrumbs="['Ana Popescu' => route('users.show', 7), 'Edit']">
        <x-layouts::app :breadcrumbs="false">
    Actions: <x-slot:actions> on the layout (right side of the header).
    A page replaces the whole bar with <x-slot:header> (empty for none).
    Phones: a menu button opens the sidebar drawer (menu=false without a
    sidebar), the search is an icon, the account menu an avatar.

    <x-navigation.header :breadcrumbs="[]" />
--}}
@props([
    'breadcrumbs' => [],
    'actions' => null,
    'menu' => true,
])

@php
    $crumbs = $breadcrumbs === false ? [] : app(\App\Dashboard\Navigation\NavigationRegistry::class)->breadcrumbs((array) $breadcrumbs);
    $search = config('dashboard.features.command_palette');
@endphp

<header x-data="appHeader" x-bind:data-scrolled="scrolledAttr"
        {{ $attributes->class('sticky top-0 z-(--z-sticky) flex h-14 shrink-0 items-center gap-1 border-b border-transparent bg-background/85 px-4 backdrop-blur-md transition-[border-color] duration-fast supports-[backdrop-filter]:bg-background/70 data-scrolled:border-border sm:gap-3 sm:px-6') }}>
    {{-- Phones: the sidebar is a drawer, opened from here. --}}
    @if ($menu)
        <button type="button" x-on:click="openMenu" x-bind:aria-expanded="menuExpanded" aria-expanded="false" aria-controls="dashboard-sidebar"
                aria-label="{{ __('dashboard.navigation.open_menu') }}"
                class="-ms-2 grid size-11 shrink-0 place-items-center rounded-md text-muted-foreground transition-colors hover:bg-subtle hover:text-foreground md:hidden">
            <x-ui.icon name="menu" size="lg" />
        </button>
    @endif

    <div class="min-w-0 flex-1">
        @if ($crumbs)
            <x-navigation.breadcrumbs :items="$crumbs" />
        @endif
    </div>

    @if ($search)
        {{-- Looks like a field, is a button: it opens the command palette. --}}
        <button type="button" x-on:click="openPalette" aria-haspopup="dialog" aria-keyshortcuts="Control+K Meta+K"
                class="hidden h-control-sm w-60 shrink-0 items-center gap-2 rounded-md border border-input bg-card ps-2.5 pe-1.5 text-sm text-muted-foreground shadow-xs transition-colors duration-fast hover:border-ring/60 hover:text-foreground focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring md:flex">
            <x-ui.icon name="search" size="sm" class="shrink-0" />
            <span class="truncate">{{ __('dashboard.navigation.search') }}</span>
            <x-ui.kbd keys="mod+k" class="ms-auto" />
        </button>
        <button type="button" x-on:click="openPalette" aria-haspopup="dialog" aria-label="{{ __('dashboard.navigation.search') }}"
                class="grid size-11 shrink-0 place-items-center rounded-md text-muted-foreground transition-colors hover:bg-subtle hover:text-foreground md:hidden">
            <x-ui.icon name="search" size="lg" />
        </button>
    @endif

    @if (config('dashboard.features.notifications') && ($currentUser ?? null))
        <livewire:dashboard.notifications-menu />
    @endif

    {{-- Phones: the account menu is in the drawer too, but one tap away here. --}}
    @if ($menu && ($currentUser ?? null))
        <x-navigation.user-menu variant="avatar" position="bottom" align="end" class="md:hidden" />
    @endif

    @if ($actions && $actions->isNotEmpty())
        <div class="flex shrink-0 items-center gap-2">{{ $actions }}</div>
    @endif
</header>
