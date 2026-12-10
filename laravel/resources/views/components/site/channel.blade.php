{{-- Un canal de contact: cardul mare cu pictogramă, etichetă, titlu și îndemn. --}}
@props(['icon', 'href', 'label' => null, 'title', 'text' => null, 'cta', 'external' => false, 'iconSize' => 24])

<a {{ $attributes->class('channel') }} href="{{ $href }}" @if ($external) target="_blank" rel="noopener" @endif data-reveal>
    <span class="channel__icon" aria-hidden="true"><x-site.icon :name="$icon" :size="$iconSize" /></span>
    <span class="channel__body">
        <span class="channel__label">{{ $label }}</span>
        <span class="channel__title">{{ $title }}</span>
        <span class="channel__text">{{ $text }}</span>
    </span>
    <span class="channel__cta">{{ $cta }} <x-site.icon name="arrow-up-right" :size="18" /></span>
    {{ $slot }}
</a>
