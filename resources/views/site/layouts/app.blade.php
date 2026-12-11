{{--
    Layoutul paginilor publice. Primește `$meta` (App\Site\Meta) și `$section` (pagina din meniu care este
    activă) de la controler și `$chrome` (meniu, subsol, limbi) de la App\Site\Chrome.

    Fiecare pagină spune ce stiluri are (`@section('css', 'home')` → resources/css/pages/home.css) și clasa
    ei de pe <body>. Scripturile se încarcă singure, după elementele paginii (resources/js/site.js).
--}}
@php
    $editing = app(\App\Site\VisualEdit::class)->active();
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}"@if ($analytics = \App\Support\Settings::get('seo.analytics_id')) data-analytics="{{ $analytics }}"@endif{!! ($gtm = \App\Support\Settings::get('seo.gtm_id')) ? ' data-gtm="'.e($gtm).'"' : '' !!}>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    @include('site.partials.head-seo')

    <meta name="format-detection" content="telephone=no">

    <script nonce="{{ Vite::cspNonce() }}">document.documentElement.classList.add('js')</script>

    @foreach (['poppins-400-latin', 'poppins-500-latin'] as $font)
        <link rel="preload" as="font" type="font/woff2" crossorigin href="{{ Vite::asset("resources/fonts/site/{$font}.woff2") }}">
    @endforeach
    @stack('preload')

    {{-- În modul de editare, scriptul lui rulează primul: șterge semnele textelor înaintea celorlalte scripturi. --}}
    @vite(array_values(array_filter(['resources/css/site.css', ($css = trim($__env->yieldContent('css'))) !== '' ? "resources/css/pages/{$css}.css" : null, $editing ? 'resources/js/site/visual-edit.js' : null, 'resources/js/site.js'])))
</head>
<body class="@yield('body-class')">
    <a href="#top" class="skip-link">{{ __('front.skip') }}</a>

    @include('site.partials.header')

    <main id="top" tabindex="-1">
        @yield('content')
    </main>

    @include('site.partials.footer')

    {{ \App\Site\Svg::sprite() }}

    @if ($editing)
        @include('site.partials.visual-edit')
    @endif
</body>
</html>
