{{--
    Switch — an on/off setting that applies immediately (a native checkbox
    with role="switch"; works with wire:model.live without JavaScript).

    <x-forms.switch label="Email notifications" wire:model.live="notify" />
    <x-forms.switch label="Weekly digest" description="A summary every Monday." wire:model.live="digest" align="between" />

    Props: label, description, align (start: switch then text | between:
    text left, switch right — settings rows), size (sm | md), error.
--}}
@props([
    'label' => null,
    'description' => null,
    'align' => 'start',
    'size' => 'md',
    'error' => null,
])

@php
    $field = \App\Dashboard\Forms\Field::for($attributes, $error);
    $id = $field->id;
    $disabled = in_array($attributes->get('disabled'), [true, 'true', 'disabled', ''], true);
    $descriptionId = $description ? $id.'-description' : null;
    $describedBy = trim($descriptionId.' '.($field->error ? $field->errorId() : ''));
    [$track, $thumb, $shift] = $size === 'sm'
        ? ['h-4 w-7', 'size-3', 'group-has-checked/switch:translate-x-3']
        : ['h-5 w-9', 'size-4', 'group-has-checked/switch:translate-x-4'];
@endphp

<div {{ $attributes->only('class')->class('space-y-1.5') }}>
    <label for="{{ $id }}" @class([
        'group/switch flex items-start gap-3',
        'justify-between' => $align === 'between',
        'cursor-pointer' => ! $disabled,
        'cursor-not-allowed opacity-60' => $disabled,
    ])>
        @if ($align === 'between' && ($label || $description))
            <span class="min-w-0 space-y-0.5">
                <span class="block font-medium leading-5">{{ $label }}</span>
                @if ($description)<span id="{{ $descriptionId }}" class="block text-muted-foreground">{{ $description }}</span>@endif
            </span>
        @endif

        <span @class(['relative mt-0.5 inline-flex shrink-0', $track])>
            <input type="checkbox" role="switch" id="{{ $id }}"
                   @if ($field->name() && ! $attributes->has('name')) name="{{ $field->name() }}" @endif
                   @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
                   @if ($field->error) aria-invalid="true" @endif
                   {{ $attributes->except(['id', 'class'])->class([
                       'peer absolute inset-0 size-full cursor-[inherit] appearance-none rounded-full bg-control',
                       'transition-colors duration-fast checked:bg-primary disabled:cursor-not-allowed',
                   ]) }}>
            <span aria-hidden="true" @class([
                'pointer-events-none absolute left-0.5 top-0.5 rounded-full bg-white shadow-xs',
                'transition-transform duration-spring-snappy ease-spring-snappy',
                $thumb, $shift,
            ])></span>
        </span>

        @if ($align !== 'between' && ($label || $description))
            <span class="min-w-0 space-y-0.5">
                <span class="block font-medium leading-5">{{ $label }}</span>
                @if ($description)<span id="{{ $descriptionId }}" class="block text-muted-foreground">{{ $description }}</span>@endif
            </span>
        @endif
    </label>

    @if ($field->error)
        <x-forms.error :id="$field->errorId()">{{ $field->error }}</x-forms.error>
    @endif
</div>
