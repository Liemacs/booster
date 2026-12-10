{{--
    Radio — one option of a choice (native radio; arrow keys move between
    options of the same name). The inner dot springs in when selected.

    <x-forms.radio label="Monthly" value="monthly" wire:model="form.billing" />
    <x-forms.radio label="Pro" description="€29 per seat" value="pro" wire:model="form.plan" variant="card" />

    Usually rendered by <x-forms.radio-group>. Props: label, description,
    variant (default | card), reason (why it is disabled).
--}}
@props([
    'label' => null,
    'description' => null,
    'reason' => null,
    'variant' => 'default',
])

@php
    $field = \App\Dashboard\Forms\Field::for($attributes);
    $value = (string) $attributes->get('value', '');
    $id = $attributes->get('id') ?? $field->id.'-'.Str::slug($value);
    $disabled = in_array($attributes->get('disabled'), [true, 'true', 'disabled', ''], true);
    $descriptionId = ($description || $reason) ? $id.'-description' : null;
@endphp

<x-forms.choice :for="$id" :$label :$description :$reason :$descriptionId :$variant :$disabled :attributes="$attributes->only('class')">
    <x-slot:control>
        <span class="group/radio relative grid size-4 place-items-center">
            <input type="radio" id="{{ $id }}"
                   {{-- Radios of one choice must share a name (single selection, arrow keys). --}}
                   @if ($field->model && ! $attributes->has('name')) name="{{ $field->model }}" @endif
                   @if ($descriptionId) aria-describedby="{{ $descriptionId }}" @endif
                   {{ $attributes->except(['id', 'class'])->class([
                       'peer size-4 appearance-none rounded-full border border-control bg-card shadow-xs',
                       'transition-[background-color,border-color] duration-fast',
                       'checked:border-primary checked:bg-primary disabled:cursor-not-allowed',
                   ]) }}>
            <span aria-hidden="true"
                  class="pointer-events-none absolute size-1.5 scale-0 rounded-full bg-primary-foreground transition-transform duration-spring-snappy ease-spring-snappy group-has-checked/radio:scale-100"></span>
        </span>
    </x-slot:control>
</x-forms.choice>
