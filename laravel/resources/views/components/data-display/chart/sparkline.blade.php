{{--
    Sparkline — the shape of a trend in a few pixels (a stat card, a table
    cell). The line is quiet; the latest point is the accent. No axes and
    no hover: screen readers get a one-line summary.

    <x-data-display.chart.sparkline label="Revenue" :values="[12, 18, 15, 22, 28, 26, 31]" />

    Props: values (numbers), label (what it shows, for the summary),
    format / currency / decimals (for the summary), area (a light wash,
    default true), height (default h-10).
--}}
@props([
    'values' => [],
    'label' => '',
    'format' => 'number',
    'currency' => null,
    'decimals' => null,
    'area' => true,
    'height' => 'h-10',
])

@php
    $values = array_values(array_map('floatval', $values));
    $count = count($values);
    $min = $count ? min($values) : 0;
    $max = $count ? max($values) : 1;
    $span = $max - $min ?: 1;
    // A sparkline shows shape, so it spans its own range (not from zero), with a little room at both ends.
    $point = fn ($i) => [$count > 1 ? $i / ($count - 1) * 100 : 50, 8 + (1 - ($values[$i] - $min) / $span) * 84];
    $line = collect(range(0, max(0, $count - 1)))->map(fn ($i) => ($i ? 'L' : 'M').implode(',', array_map(fn ($c) => round($c * 10, 2), $point($i))))->implode(' ');
    [$lastX, $lastY] = $count ? $point($count - 1) : [50, 50];
    $text = fn ($value) => \App\Dashboard\Support\NumberFormat::for($value, $format, $currency, $decimals)[0];
    $summary = $count ? __('dashboard.data.sparkline', [
        'label' => $label, 'first' => $text($values[0]), 'last' => $text($values[$count - 1]), 'min' => $text($min), 'max' => $text($max),
    ]) : $label;
@endphp

<div role="img" aria-label="{{ $summary }}" {{ $attributes->class(['relative w-full text-muted-foreground', $height]) }}>
    @if ($count > 1)
        <svg viewBox="0 0 1000 1000" preserveAspectRatio="none" aria-hidden="true" class="absolute inset-0 size-full overflow-visible">
            @if ($area)
                <path d="{{ $line }} L1000,1000 L0,1000 Z" fill="currentColor" fill-opacity="0.1" stroke="none" />
            @endif
            <path d="{{ $line }}" fill="none" stroke="currentColor" stroke-opacity="0.7" stroke-width="1.5"
                  stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke" />
        </svg>
        <span aria-hidden="true" class="absolute size-2 -translate-1/2 rounded-full ring-2 ring-card"
              style="left: {{ $lastX }}%; top: {{ $lastY }}%; background: var(--chart-1)"></span>
    @endif
</div>
