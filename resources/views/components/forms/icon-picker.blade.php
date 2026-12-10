{{--
    Icon picker — a field whose value is an icon name ("user-plus"). It opens
    a grid of the icon set with a search box: type to filter (every word must
    match, "plus user" finds user-plus), arrows move in the grid, Enter picks.
    The grid draws the icons from one cached sprite (route dashboard.icons),
    so a page with several pickers does not repeat the SVGs.

    <x-forms.icon-picker label="Menu icon" wire:model="icon" />
    <x-forms.icon-picker label="Category icon" name="icon" value="folder" clearable
                         :icons="['folder', 'tag', 'star', 'bell', 'calendar']" />

    Props
      label, hint, required, optional, error   field wiring
      value        initial icon without a model
      icons        the names offered (default: the whole outline set)
      placeholder  shown while empty
      clearable    × button to empty the field
    Bound with wire:model / x-model. With `name`, the value is posted as a hidden input.
--}}
@props([
    'label' => null,
    'hint' => null,
    'required' => false,
    'optional' => false,
    'error' => null,
    'value' => null,
    'icons' => null,
    'placeholder' => null,
    'clearable' => false,
    'disabled' => false,
])

@php
    $field = \App\Dashboard\Forms\Field::for($attributes, $error);
    $id = $field->id;
    $gridId = $id.'-grid';
    $name = $attributes->get('name');
    $icons = array_values($icons ?? \App\View\Components\Ui\Icon::names());
    $value = $value !== null && in_array($value, $icons, true) ? $value : null;
    $placeholder ??= __('dashboard.forms.choose_icon');
    $sprite = \App\Dashboard\Support\IconSprite::url();
    $humanize = fn (string $icon) => \Illuminate\Support\Str::ucfirst(str_replace('-', ' ', $icon));
@endphp

<x-forms.field :$label :for="$id" :$hint :error="$field->error" :$required :$optional :attributes="$attributes->only('class')">
    <div x-data="iconPicker" x-modelable="value" x-on:focusout="onFocusout($event)" data-placement="bottom-start" data-max-height="352"
         data-icons="{{ json_encode($icons) }}" data-sprite="{{ $sprite }}" data-placeholder="{{ $placeholder }}"
         @if ($value !== null) data-value="{{ $value }}" @endif
         {{ $attributes->except(['class', 'id', 'name']) }}>
        <div class="relative">
            {{-- Named "Label, Icon name": a <label for> alone would hide the value from screen readers. --}}
            <button x-ref="control" type="button" id="{{ $id }}" aria-haspopup="listbox" aria-controls="{{ $gridId }}"
                    @if ($label) aria-labelledby="{{ $id }}-name {{ $id }}-value" @endif
                    x-bind:aria-expanded="open" x-on:click="toggle" x-on:keydown="onTriggerKeydown($event)" @disabled($disabled)
                    @if ($field->error) data-invalid @endif
                    {{ new \Illuminate\View\ComponentAttributeBag($field->aria((bool) $hint)) }}
                    class="flex h-control-md w-full items-center gap-2.5 rounded-md border border-input bg-card ps-1.5 pe-9 text-start text-foreground shadow-xs transition-[border-color,box-shadow] duration-fast focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/20 focus-visible:outline-none aria-expanded:border-ring data-invalid:border-danger data-invalid:focus-visible:ring-danger/20 disabled:cursor-not-allowed disabled:bg-muted disabled:opacity-60">
                <span class="grid size-7 shrink-0 place-items-center rounded-sm bg-muted text-foreground" aria-hidden="true">
                    <svg x-ref="preview" class="size-4" x-show="hasValue" @if ($value === null) style="display: none" @endif focusable="false">
                        <use x-bind:href="hrefFor(value)" @if ($value !== null) href="{{ $sprite.$value }}" @endif></use>
                    </svg>
                    <x-ui.icon name="grid" size="sm" class="text-muted-foreground" x-show="! hasValue" :style="$value !== null ? 'display: none' : null" />
                </span>
                @if ($label)
                    <span id="{{ $id }}-name" class="sr-only">{{ $label }},</span>
                @endif
                <span x-ref="value" id="{{ $id }}-value" x-text="display" x-bind:class="valueClass" @class(['truncate text-sm', 'text-muted-foreground' => $value === null])>{{ $value !== null ? $humanize($value) : $placeholder }}</span>
            </button>

            @if ($clearable)
                <button type="button" x-show="hasValue" x-cloak x-on:click="clear" aria-label="{{ __('dashboard.forms.clear') }}" @disabled($disabled)
                        class="absolute end-7 top-1/2 grid size-6 -translate-y-1/2 place-items-center rounded-sm text-muted-foreground transition-colors hover:bg-subtle hover:text-foreground">
                    <x-ui.icon name="x" size="sm" />
                </button>
            @endif
            <x-ui.icon name="chevron-up-down" size="sm" class="pointer-events-none absolute end-3 top-1/2 -translate-y-1/2 text-muted-foreground" />
        </div>

        <div x-ref="panel" x-show="open" x-cloak x-bind:style="panelStyle" x-on:keydown.escape="escape($event)" x-on:mousedown="onPanelMousedown($event)"
             x-transition:enter="transition duration-moderate ease-out" x-transition:enter-start="scale-95 opacity-0"
             x-transition:leave="transition duration-fast ease-exit" x-transition:leave-end="scale-95 opacity-0"
             class="z-(--z-dropdown) flex w-[min(20rem,calc(100vw-1rem))] flex-col overflow-y-auto overscroll-contain [scrollbar-gutter:stable] rounded-lg border bg-popover text-popover-foreground shadow-md">
            <div class="sticky top-0 z-10 border-b bg-popover p-2">
                <div class="relative">
                    <x-ui.icon name="search" size="sm" class="pointer-events-none absolute start-2.5 top-1/2 -translate-y-1/2 text-muted-foreground" />
                    <input x-ref="search" type="text" role="combobox" autocomplete="off" spellcheck="false"
                           aria-autocomplete="list" aria-controls="{{ $gridId }}" aria-expanded="true"
                           aria-label="{{ __('dashboard.forms.search_icons') }}" placeholder="{{ __('dashboard.forms.search_icons') }}"
                           x-bind:aria-activedescendant="activeDescendant" x-model="query" x-on:keydown="onSearchKeydown($event)"
                           class="h-control-sm w-full rounded-md border border-input bg-card ps-8 pe-2 text-sm outline-none placeholder:text-muted-foreground focus:border-ring focus:ring-3 focus:ring-ring/20">
                </div>
            </div>

            <div class="relative p-2">
                <span x-ref="highlight" aria-hidden="true" x-bind:style="highlightStyle"
                      class="icon-picker-highlight pointer-events-none absolute left-0 top-0 rounded-md bg-subtle"></span>
                <div x-ref="grid" id="{{ $gridId }}" role="listbox" @if ($label) aria-label="{{ $label }}" @endif
                     class="relative grid grid-cols-8 gap-0.5">
                    <template x-for="icon in shown" :key="icon">
                        <div role="option" x-bind="option" x-bind:id="optionId(icon)" x-bind:data-icon="icon"
                             x-bind:aria-label="humanize(icon)" x-bind:aria-selected="String(icon === value)"
                             class="grid aspect-square scroll-mt-14 scroll-mb-11 cursor-default place-items-center rounded-md text-foreground aria-selected:text-primary-ink aria-selected:ring-2 aria-selected:ring-primary aria-selected:ring-inset">
                            <svg class="size-4.5" aria-hidden="true" focusable="false"><use x-bind:href="hrefFor(icon)"></use></svg>
                        </div>
                    </template>
                </div>
                <p x-show="shown.length === 0" x-cloak class="px-2 py-6 text-center text-sm text-muted-foreground">{{ __('dashboard.forms.no_results') }}</p>
            </div>

            <div class="sticky bottom-0 flex h-9 shrink-0 items-center gap-2 border-t bg-popover px-3 text-xs text-muted-foreground">
                <span class="truncate font-medium text-foreground" x-text="footerName"></span>
                <span class="ms-auto shrink-0 tabular-nums" x-text="countLabel" aria-hidden="true"></span>
            </div>
        </div>

        @if ($name)
            <input type="hidden" name="{{ $name }}" @disabled($disabled) x-bind:value="value ?? ''" @if ($value !== null) value="{{ $value }}" @endif>
        @endif
    </div>
</x-forms.field>
