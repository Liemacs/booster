{{--
    Combobox — one value, found by typing. Local options are filtered in
    the browser (case and diacritics ignored); with `search` the Livewire
    component filters them on the server.

    <x-forms.combobox label="Country" wire:model="country" placeholder="Search a country"
                      :options="['md' => 'Moldova', 'ro' => 'Romania', …]" />

    Server search: $ownerQuery receives the typed text, ownerOptions() returns the matches.
    <x-forms.combobox label="Owner" wire:model="ownerId" search="ownerQuery" :display="$owner?->name"
                      :options="$this->ownerOptions" clearable />

    Props
      label, hint, required, optional, error   field wiring
      options      value => label, or value => ['label' => …, 'description' => …]
      placeholder  shown while empty
      value        initial value without a model
      search       Livewire property that receives the typed text (debounced)
      display      label of the current value when it is not among the options (server search)
      clearable    × button to empty the field
      disabled     nothing can be chosen (and nothing is posted)
    Bound with wire:model / x-model. With `name`, the value is posted as a hidden input.
--}}
@props([
    'label' => null,
    'hint' => null,
    'required' => false,
    'optional' => false,
    'error' => null,
    'options' => [],
    'placeholder' => null,
    'value' => null,
    'search' => null,
    'display' => null,
    'clearable' => false,
    'disabled' => false,
])

@php
    $field = \App\Dashboard\Forms\Field::for($attributes, $error);
    $listId = $field->id.'-listbox';
    $name = $attributes->get('name');
@endphp

<x-forms.field :$label :for="$field->id" :$hint :error="$field->error" :$required :$optional :attributes="$attributes->only('class')">
    <div x-data="combobox" x-modelable="value" data-match-width data-max-height="288"
         @if ($value !== null) data-value="{{ $value }}" @endif
         @if ($display !== null) data-display="{{ $display }}" @endif
         @if ($search) data-search="{{ $search }}" @endif
         {{ $attributes->except(['class', 'id', 'name', 'placeholder', 'autofocus']) }}>
        <div x-ref="control" @if ($field->error) data-invalid @endif
             class="relative flex h-control-md w-full items-center rounded-md border border-input bg-card text-foreground shadow-xs transition-[border-color,box-shadow] duration-fast focus-within:border-ring focus-within:ring-3 focus-within:ring-ring/20 data-invalid:border-danger data-invalid:focus-within:ring-danger/20 has-disabled:cursor-not-allowed has-disabled:bg-muted has-disabled:opacity-60">
            <input x-ref="input" id="{{ $field->id }}" type="text" role="combobox" autocomplete="off"
                   aria-autocomplete="list" aria-controls="{{ $listId }}" aria-haspopup="listbox"
                   x-bind:aria-expanded="open" x-bind:aria-activedescendant="activeDescendant"
                   x-on:input="onInput($event)" x-on:keydown="onKeydown($event)" x-on:click="show" x-on:blur="onBlur"
                   @if ($required) required @endif @disabled($disabled)
                   {{ $attributes->only(['placeholder', 'autofocus'])->merge(['placeholder' => $placeholder])->merge($field->aria((bool) $hint))->class('h-full w-full min-w-0 bg-transparent ps-3 pe-9 outline-none placeholder:text-muted-foreground') }}>

            @if ($clearable)
                <button type="button" x-show="hasValue" x-cloak x-on:click="clear" aria-label="{{ __('dashboard.forms.clear') }}" @disabled($disabled)
                        class="absolute end-7 grid size-6 place-items-center rounded-sm text-muted-foreground transition-colors hover:bg-subtle hover:text-foreground">
                    <x-ui.icon name="x" size="sm" />
                </button>
            @endif
            <x-ui.icon name="chevron-up-down" size="sm" class="pointer-events-none absolute end-3 text-muted-foreground" />
        </div>

        <ul x-ref="panel" id="{{ $listId }}" role="listbox" @if ($label) aria-label="{{ $label }}" @endif
            x-show="open" x-cloak x-bind:style="panelStyle" tabindex="-1"
            x-transition:enter="transition-opacity duration-fast ease-out" x-transition:enter-start="opacity-0"
            x-transition:leave="transition-opacity duration-instant ease-exit" x-transition:leave-end="opacity-0"
            class="z-(--z-dropdown) overflow-y-auto overscroll-contain rounded-lg border bg-popover p-1 text-popover-foreground shadow-md">
            @include('partials.forms.listbox-options', ['options' => $options, 'listId' => $listId, 'search' => $search])
        </ul>

        @if ($name)
            <input type="hidden" name="{{ $name }}" x-bind:value="hiddenValue" @disabled($disabled)>
        @endif
    </div>
</x-forms.field>
