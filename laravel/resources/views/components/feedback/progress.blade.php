{{--
    Progress bar. With a value it fills smoothly as the value changes (e.g.
    a Livewire property polled during an import); without one it is
    indeterminate.

    <x-feedback.progress :value="64" label="Uploading" show-value />
    <x-feedback.progress label="Preparing export" />
    <x-feedback.progress :value="$percent" tone="success" size="sm" />

    Props: value (0–max, null = indeterminate), max (100), label (announced;
    shown above the bar unless label-hidden), show-value, tone (primary |
    success | warning | danger), size (sm | md).
--}}
@props([
    'value' => null,
    'max' => 100,
    'label' => null,
    'labelHidden' => false,
    'showValue' => false,
    'tone' => 'primary',
    'size' => 'md',
])

@php
    $fills = ['primary' => 'bg-primary', 'success' => 'bg-success', 'warning' => 'bg-warning', 'danger' => 'bg-danger'];
    $indeterminate = $value === null;
    $percent = $indeterminate ? null : round(max(0, min($max, $value)) / $max * 100);
@endphp

<div {{ $attributes->class('w-full space-y-1.5') }}>
    @if (($label && ! $labelHidden) || $showValue)
        <div class="flex items-baseline justify-between gap-3 text-sm">
            <span @class(['font-medium', 'sr-only' => $labelHidden])>{{ $label }}</span>
            @if ($showValue && ! $indeterminate)
                <span class="text-muted-foreground">{{ $percent }}%</span>
            @endif
        </div>
    @endif

    <div role="progressbar" aria-label="{{ $label ?? __('dashboard.feedback.progress') }}"
         @unless ($indeterminate) aria-valuemin="0" aria-valuemax="{{ $max }}" aria-valuenow="{{ $value }}" @endunless
         @class(['relative w-full overflow-hidden rounded-full bg-subtle', 'h-1.5' => $size === 'sm', 'h-2' => $size !== 'sm'])>
        @if ($indeterminate)
            <div data-motion-keep @class([
                'absolute inset-y-0 w-1/3 rounded-full animate-indeterminate motion-reduce:w-full motion-reduce:animate-pulse-soft',
                $fills[$tone] ?? $fills['primary'],
            ])></div>
        @else
            <div @class(['h-full rounded-full transition-[width] duration-slow ease-out', $fills[$tone] ?? $fills['primary']])
                 style="width: {{ $percent }}%"></div>
        @endif
    </div>
</div>
