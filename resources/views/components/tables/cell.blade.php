{{--
    Table cell.

    <x-tables.cell title>Ana Popescu</x-tables.cell>              the row's title (first on cards)
    <x-tables.cell label="Amount" align="end">€ 120.00</x-tables.cell>

    Props: label (the column's name, shown before the value on cards),
    align (start | end), title, column (name, for hiding it).
--}}
@props([
    'label' => null,
    'align' => 'start',
    'title' => false,
    'column' => null,
])

<td @if ($label) data-label="{{ $label }}" @endif
    @if ($align === 'end') data-align="end" @endif
    @if ($title) data-title @endif
    @if ($column) data-column="{{ $column }}" @endif
    {{ $attributes }}>
    {{ $slot }}
</td>
