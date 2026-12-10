{{--
    Date cell — "3 days ago" with the full date and time on hover, or the
    date: as the user chose in the settings (App\Dashboard\Support\Format),
    or in `format` (PHP date format). Accepts a date, a timestamp or a date string.

    <x-tables.cells.date :value="$user->created_at" />
    <x-tables.cells.date :value="$invoice->due_on" :relative="false" format="j M Y" />
--}}
@props([
    'value' => null,
    'relative' => true,
    'format' => null,
])

@php
    // In the user's language and time zone (App\Dashboard\Support\Format).
    $date = \App\Dashboard\Support\Format::carbon($value);
@endphp

@if ($date)
    <time datetime="{{ $date->toIso8601String() }}" x-tooltip="{{ $date->translatedFormat('j F Y, H:i') }}" {{ $attributes->class('whitespace-nowrap') }}>
        {{ $relative ? $date->diffForHumans() : ($format ? $date->translatedFormat($format) : \App\Dashboard\Support\Format::date($date)) }}
    </time>
@else
    <span class="text-muted-foreground">—</span>
@endif
