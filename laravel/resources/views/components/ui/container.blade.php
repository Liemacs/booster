{{--
    Page container: consistent width and gutters for page content.

    <x-ui.container> …page… </x-ui.container>
    <x-ui.container width="narrow"> …settings form… </x-ui.container>

    Widths: default (80rem) · wide (full width, for dense tables and boards)
            · narrow (48rem, for forms and reading).
--}}
@props([
    'width' => 'default',
])

<div {{ $attributes->class([
    'mx-auto w-full px-4 py-6 sm:px-6 sm:py-8 lg:px-8',
    'max-w-7xl' => $width === 'default',
    'max-w-3xl' => $width === 'narrow',
]) }}>
    {{ $slot }}
</div>
