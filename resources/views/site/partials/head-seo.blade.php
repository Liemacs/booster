{{--
    <head>-ul pentru motoarele de căutare și rețelele sociale: titlu, descriere, adresă canonică, limbile
    paginii, Open Graph / Twitter, pictogramele, versiunea Markdown și datele structurate. Totul din `$meta`
    (App\Site\Meta), deci din aceleași câmpuri ca textul vizibil.
--}}
@php
    use App\Site\OgImage;
    use App\Site\Schema;
    use App\Support\Settings;

    $locale = app()->getLocale();
    $canonical = $meta->canonical();
    $share = OgImage::for($meta);
    $company = Settings::get('company.name', config('app.name'));
@endphp

<title>{{ $meta->title }}</title>
@if ($meta->description)
    <meta name="description" content="{{ $meta->description }}">
@endif
<meta name="robots" content="{{ config('site.indexable') ? $meta->robots : 'noindex, nofollow' }}">
@if ($canonical)
    <link rel="canonical" href="{{ $canonical }}">
@endif
@if ($meta->indexable())
    @foreach ($meta->alternates as $code => $url)
        <link rel="alternate" hreflang="{{ config("site.locales.$code.hreflang", $code) }}" href="{{ $url }}">
    @endforeach
    @if ($default = $meta->alternates[config('site.default_locale')] ?? null)
        <link rel="alternate" hreflang="x-default" href="{{ $default }}">
    @endif
@endif
@if ($markdown = $meta->markdownUrl())
    <link rel="alternate" type="text/markdown" href="{{ $markdown }}">
@endif

<meta property="og:site_name" content="{{ $company }}">
<meta property="og:type" content="{{ $meta->type === 'article' ? 'article' : 'website' }}">
<meta property="og:title" content="{{ $meta->title }}">
@if ($meta->description)
    <meta property="og:description" content="{{ $meta->description }}">
@endif
@if ($canonical)
    <meta property="og:url" content="{{ $canonical }}">
@endif
<meta property="og:locale" content="{{ config("site.locales.$locale.og") }}">
@foreach ($meta->alternates as $code => $url)
    @if ($code !== $locale)
        <meta property="og:locale:alternate" content="{{ config("site.locales.$code.og") }}">
    @endif
@endforeach
@if ($share)
    <meta property="og:image" content="{{ $share['url'] }}">
    <meta property="og:image:width" content="{{ $share['width'] }}">
    <meta property="og:image:height" content="{{ $share['height'] }}">
    <meta property="og:image:alt" content="{{ $share['alt'] }}">
@endif
@if ($meta->type === 'article')
    @if ($meta->publishedAt)
        <meta property="article:published_time" content="{{ $meta->publishedAt->toAtomString() }}">
    @endif
    @if ($meta->updatedAt)
        <meta property="article:modified_time" content="{{ $meta->updatedAt->toAtomString() }}">
    @endif
@endif

<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $meta->title }}">
@if ($meta->description)
    <meta name="twitter:description" content="{{ $meta->description }}">
@endif
@if ($share)
    <meta name="twitter:image" content="{{ $share['url'] }}">
    <meta name="twitter:image:alt" content="{{ $share['alt'] }}">
@endif

@if ($google = Settings::get('seo.google_verification'))
    <meta name="google-site-verification" content="{{ $google }}">
@endif
@if ($bing = Settings::get('seo.bing_verification'))
    <meta name="msvalidate.01" content="{{ $bing }}">
@endif

<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
<link rel="manifest" href="{{ url('/site.webmanifest') }}">
<meta name="theme-color" content="#ffffff">

<script type="application/ld+json" nonce="{{ Vite::cspNonce() }}">{{ Schema::script($meta) }}</script>
