{{-- A day heading inside <x-data-display.timeline>: <x-data-display.timeline-separator>Yesterday</x-data-display.timeline-separator> --}}
<li role="presentation" {{ $attributes->class('flex items-center gap-3 pb-4 first:pt-0 [&:not(:first-child)]:pt-1') }}>
    <span class="text-xs font-semibold tracking-wide text-muted-foreground uppercase">{{ $slot }}</span>
    <span aria-hidden="true" class="h-px flex-1 bg-border"></span>
</li>
