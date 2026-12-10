{{--
    Loading spinner. Keeps turning under reduced motion as a slow pulse
    (data-motion-keep: it handles reduced motion itself).

    <x-feedback.spinner />
    <x-feedback.spinner size="lg" label="Loading results" />
--}}
@props([
    'size' => 'md',
    'label' => null,
])

@php
    $sizes = ['xs' => 'size-3', 'sm' => 'size-3.5', 'md' => 'size-4', 'lg' => 'size-5', 'xl' => 'size-6'];
@endphp

<svg viewBox="0 0 24 24" fill="none" data-motion-keep
     @if ($label) role="img" aria-label="{{ $label }}" @else aria-hidden="true" @endif
     {{ $attributes->class([$sizes[$size] ?? $sizes['md'], 'shrink-0 animate-spin motion-reduce:animate-pulse-soft']) }}>
    <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2.5" opacity="0.25" />
    <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" />
</svg>
