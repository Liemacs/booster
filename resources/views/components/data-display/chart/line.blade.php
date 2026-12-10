{{--
    Line chart — values over time (or any ordered axis). With `area`, a
    light wash under each line. Computed on the server (App\Dashboard\Charts),
    drawn as SVG that stretches to the box; hover and keys add a crosshair
    and one readout for every series.

    <x-data-display.chart.line title="Revenue" :labels="$months" :series="['Revenue' => $revenue, 'Costs' => $costs]"
                               format="currency" currency="EUR" area />

    Props
      labels            the x positions (dates, months…)
      series            name => values (null leaves a gap), up to 8 series, colours in that order
      title, description   the figure's caption (a single series is named by the title — no legend)
      area              a 10% wash under the lines
      format, currency, decimals   how values read (as for stat)
      height            plot height classes (default h-56)
      legend            override: shown automatically for 2+ series
      table             "Show the data" toggle with the numbers (default true)
--}}
@props([
    'labels' => [],
    'series' => [],
    'title' => null,
    'description' => null,
    'area' => false,
    'format' => 'number',
    'currency' => null,
    'decimals' => null,
    'height' => 'h-56',
    'legend' => null,
    'table' => true,
])

@php
    $chart = \App\Dashboard\Charts\SeriesChart::make($labels, $series, $format, $currency, $decimals);
    $legend ??= count($chart->series) > 1;
    $shown = $chart->labelIndexes();
@endphp

<figure x-data="lineChart" data-chart="{{ json_encode($chart->toArray()) }}" x-bind:data-chart-pending="pendingAttr"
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

    @if ($legend)
        @include('partials.charts.legend', ['series' => $chart->series, 'shape' => 'line'])
    @endif

    <div class="relative ps-11 pb-6">
        {{-- Value axis --}}
        <div aria-hidden="true" @class(['absolute inset-y-0 start-0 w-10', $height])>
            @foreach ($chart->ticks() as $tick)
                <span class="absolute end-2 -translate-y-1/2 text-xs text-muted-foreground tabular-nums" style="top: {{ $tick['y'] }}%">{{ $tick['label'] }}</span>
            @endforeach
        </div>

        <div x-ref="plot" tabindex="0" role="group"
             aria-label="{{ $title ? $title.'. ' : '' }}{{ __('dashboard.data.chart_keys') }}"
             x-on:pointermove="move($event)" x-on:pointerleave="leave" x-on:keydown="keydown($event)" x-on:blur="leave"
             @class(['relative rounded-xs focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ring', $height])>
            <svg viewBox="0 0 1000 1000" preserveAspectRatio="none" aria-hidden="true" class="absolute inset-0 size-full overflow-visible">
                @foreach ($chart->ticks() as $tick)
                    <line x1="0" x2="1000" y1="{{ $tick['y'] * 10 }}" y2="{{ $tick['y'] * 10 }}" vector-effect="non-scaling-stroke" stroke-width="1"
                          stroke="{{ $loop->first ? 'var(--input)' : 'var(--border)' }}" />
                @endforeach
                <g class="chart-draw">
                    @foreach ($chart->series as $entry)
                        @if ($area)
                            <path d="{{ $chart->areaPath($entry) }}" fill="var(--chart-{{ $entry['slot'] }})" fill-opacity="0.1" stroke="none" />
                        @endif
                        <path d="{{ $chart->linePath($entry) }}" fill="none" stroke="var(--chart-{{ $entry['slot'] }})" stroke-width="2"
                              stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke" />
                    @endforeach
                </g>
            </svg>

            {{-- End dots: HTML, so the stretched SVG cannot squash them. --}}
            <div class="chart-draw absolute inset-0" aria-hidden="true">
                @foreach ($chart->series as $entry)
                    @php($last = array_key_last(array_filter($entry['values'], fn ($value) => $value !== null)))
                    @if ($last !== null)
                        <span class="absolute size-2 -translate-1/2 rounded-full ring-2 ring-card"
                              style="left: {{ $chart->x($last) }}%; top: {{ $chart->y($entry['values'][$last]) }}%; background: var(--chart-{{ $entry['slot'] }})"></span>
                    @endif
                @endforeach
            </div>

            {{-- Hover layer --}}
            <span x-show="hasActive" x-cloak aria-hidden="true" class="pointer-events-none absolute inset-y-0 w-px bg-control" x-bind:style="crosshairStyle"></span>
            <template x-for="(entry, index) in data.series" :key="entry.name">
                <span x-show="dotShown(index)" aria-hidden="true" class="pointer-events-none absolute size-2.5 -translate-1/2 rounded-full ring-2 ring-card" x-bind:style="dotStyle(index)"></span>
            </template>
            @include('partials.charts.tooltip')
        </div>

        {{-- Labels of the x axis --}}
        <div aria-hidden="true" class="absolute inset-x-0 bottom-0 ms-11 h-5">
            @foreach ($shown as $index)
                <span @class([
                    'absolute top-1 whitespace-nowrap text-xs text-muted-foreground',
                    '-translate-x-1/2' => ! $loop->first && ! $loop->last,
                    '-translate-x-full' => $loop->last && count($shown) > 1,
                ]) style="left: {{ $chart->x($index) }}%">{{ $chart->labels[$index] }}</span>
            @endforeach
        </div>
    </div>

    @if ($table)
        @include('partials.charts.table', ['labels' => $chart->labels, 'series' => $chart->series, 'caption' => $title])
    @endif
</figure>
