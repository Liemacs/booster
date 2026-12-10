{{--
    Bar chart — compare amounts across categories. Columns by default,
    horizontal bars (with the value at each bar's end) for long labels or
    rankings. Several series are grouped side by side, or stacked.

    <x-data-display.chart.bar title="Signups" :labels="['Mon', 'Tue', 'Wed']" :series="['Signups' => [12, 18, 9]]" />
    <x-data-display.chart.bar title="Tickets" :labels="$teams" :series="['Open' => $open, 'Closed' => $closed]" stacked />
    <x-data-display.chart.bar title="Top pages" :labels="$pages" :series="['Views' => $views]" horizontal />

    Props: labels, series (name => values, ≥ 0), title, description, stacked,
    horizontal, format, currency, decimals, height (columns, default h-56),
    legend (auto for 2+ series), table (default true).
    Bars are at most 24px thick, rounded at the value end, square at the
    baseline, with a 2px gap between neighbours.
--}}
@props([
    'labels' => [],
    'series' => [],
    'title' => null,
    'description' => null,
    'stacked' => false,
    'horizontal' => false,
    'format' => 'number',
    'currency' => null,
    'decimals' => null,
    'height' => 'h-56',
    'legend' => null,
    'table' => true,
])

@php
    $chart = \App\Dashboard\Charts\SeriesChart::make($labels, $series, $format, $currency, $decimals, $stacked);
    $legend ??= count($chart->series) > 1;
    $shown = $chart->labelIndexes(12);
    $ratio = fn ($value) => max(0, $chart->scale->ratio((float) $value)) * 100;
@endphp

<figure x-data="barChart" data-chart="{{ json_encode($chart->toArray()) }}" x-bind:data-chart-pending="pendingAttr"
        {{ $attributes->class('@container min-w-0 space-y-3') }}>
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

    @if ($legend)
        @include('partials.charts.legend', ['series' => $chart->series, 'shape' => 'box'])
    @endif

    @if ($horizontal)
        {{-- Rows: label, bar(s), the value at the end. --}}
        <div x-ref="plot" tabindex="0" role="group" aria-label="{{ $title ? $title.'. ' : '' }}{{ __('dashboard.data.chart_keys') }}"
             x-on:keydown="keydown($event)" x-on:blur="leave" x-on:pointerleave="leave"
             class="space-y-2 rounded-xs focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ring">
            @foreach ($chart->labels as $index => $label)
                <div data-index="{{ $index }}" x-on:pointerenter="enter($event)" x-bind:class="groupClass({{ $index }})"
                     class="grid gap-1 transition-opacity duration-fast @xs:grid-cols-[minmax(0,9rem)_1fr] @xs:items-center @xs:gap-3">
                    <span class="truncate text-xs text-muted-foreground">{{ $label }}</span>
                    <div class="space-y-0.5">
                        @foreach ($chart->series as $entry)
                            <div class="flex items-center gap-2">
                                {{-- A share of the row minus room for the value, so every bar keeps its proportion. --}}
                                <span class="chart-bar chart-bar-horizontal h-3 min-w-0.5 rounded-e-mark"
                                      style="width: calc((100% - 4.5rem) * {{ $ratio($entry['values'][$index] ?? 0) / 100 }}); background: var(--chart-{{ $entry['slot'] }})"></span>
                                <span class="shrink-0 text-xs tabular-nums">{{ $entry['formatted'][$index] ?? '—' }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="relative ps-11 pb-6">
            <div aria-hidden="true" @class(['absolute inset-y-0 start-0 w-10', $height])>
                @foreach ($chart->ticks() as $tick)
                    <span class="absolute end-2 -translate-y-1/2 text-xs text-muted-foreground tabular-nums" style="top: {{ $tick['y'] }}%">{{ $tick['label'] }}</span>
                @endforeach
            </div>

            <div x-ref="plot" tabindex="0" role="group" aria-label="{{ $title ? $title.'. ' : '' }}{{ __('dashboard.data.chart_keys') }}"
                 x-on:keydown="keydown($event)" x-on:blur="leave" x-on:pointerleave="leave"
                 @class(['relative rounded-xs focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ring', $height])>
                @foreach ($chart->ticks() as $tick)
                    <span aria-hidden="true" @class(['absolute inset-x-0 h-px', 'bg-input' => $loop->first, 'bg-border' => ! $loop->first]) style="top: {{ $tick['y'] }}%"></span>
                @endforeach

                <div class="absolute inset-0 flex items-end">
                    @foreach ($chart->labels as $index => $label)
                        {{-- The whole column is the hover target, not just the bar. --}}
                        <div data-index="{{ $index }}" x-on:pointerenter="enter($event)" x-bind:class="groupClass({{ $index }})"
                             class="flex h-full min-w-0 flex-1 items-end justify-center gap-0.5 px-0.5 transition-opacity duration-fast">
                            @if ($stacked)
                                <div class="flex h-full w-full max-w-6 flex-col-reverse">
                                    @foreach ($chart->series as $entry)
                                        <span @class(['chart-bar w-full', 'rounded-t-mark' => $loop->last, 'border-t-2 border-card' => ! $loop->first])
                                              style="height: {{ $ratio($entry['values'][$index] ?? 0) }}%; background: var(--chart-{{ $entry['slot'] }})"></span>
                                    @endforeach
                                </div>
                            @else
                                @foreach ($chart->series as $entry)
                                    <span class="chart-bar w-full max-w-6 rounded-t-mark"
                                          style="height: {{ $ratio($entry['values'][$index] ?? 0) }}%; background: var(--chart-{{ $entry['slot'] }})"></span>
                                @endforeach
                            @endif
                        </div>
                    @endforeach
                </div>

                @include('partials.charts.tooltip')
            </div>

            <div aria-hidden="true" class="absolute inset-x-0 bottom-0 ms-11 flex h-5">
                @foreach ($chart->labels as $index => $label)
                    <span @class(['min-w-0 flex-1 truncate pt-1 text-center text-xs text-muted-foreground', 'invisible' => ! in_array($index, $shown, true)])>{{ $label }}</span>
                @endforeach
            </div>
        </div>
    @endif

    @if ($table)
        @include('partials.charts.table', ['labels' => $chart->labels, 'series' => $chart->series, 'caption' => $title])
    @endif
</figure>
