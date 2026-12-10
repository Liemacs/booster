{{--
    Table row. selected marks it (and its card) as selected.

    <x-tables.row wire:key="invoice-{{ $invoice->id }}">…cells…</x-tables.row>
--}}
@props([
    'selected' => false,
])

<tr @if ($selected) data-selected @endif {{ $attributes }}>
    {{ $slot }}
</tr>
