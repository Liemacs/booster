{{--
    Metric — a small value with its label, for dense places (a card header,
    a table footer, a sidebar).

    <x-data-display.metric label="Open tickets" :value="42" />
    <x-data-display.metric label="Churn" :value="2.1" format="percent" :trend="0.4" inverse />

    Props: label, value, format, currency, decimals (as for stat), trend, inverse.
--}}
@props([
    'label',
    'value' => null,
    'format' => 'number',
    'currency' => null,
    'decimals' => null,
    'trend' => null,
    'inverse' => false,
])

@php
    $text = is_int($value) || is_float($value)
        ? \App\Dashboard\Support\NumberFormat::for($value, $format, $currency, $decimals)[0]
        : (string) $value;
@endphp

<div {{ $attributes->class('min-w-0') }}>
    <p class="truncate text-xs text-muted-foreground">{{ $label }}</p>
    <p class="flex items-baseline gap-2">
        <span class="text-base font-semibold tabular-nums">{{ $text }}</span>
        @if ($trend !== null)
            <x-data-display.trend :value="$trend" :$inverse />
        @endif
    </p>
</div>
