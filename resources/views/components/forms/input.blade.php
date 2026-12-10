{{--
    Text input. With `label` it renders the whole field (label, hint,
    validation error) wired to its wire:model path.

    <x-forms.input label="Email" type="email" wire:model.live.blur="form.email" required />
    <x-forms.input label="Website" prefix="https://" wire:model="form.website" />
    <x-forms.input icon="search" placeholder="Search…" clearable wire:model.live.debounce.250ms="search" />
    <x-forms.input label="Price" suffix="EUR" type="text" inputmode="decimal" />

    Props
      label, hint, required, optional, error (overrides the validation bag)
      size            sm | md | lg (control heights)
      icon / icon-trailing, prefix / suffix (text add-ons)
      busy            a Livewire target: while it runs (after a short delay) the icon turns into a spinner
      clearable       × button when there is text
      shortcut        focuses the input from anywhere, shown while empty ("/" or "mod+k")
    `class` goes on the field wrapper (layout: widths, flex); every other
    attribute goes to the <input>.
    Slots: leading, trailing (custom add-ons inside the frame), after (under it).
--}}
@props([
    'label' => null,
    'hint' => null,
    'required' => false,
    'optional' => false,
    'error' => null,
    'size' => 'md',
    'icon' => null,
    'iconTrailing' => null,
    'prefix' => null,
    'suffix' => null,
    'clearable' => false,
    'shortcut' => null,
    'busy' => null,
    'type' => 'text',
])

@php
    $field = \App\Dashboard\Forms\Field::for($attributes, $error);
    $heights = ['sm' => 'h-control-sm', 'md' => 'h-control-md', 'lg' => 'h-control-lg'];
    $interactive = $clearable || $shortcut;
@endphp

{{-- Always wrapped: the field shows label, hint and error only when there are any. --}}
<x-forms.field :$label :for="$field->id" :$hint :error="$field->error" :$required :$optional :attributes="$attributes->only('class')">
<div @if ($interactive) x-data="textField" @if ($shortcut) data-shortcut="{{ $shortcut }}" @endif @endif
     @if ($field->error) data-invalid @endif
     @class([
        'group/input relative flex w-full items-center rounded-md border border-input bg-card text-foreground shadow-xs',
        'transition-[border-color,box-shadow] duration-fast',
        'focus-within:border-ring focus-within:ring-3 focus-within:ring-ring/20',
        'data-invalid:border-danger data-invalid:focus-within:ring-danger/20',
        'has-disabled:cursor-not-allowed has-disabled:bg-muted has-disabled:opacity-60',
        $heights[$size] ?? $heights['md'],
     ])>
    @isset($leading)
        {{ $leading }}
    @endisset

    @if ($prefix)
        <span class="flex h-full shrink-0 items-center border-e bg-muted px-3 text-muted-foreground first:rounded-s-md">{{ $prefix }}</span>
    @endif

    @if ($icon && $busy)
        <x-ui.icon :name="$icon" size="sm" wire:loading.delay.short.remove wire:target="{{ $busy }}" class="pointer-events-none ms-3 text-muted-foreground" />
        <x-feedback.spinner size="sm" wire:loading.delay.short.block wire:target="{{ $busy }}" class="hidden ms-3 text-muted-foreground" />
    @elseif ($icon)
        <x-ui.icon :name="$icon" size="sm" class="pointer-events-none ms-3 text-muted-foreground" />
    @endif

    <input type="{{ $type }}" id="{{ $field->id }}"
           @if ($field->name() && ! $attributes->has('name')) name="{{ $field->name() }}" @endif
           @if ($required) required @endif
           @if ($interactive) x-ref="input" @endif
           {{ $attributes->except('class')->merge($field->aria((bool) $hint))->class([
               'h-full w-full min-w-0 bg-transparent px-3 outline-none placeholder:text-muted-foreground disabled:cursor-not-allowed',
               '[&::-webkit-search-cancel-button]:hidden',
               'ps-2' => $icon,
           ]) }}>

    @if ($clearable)
        <button type="button" x-show="filled" x-cloak x-on:click="clear" aria-label="{{ __('dashboard.forms.clear') }}"
                class="me-1.5 grid size-6 shrink-0 place-items-center rounded-sm text-muted-foreground transition-colors hover:bg-subtle hover:text-foreground">
            <x-ui.icon name="x" size="sm" />
        </button>
    @endif

    @if ($shortcut)
        <x-ui.kbd :keys="$shortcut" x-show="empty" class="pointer-events-none me-2 shrink-0" />
    @endif

    @if ($iconTrailing)
        <x-ui.icon :name="$iconTrailing" size="sm" class="pointer-events-none me-3 text-muted-foreground" />
    @endif

    @if ($suffix)
        <span class="flex h-full shrink-0 items-center border-s bg-muted px-3 text-muted-foreground last:rounded-e-md">{{ $suffix }}</span>
    @endif

    @isset($trailing)
        {{ $trailing }}
    @endisset
</div>

@isset($after)
    {{ $after }}
@endisset
</x-forms.field>
