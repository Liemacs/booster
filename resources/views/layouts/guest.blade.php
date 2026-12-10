{{--
    Screens outside the application: sign in, register, password reset,
    two-factor challenge. One column: the logo and the language up top,
    the form in the middle of the page.

    <x-layouts::guest title="Sign in"> … </x-layouts::guest>
--}}
@php($theme = app(\App\Dashboard\Theme\ThemeState::class))
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" {{ $theme->attributes() }}>
<head>
    @include('layouts.partials.head', ['title' => $title ?? null])
</head>
<body class="min-h-dvh">
    <a href="#content" class="skip-link">{{ __('dashboard.layout.skip_to_content') }}</a>

    <div class="flex min-h-dvh flex-col px-6 py-8 sm:px-10">
        <header class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
            <x-ui.brand :href="url('/')" />
            <x-navigation.language-switcher label-position="hidden" align="end" />
        </header>

        <main id="content" tabindex="-1" class="flex flex-1 items-center justify-center py-12 focus:outline-none">
            <div class="w-full max-w-sm">
                {{ $slot }}
            </div>
        </main>

        <footer class="text-center text-xs text-muted-foreground">
            © {{ date('Y') }} {{ config('dashboard.brand.name') }}
        </footer>
    </div>

    <x-feedback.live-announcer />
    <x-overlays.confirm-dialog />
    <x-micro.toast-stack />
    @stack('overlays')

    @livewireScriptConfig
</body>
</html>
