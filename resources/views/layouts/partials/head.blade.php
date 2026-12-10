{{--
    Shared <head> for every layout: meta, theme (before first paint), fonts,
    assets. Pages add to it with @push('head').

    @include('layouts.partials.head', ['title' => $title ?? null])
--}}
@php
    $title ??= null;
@endphp

<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="color-scheme" content="{{ $theme->colorScheme() }}">
{{-- The administration panel is never indexed (see also the X-Robots-Tag header: App\Http\Middleware\PreventIndexing). --}}
<meta name="robots" content="noindex, nofollow, noarchive">

<title>{{ $title ? $title.' · '.config('dashboard.brand.name') : config('dashboard.brand.name') }}</title>

<link rel="icon" href="{{ asset(config('dashboard.brand.favicon', 'favicon.ico')) }}">

@include('layouts.partials.theme-script')

{{-- The few texts scripts need in the page's language (resources/js/core/i18n.js t()), and whether errors show their details. --}}
@php
    $scriptTexts = [
        'command' => __('dashboard.keys.command'),
        'expired' => __('dashboard.errors.expired_confirm'),
        'request' => __('dashboard.errors.request'),
        'debug' => config('app.debug') === true,
    ];
@endphp
<script type="application/json" id="dashboard-i18n">@json($scriptTexts)</script>

{{-- The two weights on almost every screen; semibold loads on demand. --}}
<link rel="preload" as="font" type="font/woff2" href="{{ Vite::asset('resources/fonts/InterTight-Regular.woff2') }}" crossorigin>
<link rel="preload" as="font" type="font/woff2" href="{{ Vite::asset('resources/fonts/InterTight-Medium.woff2') }}" crossorigin>

@vite(['resources/css/app.css', 'resources/js/app.js'])

@stack('head')
