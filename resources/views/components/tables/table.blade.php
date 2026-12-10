{{--
    Table — rows and columns, for static data or as the body of a DataTable.
    The table adapts to the width of its container, not the window: below
    40rem each row becomes a card (or the table scrolls sideways).

    <x-tables.table label="Invoices">
        <x-slot:head>
            <x-tables.th title>Number</x-tables.th>
            <x-tables.th>Client</x-tables.th>
            <x-tables.th align="end">Amount</x-tables.th>
        </x-slot:head>
        <x-tables.row>
            <x-tables.cell title>INV-1042</x-tables.cell>
            <x-tables.cell label="Client">Northwind</x-tables.cell>
            <x-tables.cell label="Amount" align="end">€ 1,200.00</x-tables.cell>
        </x-tables.row>
    </x-tables.table>

    Props
      label      accessible name (a caption for screen readers)
      variant    lines (default) | bands — rounded rows on a quiet background
      mobile     cards (default) | scroll — sideways, the title column stays | none
      body-attributes   attributes for <tbody> (e.g. wire:loading)
    Cells repeat their column's label (label="…"): it heads the value on cards.
--}}
@props([
    'label' => null,
    'variant' => 'lines',
    'mobile' => 'cards',
    'bodyAttributes' => [],
])

<div data-variant="{{ $variant }}" data-mobile="{{ $mobile }}" {{ $attributes->class('table-frame') }}>
    <div class="table-scroll" data-scroll-region="{{ $label ?? __('dashboard.tables.table') }}">
        <table class="data-table">
            @if ($label)
                <caption class="sr-only">{{ $label }}</caption>
            @endif
            @isset($head)
                <thead>
                    <tr>{{ $head }}</tr>
                </thead>
            @endisset
            <tbody {{ new \Illuminate\View\ComponentAttributeBag($bodyAttributes) }}>
                {{ $slot }}
            </tbody>
        </table>
    </div>
</div>
