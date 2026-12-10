{{--
    Donut — part-to-whole at a glance, at most six segments (smaller ones
    fold into "Other"). For close values prefer a bar chart. The legend
    carries every value and percentage; pointing at a segment or a legend
    row shows it in the centre.

    <x-data-display.chart.donut title="Traffic sources" :values="['Direct' => 420, 'Search' => 310, 'Social' => 120]" />

    Props: values (label => number), title, description, center-label
    (default "Total"), format, currency, decimals, other (label of the
    folded rest), table (default true).
--}}
@props([
    'values' => [],
    'title' => null,
    'description' => null,
    'centerLabel' => null,
    'format' => 'number',
    'currency' => null,
    'decimals' => null,
    'other' => 'Other',
    'table' => true,
])

@php
    $donut = \App\Dashboard\Charts\DonutChart::make($values, $format, $currency, $decimals, $other);
    $colour = fn ($segment) => $segment['slot'] ? "var(--chart-{$segment['slot']})" : 'var(--muted-foreground)';
    $centerLabel ??= __('dashboard.data.total');
    $data = [
        'total' => $donut->totalText,
        'totalLabel' => $centerLabel,
        'segments' => array_map(fn ($s) => ['label' => $s['label'], 'formatted' => $s['formatted'], 'percent' => $s['percentText']], $donut->segments),
    ];
@endphp

<figure x-data="donutChart" data-chart="{{ json_encode($data) }}" x-bind:data-chart-pending="pendingAttr"
        {{ $attributes->class('min-w-0 space-y-3') }}>
    @if ($title || $description)
        <figcaption class="space-y-0.5">
            @if ($title)
                <span class="block text-sm font-medium">{{ $title }}</span>
            @endif
            @if ($description)
                <span class="block text-xs text-muted-foreground">{{ $description }}</span>
            @endif
        </figcaption>
    @endif

    <div class="flex flex-wrap items-center gap-6">
        <div class="relative size-40 shrink-0" x-on:pointerleave="leave">
            <svg viewBox="0 0 100 100" aria-hidden="true" class="size-full -rotate-90">
                @foreach ($donut->segments as $index => $segment)
                    <circle cx="50" cy="50" r="40" fill="none" stroke-width="12" pathLength="100"
                            stroke-dasharray="{{ $segment['dash'] }}" stroke-dashoffset="{{ $segment['offset'] }}"
                            data-index="{{ $index }}" x-on:pointerenter="enter($event)" x-bind:class="segmentClass({{ $index }})"
                            class="chart-segment" style="stroke: {{ $colour($segment) }}" />
                @endforeach
            </svg>
            <div class="pointer-events-none absolute inset-0 grid place-content-center px-6 text-center" aria-live="polite">
                <span class="text-lg font-semibold leading-tight" x-text="centerValue">{{ $donut->totalText }}</span>
                <span class="text-xs text-muted-foreground" x-text="centerLabel">{{ $centerLabel }}</span>
            </div>
        </div>

        <ul class="min-w-44 flex-1 space-y-0.5 text-sm" x-on:pointerleave="leave">
            @foreach ($donut->segments as $index => $segment)
                <li>
                    <button type="button" data-index="{{ $index }}" x-on:pointerenter="enter($event)" x-on:focus="enter($event)" x-on:blur="leave"
                            x-bind:class="segmentClass({{ $index }})"
                            class="flex w-full items-center gap-2 rounded-md px-1.5 py-1 text-start transition-[opacity,background-color] duration-fast hover:bg-subtle">
                        <span aria-hidden="true" class="size-2.5 shrink-0 rounded-xs" style="background: {{ $colour($segment) }}"></span>
                        <span class="min-w-0 flex-1 truncate">{{ $segment['label'] }}</span>
                        <span class="tabular-nums text-muted-foreground">{{ $segment['formatted'] }}</span>
                        <span class="w-10 text-end tabular-nums text-muted-foreground">{{ $segment['percentText'] }}</span>
                    </button>
                </li>
            @endforeach
        </ul>
    </div>

    @if ($table)
        @include('partials.charts.table', [
            'labels' => array_column($donut->segments, 'label'),
            'series' => [['name' => $title ?? '', 'formatted' => array_map(fn ($s) => $s['formatted'].' ('.$s['percentText'].')', $donut->segments)]],
            'caption' => $title,
        ])
    @endif
</figure>
