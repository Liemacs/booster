{{--
    One item of <x-data-display.sortable-list>.

    Props: item (its id), label (named in the buttons and the announcement),
    position (0-based), count (items in the list).
    The handle has id "sortable-{item}", so focus can return to it after a move.

    Slot `children`: what belongs under the item and moves with it — a
    sortable list of its own for a tree (each list reorders only its own
    items):
        <x-data-display.sortable-item …>
            Services
            <x-slot:children>
                <x-data-display.sortable-list method="reorder">…</x-data-display.sortable-list>
            </x-slot:children>
        </x-data-display.sortable-item>
--}}
@aware(['method'])
@props([
    'item',
    'label',
    'position',
    'count',
])

{{-- Its frame (padding, border, corners) comes from its own list's variant: resources/css/components/micro.css. --}}
<li wire:key="sortable-{{ $item }}" data-sortable-item x-data="sortableItem"
    data-method="{{ $method }}" data-item="{{ $item }}" data-position="{{ $position }}" data-count="{{ $count }}"
    {{ $attributes->class('bg-card') }}>
    <div class="group flex items-center gap-2">
        <button type="button" id="sortable-{{ $item }}" data-drag-handle x-on:keydown="handleKeydown($event)"
                aria-label="{{ __('dashboard.data.reorder', ['label' => $label]) }}"
                aria-describedby="sortable-{{ $item }}-position"
                class="grid size-7 shrink-0 cursor-grab touch-none place-items-center rounded-md text-muted-foreground transition-colors hover:bg-subtle hover:text-foreground active:cursor-grabbing">
            <x-ui.icon name="grip" size="sm" />
        </button>
        <span id="sortable-{{ $item }}-position" class="sr-only">{{ $position + 1 }} / {{ $count }}</span>

        <div class="min-w-0 flex-1 text-sm">{{ $slot }}</div>

        <div class="flex shrink-0 items-center gap-0.5 opacity-100 sm:opacity-0 sm:group-hover:opacity-100 sm:group-focus-within:opacity-100 transition-opacity duration-fast">
            <button type="button" x-on:click="up" @disabled($position === 0) tabindex="-1"
                    aria-label="{{ __('dashboard.data.move_up', ['label' => $label]) }}"
                    class="grid size-7 place-items-center rounded-md text-muted-foreground hover:bg-subtle hover:text-foreground disabled:opacity-30">
                <x-ui.icon name="chevron-up" size="sm" />
            </button>
            <button type="button" x-on:click="down" @disabled($position === $count - 1) tabindex="-1"
                    aria-label="{{ __('dashboard.data.move_down', ['label' => $label]) }}"
                    class="grid size-7 place-items-center rounded-md text-muted-foreground hover:bg-subtle hover:text-foreground disabled:opacity-30">
                <x-ui.icon name="chevron-down" size="sm" />
            </button>
        </div>
    </div>

    @isset($children)
        <div class="mt-3 ps-9">{{ $children }}</div>
    @endisset
</li>
