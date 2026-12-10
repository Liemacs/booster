{{--
    Date range picker — two months side by side (one on phones) and presets.
    The first day picked starts the range, the second ends it and applies it.

    <x-forms.date-range-picker label="Period" wire:model.live="period" presets />
    <x-forms.date-range-picker label="Stay" :presets="['this_month', 'last_month']" min="2026-01-01" />

    Props
      label, hint, required, optional, error   field wiring
      presets      true (all) or a list of: today, yesterday, last_7_days,
                   last_30_days, this_month, last_month, this_year
      value        initial range without a model: ['start' => …, 'end' => …]
      min, max     bounds ("YYYY-MM-DD")
      placeholder  shown while empty (default "Choose dates")
    Bound with wire:model / x-model to ['start' => 'YYYY-MM-DD', 'end' => 'YYYY-MM-DD'].
    With `name`, posted as name[start] and name[end].
--}}
@props([
    'label' => null,
    'hint' => null,
    'required' => false,
    'optional' => false,
    'error' => null,
    'presets' => false,
    'value' => null,
    'min' => null,
    'max' => null,
    'placeholder' => null,
    'disabled' => false,
])

@php
    // Validation usually targets period.start / period.end.
    $model = \App\Dashboard\Forms\Field::model($attributes);
    $error ??= $model ? \App\Dashboard\Forms\Field::errorFor($model.'.start') ?? \App\Dashboard\Forms\Field::errorFor($model.'.end') : null;
    $field = \App\Dashboard\Forms\Field::for($attributes, $error);
    $panelId = $field->id.'-calendar';
    $name = $attributes->get('name');
    $allPresets = ['today', 'yesterday', 'last_7_days', 'last_30_days', 'this_month', 'last_month', 'this_year'];
    $presetKeys = $presets === true ? $allPresets : array_values(array_intersect((array) $presets, $allPresets));
@endphp

<x-forms.field :$label :for="$field->id" :$hint :error="$field->error" :$required :$optional :attributes="$attributes->only('class')">
    <div x-data="dateRangePicker" x-modelable="range" x-id="['calendar']" data-months="2"
         x-on:keydown.escape="escape($event)" x-on:focusout="focusOut($event)"
         @if ($value) data-start="{{ $value['start'] ?? '' }}" data-end="{{ $value['end'] ?? '' }}" @endif
         @if ($min) data-min="{{ $min }}" @endif @if ($max) data-max="{{ $max }}" @endif
         {{ $attributes->except(['class', 'id', 'name', 'autofocus']) }}>
        <button x-ref="button" type="button" id="{{ $field->id }}" x-on:click="toggle" @disabled($disabled)
                aria-haspopup="dialog" aria-controls="{{ $panelId }}" x-bind:aria-expanded="open"
                @if ($field->error) data-invalid @endif
                {{ $attributes->only('autofocus')->merge($field->aria((bool) $hint))->class('flex h-control-md w-full items-center gap-2 rounded-md border border-input bg-card px-3 text-start text-foreground shadow-xs transition-[border-color,box-shadow] duration-fast focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/20 focus-visible:outline-none data-invalid:border-danger disabled:cursor-not-allowed disabled:bg-muted disabled:opacity-60') }}>
            <x-ui.icon name="calendar" size="sm" class="shrink-0 text-muted-foreground" />
            <span class="min-w-0 flex-1 truncate" x-show="hasValue" x-text="display"></span>
            <span class="min-w-0 flex-1 truncate text-muted-foreground" x-show="! hasValue">{{ $placeholder ?? __('dashboard.forms.choose_range') }}</span>
        </button>

        <div x-ref="panel" id="{{ $panelId }}" role="dialog" aria-label="{{ $label ?? __('dashboard.forms.choose_range') }}"
             x-show="open" x-cloak x-bind:style="panelStyle"
             x-transition:enter="transition duration-moderate ease-out" x-transition:enter-start="scale-95 opacity-0"
             x-transition:leave="transition duration-fast ease-exit" x-transition:leave-end="scale-95 opacity-0"
             class="z-(--z-dropdown) overflow-y-auto overscroll-contain rounded-lg border bg-popover p-3 text-popover-foreground shadow-md">
            <div class="flex flex-col gap-3 sm:flex-row">
                @if ($presetKeys)
                    <ul class="flex flex-wrap gap-1 border-b pb-3 sm:w-36 sm:shrink-0 sm:flex-col sm:flex-nowrap sm:border-e sm:border-b-0 sm:pe-3 sm:pb-0">
                        @foreach ($presetKeys as $key)
                            <li>
                                <button type="button" data-preset="{{ $key }}" x-on:click="preset($event)"
                                        class="w-full rounded-md px-2 py-1.5 text-start text-sm whitespace-nowrap transition-colors hover:bg-subtle">
                                    {{ __('dashboard.forms.presets.'.$key) }}
                                </button>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <div class="min-w-0">
                    @include('partials.forms.calendar-grid')

                    <div class="mt-2 flex min-h-8 items-center justify-between gap-3 border-t pt-2">
                        <p class="text-xs text-muted-foreground" aria-live="polite">
                            <span x-show="choosingEnd">{{ __('dashboard.forms.choose_end') }}</span>
                        </p>
                        @unless ($required)
                            <x-ui.button size="sm" variant="ghost" :loading="false" x-on:click="clear" x-show="hasValue">{{ __('dashboard.forms.clear') }}</x-ui.button>
                        @endunless
                    </div>
                </div>
            </div>
        </div>

        @if ($name)
            <input type="hidden" name="{{ $name }}[start]" x-bind:value="hiddenStart" @disabled($disabled)>
            <input type="hidden" name="{{ $name }}[end]" x-bind:value="hiddenEnd" @disabled($disabled)>
        @endif
    </div>
</x-forms.field>
