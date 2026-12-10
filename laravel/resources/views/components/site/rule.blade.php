{{-- O regulă sau un avantaj: pătrățelul cu pictogramă, titlul și textul. --}}
@props(['icon' => null, 'iconSlot' => null, 'title', 'text' => null])

<article {{ $attributes->class('rule') }}>
    @if ($icon)
        <x-site.icon-tile :icon="$icon" :data-ve-slot="$iconSlot" />
    @endif
    <h3 class="rule__title">{{ $title }}</h3>
    @if ($text)
        <p class="rule__text">{{ $text }}</p>
    @endif
</article>
