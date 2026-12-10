{{-- Cutia „Studii de caz", cu fundalul hero-ului: pe prima pagină și pe paginile de serviciu. --}}
@props(['cases', 'anchor' => null, 'id' => 'cases-title', 'eyebrow' => null, 'title' => null, 'button' => null])

@if ($cases->isNotEmpty())
    <section {{ $attributes->class('cases container') }} @if ($anchor) id="{{ $anchor }}" @endif aria-labelledby="{{ $id }}">
        <div class="cases__box">
            <div class="cases__bg" aria-hidden="true">
                <span class="cases__glow"><img src="{{ Vite::asset('resources/images/hero-glow.svg') }}" alt="" loading="lazy"></span>
            </div>
            <div class="cases__head">
                <div>
                    @if ($eyebrow)
                        <p class="eyebrow eyebrow--dark">{{ $eyebrow }}</p>
                    @endif
                    <h2 class="section-title section-title--left" id="{{ $id }}">{{ $title }}</h2>
                </div>
                <x-site.button variant="ghost" :href="\App\Site\SiteUrl::page('cases')">{{ $button }}</x-site.button>
            </div>
            <div class="cases__grid">
                @foreach ($cases as $case)
                    <x-site.case-tile :$case />
                @endforeach
            </div>
        </div>
    </section>
@endif
