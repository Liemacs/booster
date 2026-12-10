{{--
    Butonul site-ului. Fără `href` este un <button>. Variante: primary (cu luciul portocaliu), ghost (contur), light (alb).
        <x-site.button :href="$url">Text</x-site.button>
--}}
@props(['href' => null, 'variant' => 'primary', 'external' => false, 'type' => 'submit', 'labelClass' => 'btn__label'])

@php($tag = $href === null ? 'button' : 'a')

<{{ $tag }} {{ $attributes->class(['btn', 'btn--'.$variant]) }}
    @if ($href !== null) href="{{ $href }}" @else type="{{ $type }}" @endif
    @if ($external) target="_blank" rel="noopener" @endif>
    @if ($variant === 'primary')
        <span class="btn__glow" aria-hidden="true">
            <span class="btn__glow-shape btn__glow-shape--1"><img src="{{ Vite::asset('resources/images/btn-glow-1.svg') }}" alt=""></span>
            <span class="btn__glow-shape btn__glow-shape--2"><img src="{{ Vite::asset('resources/images/btn-glow-2.svg') }}" alt=""></span>
        </span>
        <span class="{{ $labelClass }}">{{ $slot }}</span>
    @else
        {{ $slot }}
    @endif
</{{ $tag }}>
