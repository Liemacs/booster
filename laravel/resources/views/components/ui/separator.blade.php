{{--
    Separator — a divider line, horizontal or vertical, optionally labelled.

    <x-ui.separator />
    <x-ui.separator label="or" />
    <x-ui.separator orientation="vertical" class="h-5" />
--}}
@props([
    'orientation' => 'horizontal',
    'label' => null,
])

@if ($orientation === 'vertical')
    <div role="separator" aria-orientation="vertical" {{ $attributes->class('w-px shrink-0 self-stretch bg-border') }}></div>
@elseif ($label)
    <div role="separator" {{ $attributes->class('flex items-center gap-3 text-xs text-muted-foreground') }}>
        <span class="h-px flex-1 bg-border"></span>
        <span>{{ $label }}</span>
        <span class="h-px flex-1 bg-border"></span>
    </div>
@else
    <hr {{ $attributes->class('border-0 border-t') }}>
@endif
