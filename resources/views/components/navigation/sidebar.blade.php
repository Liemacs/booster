{{--
    Sidebar — the app's main navigation, drawn from the navigation registry
    (config/dashboard.php → navigation). layouts/app renders it; a page
    replaces it with <x-slot:sidebar> (empty for none).

    Desktop: full width, or a rail of icons — the button at the bottom or "["
    switches, and the choice is kept in a cookie, so every page is drawn at
    the right width from the first paint. Tablet: a rail fixed at the side;
    its button (or a section) opens the full sidebar over the page. Phone:
    a drawer from the side, opened by the header's menu button, closed by
    Escape, the backdrop, the × button, a swipe back or opening a page.
    (Widths and positions: resources/css/components/shell.css.)

    Headed groups get a divider in the rail. Items with children open and
    close; the section of the current page is open. In the rail, labels
    become tooltips, badges become dots, and a section opens the sidebar.

    <x-navigation.sidebar />
--}}
@php
    $navigation = app(\App\Dashboard\Navigation\NavigationRegistry::class);
    $collapsed = \App\Dashboard\Navigation\Sidebar::collapsed(request());
    $home = $navigation->home();
@endphp

{{-- Tablets: the rail is fixed at the side; this keeps its room in the page. --}}
<div aria-hidden="true" class="hidden w-16 shrink-0 md:max-lg:block"></div>

{{-- Under the sidebar opened over the page (phones and tablets). --}}
<div x-data="sidebarBackdrop" x-show="open" x-cloak x-on:click="close" aria-hidden="true" class="sidebar-backdrop lg:hidden"
     x-transition:enter="transition-opacity duration-moderate ease-out" x-transition:enter-start="opacity-0"
     x-transition:leave="transition-opacity duration-fast ease-exit" x-transition:leave-end="opacity-0"></div>

{{-- With in-app navigation the sidebar stays on the page (x-persist: its scroll, open sections,
     tooltips); it moves the current item itself from <main>'s data-nav-* after each swap. --}}
<aside id="dashboard-sidebar" x-data="sidebar" x-bind:data-collapsed="collapsedAttr" @if ($collapsed) data-collapsed @endif
       x-bind:data-drawer-open="drawerAttr" x-bind:role="dialogRole" x-bind:aria-modal="dialogModal" x-trap.noscroll="drawer"
       aria-label="{{ __('dashboard.navigation.menu') }}"
       @if (\App\Dashboard\Support\Navigate::enabled()) x-persist="dashboard-sidebar" @endif
       data-collapse-label="{{ __('dashboard.navigation.collapse_sidebar') }}" data-expand-label="{{ __('dashboard.navigation.expand_sidebar') }}"
       x-on:keydown.window="onWindowKeydown($event)"
       {{ $attributes->class('app-sidebar group/sidebar sticky top-0 flex h-dvh shrink-0 flex-col overflow-x-hidden border-e bg-sidebar text-sidebar-foreground transition-[width] duration-moderate ease-out max-md:touch-pan-y') }}>
    <div class="flex h-14 shrink-0 items-center gap-2 ps-5 pe-2 rail:justify-center rail:px-0">
        <x-ui.brand :href="$home?->isLink() ? $home->href : null" class="rail:hidden" />
        <x-ui.brand :href="$home?->isLink() ? $home->href : null" :name="false" class="hidden! rail:inline-flex!" />
        <button type="button" x-on:click="closeDrawer" aria-label="{{ __('dashboard.navigation.close_menu') }}"
                class="ms-auto grid size-11 place-items-center rounded-md text-muted-foreground transition-colors hover:bg-subtle hover:text-foreground md:hidden">
            <x-ui.icon name="x" size="lg" />
        </button>
    </div>

    <nav aria-label="{{ __('dashboard.navigation.main') }}" data-tooltip-group class="flex-1 overflow-y-auto overflow-x-hidden overscroll-contain px-3 pt-1 pb-4">
        @foreach ($navigation->menu() as $group)
            <div @class(['mt-5' => ! $loop->first])>
                @if ($group->label)
                    <p id="nav-group-{{ $group->key }}" class="mb-1 truncate px-2.5 text-xs font-medium text-muted-foreground rail:hidden">{{ $group->label }}</p>
                    <span aria-hidden="true" class="mx-auto mb-2 hidden h-px w-6 bg-border rail:block"></span>
                @endif
                <ul role="list" class="space-y-0.5" @if ($group->label) aria-labelledby="nav-group-{{ $group->key }}" @endif>
                    @foreach ($group->visibleItems() as $item)
                        <x-navigation.sidebar.item :$item />
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>

    <div class="sidebar-foot shrink-0 space-y-1 border-t p-3" data-tooltip-group>
        {{-- Desktop: full ↔ rail. Tablet: opens / closes the full sidebar over the page. Phones use × and the backdrop. --}}
        <button type="button" x-on:click="toggleRail" x-bind:aria-label="railLabel" x-bind:data-tooltip="railLabel"
                aria-controls="dashboard-sidebar" aria-label="{{ __('dashboard.navigation.'.($collapsed ? 'expand_sidebar' : 'collapse_sidebar')) }}"
                data-tooltip-side="right" data-tooltip-shortcut="["
                class="sidebar-row text-muted-foreground hover:bg-subtle hover:text-foreground max-md:hidden!">
            <x-ui.icon name="sidebar" class="shrink-0" />
            <span class="truncate rail:hidden">{{ __('dashboard.navigation.collapse') }}</span>
        </button>
        <x-navigation.user-menu />
    </div>
</aside>
