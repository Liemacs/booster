{{-- Antetul centrat al paginilor de listă: supratitlu, titlul mare, textul și, în slot, butoanele. --}}
@props(['id', 'eyebrow' => null, 'title', 'lead' => null])

<section {{ $attributes->class('cases-hero container') }} aria-labelledby="{{ $id }}">
    @if ($eyebrow)
        <p class="eyebrow">{{ $eyebrow }}</p>
    @endif
    <h1 class="cases-hero__title" id="{{ $id }}">{{ \App\Site\Display::title($title) }}</h1>
    @if ($lead)
        <p class="cases-hero__lead">{{ $lead }}</p>
    @endif
    {{ $slot }}
</section>
