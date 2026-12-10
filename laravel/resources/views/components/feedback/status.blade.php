{{--
    Status — shows a status from the shared vocabulary (config('dashboard.
    statuses')) with its tone and translated label. Accepts strings or backed
    enums, so a model attribute can be passed directly.

    <x-feedback.status status="active" />
    <x-feedback.status :status="$user->status" variant="dot" />
    <x-feedback.status status="archived" label="Archived in May" />

    Variants: badge (default, soft pill with dot) · dot (dot + text, for
    dense tables) · text (coloured text only) · ring (the animated status
    ring: the status's `ring` state in config, else one from its tone).
--}}
@props([
    'status',
    'label' => null,
    'variant' => 'badge',
    'size' => 'md',
])

@use('App\Dashboard\Support\Status')

@php
    $tone = Status::tone($status);
    $label ??= Status::label($status);
    $dots = ['neutral' => 'bg-muted-foreground', 'primary' => 'bg-primary', 'success' => 'bg-success', 'warning' => 'bg-warning', 'danger' => 'bg-danger', 'info' => 'bg-info'];
    $inks = ['neutral' => 'text-muted-foreground', 'primary' => 'text-primary-ink', 'success' => 'text-success-ink', 'warning' => 'text-warning-ink', 'danger' => 'text-danger-ink', 'info' => 'text-info-ink'];
@endphp

@if ($variant === 'badge')
    <x-ui.badge :$tone :$size dot :attributes="$attributes->merge(['data-status' => Status::key($status)])">{{ $label }}</x-ui.badge>
@elseif ($variant === 'ring')
    <x-micro.status-ring :status="Status::ring($status)" :$label :size="$size === 'sm' ? 'sm' : 'md'"
                         :attributes="$attributes->merge(['data-status' => Status::key($status)])" />
@else
    <span data-status="{{ Status::key($status) }}" {{ $attributes->class([
        'inline-flex items-center gap-1.5 whitespace-nowrap',
        $variant === 'text' ? $inks[$tone].' font-medium' : 'text-foreground',
    ]) }}>
        @if ($variant === 'dot')
            <span aria-hidden="true" @class(['size-2 shrink-0 rounded-full', $dots[$tone]])></span>
        @endif
        {{ $label }}
    </span>
@endif
