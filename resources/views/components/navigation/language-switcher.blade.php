{{--
    Language switcher — the languages of config('dashboard.locales'), each
    in its own language. Choosing one reloads the page in it (the cookie
    keeps it; the theme stays). Nothing shows while there is only one.

    <x-navigation.language-switcher />                  a compact menu (settings, toolbars)
    <x-navigation.language-switcher label-position="outside" />

    The account menu lists them too (<x-navigation.user-menu>).
    Props: label-position (inside | outside | hidden), align (start | end).
--}}
@props([
    'labelPosition' => 'inside',
    'align' => 'start',
])

@php
    $locales = \App\Dashboard\I18n\Localization::options();
@endphp

@if (count($locales) > 1)
    <div x-data="languageSwitcher" {{ $attributes->class('inline-flex') }}>
        <x-micro.select-menu :label="__('dashboard.navigation.language')" :label-position="$labelPosition" :$align
                             :options="$locales" :value="app()->getLocale()" x-model="current" />
    </div>
@endif
