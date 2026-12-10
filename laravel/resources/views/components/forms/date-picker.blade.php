{{--
    Date picker — a button that opens a month calendar. Month and day names
    and the first day of the week follow the page's language (Intl); no
    date library.

    <x-forms.date-picker label="Due date" wire:model.live="dueDate" :min="now()->toDateString()" />
    <x-forms.date-picker label="Birthday" name="birthday" value="1990-05-17" max="2010-12-31" />

    Props
      label, hint, required, optional, error   field wiring
      value        initial value without a model ("YYYY-MM-DD")
      min, max     first and last day that can be chosen ("YYYY-MM-DD")
      placeholder  shown while empty (default "Choose a date")
    Bound with wire:model / x-model to a "YYYY-MM-DD" string (null when
    empty). With `name`, the value is posted as a hidden input.

    Keyboard in the calendar: arrows move by day / week, Home / End to the
    week's ends, PageUp / PageDown by month (Shift: by year), Enter picks,
    Escape closes. "Today" and "Clear" (unless required) sit below.
--}}
@props([
    'label' => null,
    'hint' => null,
    'required' => false,
    'optional' => false,
    'error' => null,
    'value' => null,
    'min' => null,
    'max' => null,
    'placeholder' => null,
    'disabled' => false,
])

@php
    $field = \App\Dashboard\Forms\Field::for($attributes, $error);
    $panelId = $field->id.'-calendar';
    $name = $attributes->get('name');
@endphp

<x-forms.field :$label :for="$field->id" :$hint :error="$field->error" :$required :$optional :attributes="$attributes->only('class')">
    <div x-data="datePicker" x-modelable="value" x-id="['calendar']"
         x-on:keydown.escape="escape($event)" x-on:focusout="focusOut($event)"
         @if ($value) data-value="{{ $value }}" @endif @if ($min) data-min="{{ $min }}" @endif @if ($max) data-max="{{ $max }}" @endif
         {{ $attributes->except(['class', 'id', 'name', 'autofocus']) }}>
        <button x-ref="button" type="button" id="{{ $field->id }}" x-on:click="toggle" @disabled($disabled)
                aria-haspopup="dialog" aria-controls="{{ $panelId }}" x-bind:aria-expanded="open"
                @if ($field->error) data-invalid @endif
                {{ $attributes->only('autofocus')->merge($field->aria((bool) $hint))->class('flex h-control-md w-full items-center gap-2 rounded-md border border-input bg-card px-3 text-start text-foreground shadow-xs transition-[border-color,box-shadow] duration-fast focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/20 focus-visible:outline-none data-invalid:border-danger disabled:cursor-not-allowed disabled:bg-muted disabled:opacity-60') }}>
            <x-ui.icon name="calendar" size="sm" class="shrink-0 text-muted-foreground" />
            <span class="min-w-0 flex-1 truncate" x-show="hasValue" x-text="display"></span>
            <span class="min-w-0 flex-1 truncate text-muted-foreground" x-show="! hasValue">{{ $placeholder ?? __('dashboard.forms.choose_date') }}</span>
        </button>

        <div x-ref="panel" id="{{ $panelId }}" role="dialog" aria-label="{{ $label ?? __('dashboard.forms.choose_date') }}"
             x-show="open" x-cloak x-bind:style="panelStyle"
             x-transition:enter="transition duration-moderate ease-out" x-transition:enter-start="scale-95 opacity-0"
             x-transition:leave="transition duration-fast ease-exit" x-transition:leave-end="scale-95 opacity-0"
             class="z-(--z-dropdown) overflow-y-auto overscroll-contain rounded-lg border bg-popover p-3 text-popover-foreground shadow-md">
            @include('partials.forms.calendar-grid')

            <div class="mt-2 flex items-center justify-between border-t pt-2">
                <x-ui.button size="sm" variant="ghost" :loading="false" x-on:click="pickToday" x-bind:disabled="! todaySelectable">
                    {{ __('dashboard.forms.today') }}
                </x-ui.button>
                @unless ($required)
                    <x-ui.button size="sm" variant="ghost" :loading="false" x-on:click="clear">{{ __('dashboard.forms.clear') }}</x-ui.button>
                @endunless
            </div>
        </div>

        @if ($name)
            <input type="hidden" name="{{ $name }}" x-bind:value="hiddenValue" @disabled($disabled)>
        @endif
    </div>
</x-forms.field>
