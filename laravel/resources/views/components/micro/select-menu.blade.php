{{--
    Select menu — a compact select for toolbars: a chip with the current
    value, a menu that grows from its corner, one highlight that glides
    from row to row. Press, drag onto an option and let go to pick it in
    one move; or click, or use the keyboard (↓ ↑ Home End PageUp PageDown,
    typing jumps to an option, Enter / Space pick, Escape closes).

    <x-micro.select-menu label="Group by" wire:model.live="group" :options="['none' => 'None', 'status' => 'Status', 'team' => 'Team']" />
    <x-micro.select-menu label="Rows per page" label-position="outside" wire:model.live="perPage" :options="[10 => '10', 25 => '25', 50 => '50']" />
    <x-micro.select-menu label="Sort" label-position="hidden" name="sort" value="new" :options="['new' => ['label' => 'Newest', 'icon' => 'sort-desc'], 'old' => 'Oldest']" />

    Props
      label           what is chosen (always the accessible name)
      label-position  inside (default: "Label: value" in the chip) | outside | hidden
      options         value => label, or value => [label, icon, disabled, lang]
                      (lang: the label's language, when it differs from the page's)
      value           the choice without Livewire; placeholder shows while there is none
      align           start | end — which edge of the chip the menu lines up with
      size            sm (default: a chip) | md (as tall and square as a button: beside them in a toolbar)
      disabled        nothing can be chosen (and nothing is posted)
    Bound with wire:model / x-model; with `name` a hidden input posts the value.
--}}
@props([
    'label' => null,
    'labelPosition' => 'inside',
    'options' => [],
    'value' => null,
    'placeholder' => null,
    'align' => 'start',
    'size' => 'sm',
    'disabled' => false,
])

@php
    $field = \App\Dashboard\Forms\Field::for($attributes);
    $id = $field->id;
    $listId = $id.'-listbox';
    $name = $attributes->get('name');
    $options = collect($options)->mapWithKeys(fn ($option, $key) => [(string) $key => is_array($option) ? $option : ['label' => (string) $option]])->all();
    $current = $value !== null && isset($options[(string) $value]) ? $options[(string) $value]['label'] : null;
    $currentLang = $value !== null ? ($options[(string) $value]['lang'] ?? null) : null;
    $placeholder ??= __('dashboard.forms.choose');
@endphp

<div x-data="selectMenu" x-modelable="value" data-placement="bottom-{{ $align === 'end' ? 'end' : 'start' }}" data-offset="6" data-max-height="288"
     data-placeholder="{{ $placeholder }}" @if ($value !== null) data-value="{{ $value }}" @endif
     {{ $attributes->except(['id', 'name'])->class('inline-flex items-center gap-2') }}>
    @if ($label && $labelPosition === 'outside')
        <span id="{{ $id }}-label" class="text-sm text-muted-foreground">{{ $label }}</span>
    @elseif ($label && $labelPosition === 'hidden')
        <span id="{{ $id }}-label" class="sr-only">{{ $label }}</span>
    @endif

    <button x-ref="control" type="button" id="{{ $id }}" @disabled($disabled) role="combobox" aria-haspopup="listbox" aria-controls="{{ $listId }}"
            aria-labelledby="{{ $id }}-label {{ $id }}-value" x-bind:aria-expanded="open" x-bind:aria-activedescendant="activeDescendant"
            x-on:keydown="onKeydown($event)" x-on:pointerdown="onPress($event)" x-on:click="onClick" x-on:blur="onBlur($event)"
            @class([
                'inline-flex max-w-full items-center gap-1.5 border border-input bg-card ps-3 pe-2 text-sm font-medium text-foreground shadow-xs transition-colors duration-fast hover:bg-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring disabled:cursor-not-allowed disabled:bg-muted disabled:opacity-60',
                $size === 'md' ? 'h-control-md rounded-md' : 'h-control-sm rounded-full',
            ])>
        @if ($label && $labelPosition === 'inside')
            <span id="{{ $id }}-label" class="shrink-0 font-normal text-muted-foreground">{{ $label }}:</span>
        @endif
        <span x-ref="value" id="{{ $id }}-value" x-text="display" @if ($currentLang) lang="{{ $currentLang }}" @endif @class(['truncate', 'text-muted-foreground' => $current === null])>{{ $current ?? $placeholder }}</span>
        <x-ui.icon name="chevron-down" size="sm" class="shrink-0 text-muted-foreground transition-transform duration-fast" x-bind:class="chevronClass" />
    </button>

    <div x-ref="panel" id="{{ $listId }}" role="listbox" aria-labelledby="{{ $id }}-label" tabindex="-1"
         x-show="open" x-cloak x-bind:style="panelStyle"
         x-transition:enter="transition duration-moderate ease-out" x-transition:enter-start="scale-95 opacity-0"
         x-transition:leave="transition duration-fast ease-exit" x-transition:leave-end="scale-95 opacity-0"
         class="z-(--z-dropdown) min-w-44 overflow-y-auto overscroll-contain rounded-lg border bg-popover p-1 text-popover-foreground shadow-md">
        <div class="relative">
            <span x-ref="highlight" aria-hidden="true" x-bind:style="highlightStyle" x-bind:data-instant="highlightInstant"
                  class="select-menu-highlight pointer-events-none absolute inset-x-0 top-0 rounded-md bg-subtle"></span>
            @foreach ($options as $optionValue => $option)
                <div role="option" id="{{ $listId }}-{{ $loop->index }}" data-value="{{ $optionValue }}" data-label="{{ $option['label'] }}"
                     x-bind="option" @if ($option['disabled'] ?? false) aria-disabled="true" @endif @if ($option['lang'] ?? null) lang="{{ $option['lang'] }}" @endif
                     class="group/option relative flex cursor-default select-none items-center gap-2 rounded-md py-1.5 ps-2 pe-8 text-sm aria-disabled:opacity-50">
                    @if ($option['icon'] ?? null)
                        <x-ui.icon :name="$option['icon']" size="sm" class="shrink-0 text-muted-foreground" />
                    @endif
                    <span class="truncate">{{ $option['label'] }}</span>
                    <x-ui.icon name="check" size="sm" class="absolute end-2 hidden text-primary-ink group-aria-selected/option:block" />
                </div>
            @endforeach
        </div>
    </div>

    @if ($name)
        <input type="hidden" name="{{ $name }}" @disabled($disabled) x-bind:value="value ?? ''" @if ($value !== null) value="{{ $value }}" @endif>
    @endif
</div>
