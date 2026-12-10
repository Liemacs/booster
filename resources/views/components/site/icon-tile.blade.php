{{--
    Pătrățelul închis cu pictogramă, care se aprinde portocaliu la hover. Pictograma: una de linie din
    sprite sau una dintre cele desenate pentru reguli (monede, mână, statistici) și panou.
--}}
@props(['icon'])

@php
    $drawn = [
        'coins' => ['coins', 'icon-tile__icon icon-tile__icon--coins', 20, 20],
        'hand' => ['hand', 'icon-tile__icon icon-tile__icon--tile', 50, 50],
        'stats' => ['chart', 'icon-tile__icon', 26, 26],
        'campaign' => ['campaign', 'icon-tile__icon', 24, 24],
        'next' => ['next', 'icon-tile__icon', 27, 27],
    ][$icon] ?? null;
@endphp

<span {{ $attributes->class('icon-tile') }} aria-hidden="true">
    <span class="icon-tile__glow"><img class="icon-tile__g1" src="{{ Vite::asset('resources/images/decor/glow-small-1.svg') }}" alt=""><img class="icon-tile__g2" src="{{ Vite::asset('resources/images/decor/glow-small-2.svg') }}" alt=""></span>
    @if ($drawn)
        <img class="{{ $drawn[1] }}" src="{{ Vite::asset('resources/images/icons/'.$drawn[0].'.svg') }}" width="{{ $drawn[2] }}" height="{{ $drawn[3] }}" alt="">
    @else
        <x-site.icon :name="$icon" />
    @endif
</span>
