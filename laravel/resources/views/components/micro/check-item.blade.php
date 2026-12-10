{{--
    Check item — a task to tick off. Checking it springs: the box swells and
    settles, the colour fills it, the tick draws in, and the label dims with
    a line across it. A native checkbox underneath: wire:model, forms,
    keyboard and screen readers work as usual, with no JavaScript.

    <x-micro.check-item label="Invite your team" wire:model.live="tasks.team" />
    <x-micro.check-item label="Weekly digest" description="Every Monday at 9:00" :strike="false" name="digest" checked />

    Props: label (or the slot), description, strike (dim and cross out when
    checked, default true). Other attributes go to the checkbox (checked,
    disabled, name, value, wire:model…); `class` and wire:key go to the row.
--}}
@props([
    'label' => null,
    'description' => null,
    'strike' => true,
])

@php
    $field = \App\Dashboard\Forms\Field::for($attributes);
    $descriptionId = $description ? $field->id.'-description' : null;
@endphp

<label for="{{ $field->id }}" @if ($strike) data-strike @endif
       {{ $attributes->only(['class', 'wire:key'])->class('check-item group/check -mx-2 flex cursor-pointer items-start gap-3 rounded-lg px-2 py-2 hover:bg-subtle has-disabled:cursor-not-allowed has-disabled:opacity-60') }}>
    <input type="checkbox" id="{{ $field->id }}"
           @if ($field->name() && ! $attributes->has('name')) name="{{ $field->name() }}" @endif
           @if ($descriptionId) aria-describedby="{{ $descriptionId }}" @endif
           {{ $attributes->except(['class', 'wire:key'])->class('peer sr-only') }}>
    <span aria-hidden="true"
          class="check-item-box relative mt-px grid size-5 shrink-0 place-items-center overflow-hidden rounded-md bg-card peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-ring">
        <span class="check-item-fill absolute inset-0 rounded-[inherit] bg-primary"></span>
        <svg viewBox="0 0 20 20" fill="none" class="check-item-tick relative size-3.5 text-primary-foreground">
            <path d="M4.5 10.5l3.5 3.5 7.5-8" pathLength="1" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
    </span>
    <span class="min-w-0 pt-px">
        <span class="check-item-label text-sm font-medium">{{ $label ?? $slot }}</span>
        @if ($description)
            <span id="{{ $descriptionId }}" class="block text-xs text-muted-foreground">{{ $description }}</span>
        @endif
    </span>
</label>
