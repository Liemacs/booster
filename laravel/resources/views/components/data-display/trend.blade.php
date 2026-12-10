{{--
    Trend — the change of a figure: arrow, percentage and a tone that says
    whether it is good news.

    <x-data-display.trend :value="14.5" />                  green, up
    <x-data-display.trend :value="0.8" inverse />           churn: up is bad → red
    <x-data-display.trend :value="-3.2" label="vs last week" />

    Props: value (percent change), inverse (lower is better), label (the
    comparison, also read by screen readers), decimals (default 1).
--}}
@props([
    'value' => 0,
    'inverse' => false,
    'label' => null,
    'decimals' => 1,
])

@php
    $value = (float) $value;
    $direction = abs($value) < 0.05 ? 'flat' : ($value > 0 ? 'up' : 'down');
    $good = $direction === 'flat' ? null : (($direction === 'up') !== (bool) $inverse);
    $text = \Illuminate\Support\Number::percentage(abs($value), $decimals, locale: app()->getLocale());
    $tones = [true => 'text-success-ink', false => 'text-danger-ink'];
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1 text-xs font-medium tabular-nums', $good === null ? 'text-muted-foreground' : $tones[$good]]) }}>
    <x-ui.icon :name="['up' => 'trending-up', 'down' => 'trending-down', 'flat' => 'minus'][$direction]" size="sm" />
    <span aria-hidden="true">{{ $direction === 'flat' ? $text : ($direction === 'up' ? '+' : '−').$text }}</span>
    <span class="sr-only">{{ __('dashboard.data.trend_'.$direction, ['value' => $text]) }}</span>
    @if ($label)
        <span class="font-normal text-muted-foreground">{{ $label }}</span>
    @endif
</span>
