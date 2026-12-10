{{--
    Segmented control — one value from a few, side by side: a period, a
    view (list / grid), a theme. The thumb moves with two edges: the one
    in front leads, the one behind catches up and settles. It can be
    dragged, with resistance at the ends and a flick carrying it on. Native
    radios underneath: arrow keys choose at once, wire:model and forms work.

    <x-micro.segmented label="Period" wire:model.live="period" :options="['7' => '7 days', '30' => '30 days', '90' => '90 days']" />
    <x-micro.segmented label="View" label-hidden name="view" value="list" :options="[
        'list' => ['label' => 'List', 'icon' => 'list', 'icon-only' => true],
        'grid' => ['label' => 'Grid', 'icon' => 'grid', 'icon-only' => true],
    ]" />

    Props
      label, label-hidden   the group's name (hidden: for screen readers only)
      options      value => label, or value => [label, icon, icon-only, disabled, lang]
                   (lang: the label's language, when it differs from the page's)
      value        the choice without Livewire
      size         sm | md
      full         the segments share the whole width (they are equal either way)
--}}
@props([
    'label' => null,
    'labelHidden' => false,
    'options' => [],
    'value' => null,
    'size' => 'md',
    'full' => false,
])

@php
    $field = \App\Dashboard\Forms\Field::for($attributes);
    $group = $attributes->get('name') ?? $field->model ?? $field->id;
    $controls = $attributes->except(['class', 'name', 'id']);
    $options = collect($options)->map(fn ($option) => is_array($option) ? $option : ['label' => $option])->all();
    $count = max(1, count($options));
    $index = array_search((string) $value, array_map('strval', array_keys($options)), true);
    // Placed on the server for the first paint (equal segments): no jump when JavaScript starts.
    $edges = $index === false ? '--l: 0%; --r: 100%' : sprintf('--l: %s%%; --r: %s%%', round($index / $count * 100, 4), round(($count - $index - 1) / $count * 100, 4));
    $height = $size === 'sm' ? 'h-7 px-2.5 text-xs' : 'h-8 px-3 text-sm';
@endphp

<fieldset x-data="segmented" x-on:pointerdown="remember" x-on:keydown="forget" x-on:change="changed($event)"
          @if ($index === false) data-empty @endif @disabled((bool) $attributes->get('disabled', false))
          {{ $attributes->only('class')->class(['segmented group/segmented min-w-0 [&:not(:has(input:enabled))]:opacity-60', 'w-full' => $full]) }}>
    @if ($label)
        <legend @class(['text-sm font-medium text-foreground', 'sr-only' => $labelHidden, 'mb-2' => ! $labelHidden])>{{ $label }}</legend>
    @endif

    <div @class(['rounded-lg bg-muted p-1', 'flex' => $full, 'inline-flex max-w-full' => ! $full])>
        <div x-ref="rail" style="{{ $edges }}" class="segmented-rail relative grid min-w-0 flex-1 auto-cols-fr grid-flow-col touch-pan-y">
            <span aria-hidden="true" class="segmented-thumb pointer-events-none absolute inset-y-0 rounded-md bg-card shadow-xs"></span>

            @foreach ($options as $optionValue => $option)
                <label data-segment @class([
                    'relative z-10 flex min-w-0 cursor-pointer select-none items-center justify-center gap-1.5 rounded-md font-medium text-muted-foreground transition-colors duration-fast hover:text-foreground',
                    'has-focus-visible:outline-2 has-focus-visible:outline-offset-1 has-focus-visible:outline-ring has-disabled:cursor-not-allowed group-has-[input:enabled]/segmented:has-disabled:opacity-50',
                    $height,
                ])>
                    <input type="radio" name="{{ $group }}" value="{{ $optionValue }}" class="sr-only"
                           @checked($index !== false && (string) $optionValue === (string) $value) @disabled($option['disabled'] ?? false) {{ $controls }}>
                    @if ($option['icon'] ?? null)
                        <x-ui.icon :name="$option['icon']" size="sm" />
                    @endif
                    <span @class(['truncate', 'sr-only' => $option['icon-only'] ?? false])@if ($option['lang'] ?? null) lang="{{ $option['lang'] }}"@endif>{{ $option['label'] }}</span>
                </label>
            @endforeach

            {{-- The same labels in the active colour, clipped to the thumb: the text changes colour exactly where the thumb is. --}}
            <div aria-hidden="true" class="segmented-active pointer-events-none absolute inset-0 z-20 grid auto-cols-fr grid-flow-col text-foreground">
                @foreach ($options as $option)
                    <span @class(['flex min-w-0 items-center justify-center gap-1.5 font-medium', $height])>
                        @if ($option['icon'] ?? null)
                            <x-ui.icon :name="$option['icon']" size="sm" />
                        @endif
                        @unless ($option['icon-only'] ?? false)
                            <span class="truncate">{{ $option['label'] }}</span>
                        @endunless
                    </span>
                @endforeach
            </div>
        </div>
    </div>
</fieldset>
