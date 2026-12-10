{{--
    Stats grid — a row of <x-data-display.stat>s that wraps with the space
    it has (container queries: 1, 2, then up to 4 columns).

    <x-data-display.stats-grid>
        <x-data-display.stat label="Revenue" … />
        …
    </x-data-display.stats-grid>

    Props: columns (the most per row: 2 | 3 | 4, default 4).
--}}
@props(['columns' => 4])

@php
    $grid = [
        2 => '@md:grid-cols-2',
        3 => '@md:grid-cols-2 @3xl:grid-cols-3',
        4 => '@md:grid-cols-2 @4xl:grid-cols-4',
    ][$columns] ?? '@md:grid-cols-2 @4xl:grid-cols-4';
@endphp

<div class="@container">
    <div {{ $attributes->class(['grid gap-4', $grid]) }}>
        {{ $slot }}
    </div>
</div>
