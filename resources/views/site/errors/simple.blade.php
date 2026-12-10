{{--
    Erorile serverului pe site-ul public (500, 503, 419): fără baza de date și fără Vite, ca pagina să apară
    orice s-ar fi întâmplat.
--}}
@php
    $segment = request()->segment(1);
    app()->setLocale(\App\Support\Locales::has($segment) ? $segment : \App\Support\Locales::default());
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('front.errors.'.$code.'.title') }}</title>
    <link rel="icon" href="/favicon.ico">
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; background: #fbf5f1; color: #202020; font: 400 18px/1.55 system-ui, -apple-system, 'Segoe UI', sans-serif; text-align: center; }
        h1 { margin: 24px 0 12px; font-size: clamp(1.875rem, 1.2rem + 2.2vw, 3rem); font-weight: 500; line-height: 1.1; letter-spacing: -.03em; }
        p { max-width: 34rem; margin: 0 auto; color: #a1662c; }
        a { display: inline-block; margin-top: 28px; padding: 14px 24px; border-radius: 12px; background: #f17904; color: #fff; text-decoration: none; }
    </style>
</head>
<body>
    <main>
        <img src="/images/logo.svg" width="152" height="33" alt="Booster.md">
        <h1>{{ __('front.errors.'.$code.'.title') }}</h1>
        <p>{{ __('front.errors.'.$code.'.text') }}</p>
        @unless ($code === 503)
            <a href="/">{{ __('front.not_found.home') }}</a>
        @endunless
    </main>
</body>
</html>
