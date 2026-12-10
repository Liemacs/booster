{{--
    Antetul unei secțiuni: supratitlu, titlu (cu *cuvinte* portocalii), text și, în slot, butonul.
    `spark`: scânteia de lângă titlu — "line" pe primul rând sau o clasă (spark--end) pe tot titlul.
--}}
@props(['id', 'eyebrow' => null, 'title' => null, 'lead' => null, 'wide' => false, 'spark' => null])

@php
    use App\Site\Display;

    [$first, $rest] = $spark === 'line' ? Display::split($title) : [null, null];
@endphp

<header {{ $attributes->class('section-head') }}>
    @if ($eyebrow)
        <p class="eyebrow">{{ $eyebrow }}</p>
    @endif
    @if ($title)
        <h2 class="section-title" id="{{ $id }}">
            @if ($first)
                <span class="spark">{{ $first }}</span><br> {{ $rest }}
            @elseif ($spark)
                <span class="spark {{ $spark }}">{{ Display::title($title) }}</span>
            @else
                {{ Display::title($title) }}
            @endif
        </h2>
    @endif
    @if ($lead)
        <p @class(['section-lead', 'section-lead--wide' => $wide])>{{ $lead }}</p>
    @endif
    {{ $slot }}
</header>
