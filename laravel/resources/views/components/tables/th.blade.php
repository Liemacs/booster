{{--
    Table header cell. Sortable headers are buttons (wire:click goes on the
    button) with the order shown by an arrow and aria-sort.

    <x-tables.th>Email</x-tables.th>
    <x-tables.th sortable direction="asc" wire:click="sortBy('name')" title>Name</x-tables.th>

    Props: sortable, direction (asc | desc | null), align (start | end),
    title (the row's title column), column (name, for hiding it).
--}}
@props([
    'sortable' => false,
    'direction' => null,
    'align' => 'start',
    'title' => false,
    'column' => null,
])

<th scope="col"
    @if ($sortable && $direction) aria-sort="{{ $direction === 'desc' ? 'descending' : 'ascending' }}" @endif
    @if ($align === 'end') data-align="end" @endif
    @if ($title) data-title @endif
    @if ($column) data-column="{{ $column }}" @endif
    {{ $attributes->only('class') }}>
    @if ($sortable)
        <button type="button" {{ $attributes->except('class')->class([
            '-mx-1.5 inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 transition-colors duration-fast hover:bg-subtle hover:text-foreground',
            'focus-visible:outline-2 focus-visible:outline-ring',
            'text-foreground' => $direction,
        ]) }}>
            {{ $slot }}
            <x-ui.icon :name="match ($direction) { 'asc' => 'sort-asc', 'desc' => 'sort-desc', default => 'sort' }" size="xs" @class(['opacity-40' => ! $direction]) />
        </button>
    @else
        {{ $slot }}
    @endif
</th>
