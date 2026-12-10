{{--
    Checkbox — a native checkbox (works with wire:model without JavaScript)
    whose check mark draws itself when ticked.

    <x-forms.checkbox label="Remember me" wire:model="remember" />
    <x-forms.checkbox label="Administrator" description="Everything, including users and settings."
                      wire:model="form.roles" value="admin" variant="card" />
    <x-forms.checkbox label="Administrator" value="admin" wire:model="form.roles"
                      disabled reason="You cannot change your own roles." variant="card" />

    Props: label, description, variant (default | card), reason (why it is
    disabled — shown and announced), indeterminate, error.
    With a `value` it is one option of a group (the group shows the error).
--}}
@props([
    'label' => null,
    'description' => null,
    'reason' => null,
    'variant' => 'default',
    'indeterminate' => false,
    'error' => null,
])

@php
    $field = \App\Dashboard\Forms\Field::for($attributes, $error);
    $value = $attributes->get('value');
    $id = $attributes->get('id') ?? ($value !== null && $field->model ? $field->id.'-'.Str::slug((string) $value) : $field->id);
    $disabled = in_array($attributes->get('disabled'), [true, 'true', 'disabled', ''], true);
    $descriptionId = ($description || $reason) ? $id.'-description' : null;
    $error = $value === null ? $field->error : null;
    $describedBy = trim($descriptionId.' '.($error ? $id.'-error' : ''));
@endphp

<div {{ $attributes->only('class')->class('space-y-1.5') }}>
    <x-forms.choice :for="$id" :$label :$description :$reason :$descriptionId :$variant :$disabled>
        <x-slot:control>
            <span class="group/check relative grid size-4 place-items-center">
                <input type="checkbox" id="{{ $id }}"
                       @if ($field->name($value !== null) && ! $attributes->has('name')) name="{{ $field->name($value !== null) }}" @endif
                       @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
                       @if ($error) aria-invalid="true" @endif
                       @if ($indeterminate) x-data="indeterminate" @endif
                       {{ $attributes->except(['id', 'class'])->class([
                           'peer size-4 appearance-none rounded-xs border border-control bg-card shadow-xs',
                           'transition-[background-color,border-color] duration-fast',
                           'checked:border-primary checked:bg-primary indeterminate:border-primary indeterminate:bg-primary',
                           'aria-invalid:border-danger disabled:cursor-not-allowed',
                       ]) }}>
                <svg viewBox="0 0 16 16" fill="none" aria-hidden="true" class="pointer-events-none absolute size-3 text-primary-foreground">
                    <path d="M3.5 8.5 6.5 11.5 12.5 4.5" pathLength="1" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                          class="[stroke-dasharray:1] [stroke-dashoffset:1] transition-[stroke-dashoffset] duration-spring-snappy ease-spring-snappy group-has-checked/check:[stroke-dashoffset:0]" />
                </svg>
                <svg viewBox="0 0 16 16" fill="none" aria-hidden="true" class="pointer-events-none absolute size-3 text-primary-foreground opacity-0 group-has-indeterminate/check:opacity-100">
                    <path d="M4 8h8" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                </svg>
            </span>
        </x-slot:control>
    </x-forms.choice>

    @if ($error)
        <x-forms.error :id="$id.'-error'">{{ $error }}</x-forms.error>
    @endif
</div>
