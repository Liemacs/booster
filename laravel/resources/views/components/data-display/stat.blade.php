{{--
    Stat — one key figure (KPI): label, value, change and period. When
    Livewire changes the value, the number rolls to the new one.

    <x-data-display.stat label="Revenue" :value="48210.5" format="currency" currency="EUR"
                         :trend="14.5" trend-label="vs last month" icon="chart-line" />
    <x-data-display.stat label="Churn" :value="2.1" format="percent" :trend="0.4" inverse />
    <x-data-display.stat label="Active users" :value="1284" href="/users" count-on-view />

    Props
      label, value            the figure (a number; a string is shown as it is)
      format                  number | currency | percent (2.1 = 2.1%) | compact (48K)
      currency, decimals      for the format
      trend · trend-label     percent change and its comparison · inverse (lower is better)
      description             a line under the value
      icon, href              leading icon; the whole card links
      count-on-view           count up from zero the first time it is seen
      sparkline               values for a small trend line beside the figure
    Slots: chart (instead of the sparkline: any small chart), footer.
--}}
@props([
    'label',
    'value' => null,
    'format' => 'number',
    'currency' => null,
    'decimals' => null,
    'trend' => null,
    'trendLabel' => null,
    'inverse' => false,
    'description' => null,
    'icon' => null,
    'href' => null,
    'countOnView' => false,
    'sparkline' => null,
])

@php
    $numeric = is_int($value) || is_float($value);
    [$text, $raw, $intl] = $numeric ? \App\Dashboard\Support\NumberFormat::for($value, $format, $currency, $decimals) : [(string) $value, null, []];
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif
    {{ $attributes->class([
        'flex flex-col gap-3 rounded-lg border bg-card p-5 text-card-foreground',
        'transition-colors duration-fast hover:border-input hover:bg-muted/60' => $href,
    ]) }}>
    <div class="flex items-center justify-between gap-3">
        <p class="text-sm font-medium text-muted-foreground">{{ $label }}</p>
        @if ($icon)
            <span class="grid size-8 place-items-center rounded-md bg-subtle text-muted-foreground"><x-ui.icon :name="$icon" size="sm" /></span>
        @endif
    </div>

    <div class="flex flex-wrap items-end justify-between gap-x-4 gap-y-2">
        <div class="min-w-0 space-y-1">
            @if ($numeric)
                {{-- Proportional digits at rest; equal-width ones only while rolling, so the width holds still. --}}
                <p x-data="countUp" x-text="display" x-bind:class="rollingClass" data-value="{{ $raw }}" data-format="{{ json_encode($intl) }}"
                   @if ($countOnView) data-count-on-view @endif
                   class="text-2xl font-semibold tracking-tight">{{ $text }}</p>
            @else
                <p class="text-2xl font-semibold tracking-tight">{{ $text }}</p>
            @endif

            @if ($trend !== null || $description)
                <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                    @if ($trend !== null)
                        <x-data-display.trend :value="$trend" :$inverse :label="$trendLabel" />
                    @endif
                    @if ($description)
                        <p class="text-xs text-muted-foreground">{{ $description }}</p>
                    @endif
                </div>
            @endif
        </div>

        @isset($chart)
            <div class="w-28 shrink-0">{{ $chart }}</div>
        @elseif ($sparkline)
            <x-data-display.chart.sparkline :values="$sparkline" :label="$label" :$format :$currency :$decimals class="w-28 shrink-0" />
        @endisset
    </div>

    @isset($footer)
        <div class="border-t pt-3 text-xs text-muted-foreground">{{ $footer }}</div>
    @endisset
</{{ $tag }}>
