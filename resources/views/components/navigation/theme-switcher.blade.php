{{--
    Theme switcher — light, dark or like the system, as a segmented control.
    The page changes at once (no request) and the choice is kept for the
    next pages; every switcher on the page (and the account menu) agrees.

    <x-navigation.theme-switcher />
    <x-navigation.theme-switcher size="sm" icons-only />
    <x-navigation.theme-switcher :label-hidden="false" full />

    Props: size (sm | md), icons-only (labels as tooltips), label-hidden
    (default true: the options say it), full (spread over the width).
--}}
@props([
    'size' => 'md',
    'iconsOnly' => false,
    'labelHidden' => true,
    'full' => false,
])

@php
    $theme ??= app(\App\Dashboard\Theme\ThemeState::class);
    $options = collect(['light' => 'sun', 'dark' => 'moon', 'system' => 'monitor'])
        ->map(fn ($icon, $mode) => ['label' => __("dashboard.theme.$mode"), 'icon' => $icon, 'icon-only' => $iconsOnly])
        ->all();
@endphp

<div x-data="themeSwitcher" {{ $attributes->class($full ? 'flex' : 'inline-flex') }}>
    <x-micro.segmented :label="__('dashboard.theme.label')" :label-hidden="$labelHidden" :value="$theme->mode"
                       :$size :$full :$options x-model="mode" />
</div>
