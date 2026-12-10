{{--
    Code block — text shown as it is (robots.txt, JSON, a config file) under
    a small caption, with a Copy button. Long lines scroll sideways; the box
    is then reachable from the keyboard (data-scroll-region).

    <x-data-display.code-block label="robots.txt" :code="$robots" />
    <x-data-display.code-block label="JSON-LD" :code="$json" max-height="20rem" />

    Props: label (caption, and the region's name), code (the text), max-height (a CSS length; default none).
--}}
@props([
    'label',
    'code' => '',
    'maxHeight' => null,
])

<figure x-data="codeBlock" data-copy-label="{{ __('dashboard.data.copy') }}" data-copied-label="{{ __('dashboard.data.copied') }}"
        {{ $attributes->class('overflow-hidden rounded-lg border bg-muted') }}>
    <figcaption class="flex items-center justify-between gap-3 border-b bg-card py-1.5 ps-3 pe-1.5">
        <span class="truncate font-mono text-xs text-muted-foreground">{{ $label }}</span>
        <x-ui.button variant="ghost" size="xs" icon="copy" x-on:click="copy" :loading="false">
            <span x-text="copyLabel">{{ __('dashboard.data.copy') }}</span>
        </x-ui.button>
    </figcaption>
    <pre data-scroll-region="{{ $label }}" @if ($maxHeight) style="max-height: {{ $maxHeight }}" @endif
         class="overflow-auto px-3 py-2.5 font-mono text-xs leading-relaxed"><code x-ref="code">{{ $code }}</code></pre>
</figure>
