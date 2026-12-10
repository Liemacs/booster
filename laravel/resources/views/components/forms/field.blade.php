{{--
    Field — label + control + hint + validation error, wired together.
    Controls with a `label` prop wrap themselves in it; use it directly for
    custom controls, giving the control the same id:

    <x-forms.field label="Plan" for="plan" name="form.plan" hint="Billed monthly.">
        <select id="plan" wire:model="form.plan" …>…</select>
    </x-forms.field>

    Props: label, for (control id), name (error key; defaults from `for`),
    hint, error (overrides the validation bag), required, optional.
--}}
@props([
    'label' => null,
    'for' => null,
    'name' => null,
    'hint' => null,
    'error' => null,
    'required' => false,
    'optional' => false,
])

@php
    $error ??= \App\Dashboard\Forms\Field::errorFor($name);
@endphp

<div data-field {{ $attributes->class('space-y-1.5') }}>
    @if ($label)
        <x-forms.label :for="$for" :$required :$optional>{{ $label }}</x-forms.label>
    @endif

    {{ $slot }}

    @if ($hint)
        <x-forms.hint :id="$for ? $for.'-hint' : null">{{ $hint }}</x-forms.hint>
    @endif

    @if ($error)
        <x-forms.error :id="$for ? $for.'-error' : null">{{ $error }}</x-forms.error>
    @endif
</div>
