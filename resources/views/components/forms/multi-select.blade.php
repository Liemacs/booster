{{--
    Multi-select — several values from a list, shown as chips; the list
    filters as you type (case and diacritics ignored).

    <x-forms.multi-select label="Tags" wire:model.live="tags" placeholder="Add tags"
                          :options="['design' => 'Design', 'backend' => 'Backend', 'qa' => 'QA']" />

    <x-forms.multi-select label="Reviewers" wire:model="reviewers" :max="3"
                          :options="[12 => ['label' => 'Ana Popescu', 'description' => 'ana@example.com'], …]" />

    Props
      label, hint, required, optional, error   field wiring, as for every control
      options      value => label, or value => ['label' => …, 'description' => …]
      placeholder  shown while nothing is chosen
      value        initial selection without a model (array)
      max          how many can be chosen
      search       a Livewire property that receives the typed text (server-side filtering)
    Bound with wire:model / x-model to an array. With `name` (classic forms)
    each value is posted as name[].

    Keyboard: ↓ ↑ move, Enter adds or removes, Backspace in the empty
    search removes the last chip, Escape closes.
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
    'max' => null,
    'search' => null,
    'disabled' => false,
])

@php
    // Errors on the array itself (min, max) or on one of its values (tags.2).
    $model = \App\Dashboard\Forms\Field::model($attributes);
    $error ??= $model ? \App\Dashboard\Forms\Field::errorFor($model) ?? \App\Dashboard\Forms\Field::errorFor($model.'.*') : null;
    $field = \App\Dashboard\Forms\Field::for($attributes, $error);
    $listId = $field->id.'-listbox';
    $name = $attributes->get('name');
@endphp

<x-forms.field :$label :for="$field->id" :$hint :error="$field->error" :$required :$optional :attributes="$attributes->only('class')">
    <div x-data="multiSelect" x-modelable="selected" data-match-width data-max-height="288"
         data-placeholder="{{ $placeholder }}" data-remove-label="{{ __('dashboard.forms.remove', ['label' => ':label']) }}"
         @if ($max) data-max="{{ $max }}" @endif
         @if ($search) data-search="{{ $search }}" @endif
         @if ($value !== null) data-selected="{{ json_encode(array_map('strval', (array) $value)) }}" @endif
         @if ($disabled) aria-disabled="true" @endif
         {{ $attributes->except(['class', 'id', 'name', 'placeholder', 'autofocus']) }}>
        <div x-ref="control" x-on:click="focusInput" @if ($field->error) data-invalid @endif
             class="flex min-h-control-md w-full cursor-text flex-wrap items-center gap-1 rounded-md border border-input bg-card py-1 ps-1.5 pe-2 text-foreground shadow-xs transition-[border-color,box-shadow] duration-fast focus-within:border-ring focus-within:ring-3 focus-within:ring-ring/20 data-invalid:border-danger data-invalid:focus-within:ring-danger/20 has-disabled:cursor-not-allowed has-disabled:bg-muted has-disabled:opacity-60">
            <div class="contents" wire:ignore>
                <template x-for="value in values" :key="value">
                    <span class="inline-flex h-6 max-w-full items-center gap-0.5 rounded-sm bg-subtle ps-2 text-sm">
                        <span class="truncate" x-text="labelFor(value)"></span>
                        <button type="button" tabindex="-1" x-on:click.stop="remove(value)" x-bind:aria-label="removeLabel(value)" @disabled($disabled)
                                class="grid size-6 shrink-0 place-items-center rounded-sm text-muted-foreground transition-colors hover:bg-subtle-hover hover:text-foreground">
                            <x-ui.icon name="x" size="xs" />
                        </button>
                    </span>
                </template>
            </div>

            <input x-ref="input" id="{{ $field->id }}" type="text" role="combobox" autocomplete="off"
                   aria-autocomplete="list" aria-controls="{{ $listId }}" aria-haspopup="listbox"
                   x-bind:aria-expanded="open" x-bind:aria-activedescendant="activeDescendant" x-bind:placeholder="placeholder"
                   x-on:input="onInput($event)" x-on:keydown="onKeydown($event)" x-on:click="show" x-on:blur="close" @disabled($disabled)
                   {{ $attributes->only('autofocus')->merge($field->aria((bool) $hint))->class('h-6 min-w-20 flex-1 bg-transparent px-1 outline-none placeholder:text-muted-foreground') }}>

            <x-ui.icon name="chevron-up-down" size="sm" class="pointer-events-none ms-auto shrink-0 text-muted-foreground" />
        </div>

        <ul x-ref="panel" id="{{ $listId }}" role="listbox" aria-multiselectable="true" @if ($label) aria-label="{{ $label }}" @endif
            x-show="open" x-cloak x-bind:style="panelStyle" tabindex="-1"
            x-transition:enter="transition-opacity duration-fast ease-out" x-transition:enter-start="opacity-0"
            x-transition:leave="transition-opacity duration-instant ease-exit" x-transition:leave-end="opacity-0"
            class="z-(--z-dropdown) overflow-y-auto overscroll-contain rounded-lg border bg-popover p-1 text-popover-foreground shadow-md">
            @include('partials.forms.listbox-options', ['options' => $options, 'listId' => $listId, 'search' => $search])
        </ul>

        @if ($name)
            <template x-for="value in values" :key="value">
                <input type="hidden" name="{{ $name }}[]" x-bind:value="value" @disabled($disabled)>
            </template>
        @endif
    </div>
</x-forms.field>
