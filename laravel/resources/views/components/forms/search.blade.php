{{--
    Search input: search icon, clear button (and Escape), and an optional
    keyboard shortcut that focuses it from anywhere on the page.

    <x-forms.search wire:model.live.debounce.300ms="search" placeholder="Search users…" shortcut="/" />

    Accepts every <x-forms.input> prop; the label is visually hidden by
    default because the icon and placeholder already say what the field is.
    While a Livewire search runs, the icon turns into a spinner.
--}}
@props([
    'label' => null,
])

<x-forms.input type="search" icon="search" clearable :busy="$attributes->wire('model')->value() ?: null"
               :attributes="$attributes->merge([
                   'placeholder' => __('dashboard.forms.search'),
                   'autocomplete' => 'off',
                   'aria-label' => $label ?? __('dashboard.forms.search'),
               ])" />
