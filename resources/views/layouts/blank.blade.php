{{--
    No chrome at all: error pages, embedded previews (preview-frame),
    printable views. Same head, theme and assets as the other layouts.

    <x-layouts::blank title="Not found"> … </x-layouts::blank>

    `embedded` (set by the preview frame): the body takes the height of its
    content instead of the viewport, so the frame can size itself to it.
--}}
@php($theme = app(\App\Dashboard\Theme\ThemeState::class))
@php($embedded ??= false)
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" {{ $theme->attributes() }}>
<head>
    @include('layouts.partials.head', ['title' => $title ?? null])
</head>
<body @class(['min-h-dvh' => ! $embedded, 'p-6' => $embedded])>
    <main id="content" class="@container/main">
        {{ $slot }}
    </main>

    @livewireScriptConfig
</body>
</html>
