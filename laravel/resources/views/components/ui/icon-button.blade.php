{{--
    Icon-only button. The label is required: it names the button for
    assistive technology and appears as its tooltip (the dashboard's own,
    warm within an <x-micro.tooltip-group>).

    <x-ui.icon-button icon="trash" label="Delete" wire:click="delete({{ $id }})" />
    <x-ui.icon-button icon="more-horizontal" label="More actions" variant="outline" size="sm" />
    <x-ui.icon-button icon="search" label="Search" tooltip="bottom" data-tooltip-shortcut="mod+k" />

    Accepts every <x-ui.button> prop (variant defaults to ghost).
    tooltip: true (default, above), a side (bottom | left | right), or false.
--}}
@props([
    'icon',
    'label',
    'variant' => 'ghost',
    'size' => 'md',
    'tooltip' => true,
])

@php
    $tip = $tooltip === false ? [] : ['x-tooltip'.(is_string($tooltip) && $tooltip !== 'top' ? '.'.$tooltip : '') => $label];
@endphp

<x-ui.button :$variant :$size :$icon square
             :attributes="$attributes->merge(['aria-label' => $label, ...$tip])" />
