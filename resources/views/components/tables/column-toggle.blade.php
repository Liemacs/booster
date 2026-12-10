{{--
    Column toggle — "Columns" menu to show or hide columns. The choice is
    visual only (no request) and remembered in this browser. Lives inside
    <x-tables.data-table> (the shown columns are the table's Alpine state).

    <x-tables.column-toggle :columns="$table->columns" />
--}}
@props([
    'columns' => [],
])

@php
    $toggleable = array_filter($columns, fn ($column) => $column->toggleable);
@endphp

@if ($toggleable !== [])
    <x-overlays.dropdown :label="__('dashboard.tables.columns')" icon="columns" align="end" {{ $attributes }}>
        <x-overlays.dropdown.label>{{ __('dashboard.tables.shown_columns') }}</x-overlays.dropdown.label>
        @foreach ($toggleable as $column)
            <x-overlays.dropdown.checkbox-item :checked="! $column->hidden" x-model="shown['{{ $column->name }}']">{{ $column->label }}</x-overlays.dropdown.checkbox-item>
        @endforeach
    </x-overlays.dropdown>
@endif
