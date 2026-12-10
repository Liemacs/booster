{{--
    Hero-ul: titlul animat, butoanele și galeria cu studiile de caz (resources/js/site/hero.js). Până se
    desenează cardurile, la locul lor stau carduri goale; lista ascunsă e și ce văd cititoarele de ecran.
--}}
@php
    $logos = collect(['telegram', 'instagram', 'facebook', 'threads', 'tiktok'])->mapWithKeys(fn (string $logo): array => [$logo => Vite::asset("resources/images/social/{$logo}.svg")]);
@endphp

<section class="hero" data-hero aria-labelledby="hero-title">
    <div class="hero__bg" aria-hidden="true">
        <span class="hero__glow"><img src="{{ Vite::asset('resources/images/hero-glow.svg') }}" width="2106" height="1200" alt=""></span>
    </div>

    <div class="hero__copy container">
        <h1 class="hero__title" id="hero-title" data-logos="{{ $logos->toJson() }}">{{ \App\Site\Display::heroTitle($page->text('hero.title')) }}</h1>
        <p class="hero__lead">{{ $page->text('hero.lead') }}</p>

        <div class="hero__actions">
            <x-site.button href="#plan">{{ $page->text('hero.button') }}</x-site.button>
            <x-site.button variant="ghost" href="#cazuri">{{ $page->text('hero.link') }}</x-site.button>
        </div>
    </div>

    <div class="hero__gallery" data-creator-gallery data-texture="{{ \App\Site\StaticImage::find('card-texture')->largest() }}" data-dot="{{ Vite::asset('resources/images/dot-online.svg') }}">
        <div class="gallery-skeleton" aria-hidden="true">
            @foreach ([-2, -1, 0, 1, 2] as $slot)
                <span style="--slot: {{ $slot }}"></span>
            @endforeach
        </div>
        <ul data-creators hidden>
            @foreach ($cases as $case)
                <li data-label="{{ $case->tr('channels') }}" data-title="{{ $case->tr('summary') }}" data-tilt="{{ $case->tilt }}" data-href="{{ \App\Site\SiteUrl::to($case) }}"
                    @if ($shot = $case->cardImage?->variantUrl('webp', 960)) data-shot="{{ $shot }}" @endif>{{ $case->label() }}</li>
            @endforeach
        </ul>
    </div>
</section>
