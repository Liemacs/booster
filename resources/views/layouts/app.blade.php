{{--
    Application shell. Used by Livewire full-page components (layouts::app)
    and by Blade pages as <x-layouts::app title="…">.

    The window scrolls; the sidebar and header stay in place with sticky
    positioning. That keeps native scroll restoration (wire:navigate, Back),
    mobile browser chrome and overlay scroll-lock working.

    Props: title (browser tab), breadcrumbs (added below the page's item in
    the navigation registry; false for none).
    Slots: sidebar (default <x-navigation.sidebar>), header (default
    <x-navigation.header>) — an empty slot removes either; actions (right
    side of the header). Global hosts at the end of the body: live
    announcer, confirmation dialog, toast stack, command palette.
--}}
@php
    $theme = app(\App\Dashboard\Theme\ThemeState::class);
    // Which navigation item is this page's: the persisted sidebar reads it after an in-app navigation.
    $navigation = app(\App\Dashboard\Navigation\NavigationRegistry::class);
    $page = $navigation->current();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" {{ $theme->attributes() }}>
<head>
    @include('layouts.partials.head', ['title' => $title ?? null])
</head>
<body class="min-h-dvh" @if (\App\Dashboard\Support\Navigate::enabled()) data-navigate @endif>
    <a href="#content" class="skip-link">{{ __('dashboard.layout.skip_to_content') }}</a>

    <div class="flex min-h-dvh">
        @isset($sidebar)
            {{ $sidebar }}
        @else
            <x-navigation.sidebar />
        @endisset

        <div class="flex min-w-0 flex-1 flex-col">
            @isset($header)
                {{ $header }}
            @else
                <x-navigation.header :breadcrumbs="$breadcrumbs ?? []" :actions="$actions ?? null" :menu="! isset($sidebar)" />
            @endisset

            <main id="content" tabindex="-1" class="@container/main flex-1 focus:outline-none"
                  data-nav-current="{{ $page?->key }}" @if ($page?->exact) data-nav-exact @endif
                  data-nav-trail="{{ implode(' ', array_map(fn ($item) => $item->key, $navigation->trail())) }}">
                {{ $slot }}
            </main>
        </div>
    </div>

    <x-feedback.live-announcer />
    <x-overlays.confirm-dialog />
    <x-micro.toast-stack />
    @if (config('dashboard.features.command_palette'))
        <livewire:dashboard.command-palette />
    @endif
    @stack('overlays')

    @livewireScriptConfig
</body>
</html>
