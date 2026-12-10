{{--
    Dropdown menu — a list of actions under a button.

    <x-overlays.dropdown label="Export" icon="download">
        <x-overlays.dropdown.item icon="file-text" wire:click="export('csv')">CSV</x-overlays.dropdown.item>
        <x-overlays.dropdown.item icon="file" wire:click="export('pdf')">PDF</x-overlays.dropdown.item>
    </x-overlays.dropdown>

    <x-overlays.dropdown align="end" icon="more-horizontal" label="Actions for Ana" icon-only>
        <x-overlays.dropdown.label>Ana Popescu</x-overlays.dropdown.label>
        <x-overlays.dropdown.item icon="pencil" shortcut="e">Edit</x-overlays.dropdown.item>
        <x-overlays.dropdown.checkbox-item wire:model.live="pinned">Pinned</x-overlays.dropdown.checkbox-item>
        <x-overlays.dropdown.separator />
        <x-overlays.dropdown.item icon="trash" variant="danger" data-confirm="Delete Ana?" wire:click="delete(3)">Delete</x-overlays.dropdown.item>
    </x-overlays.dropdown>

    Own trigger: put any button in the `trigger` slot — it is wired up in place.
        <x-slot:trigger><x-ui.avatar … /></x-slot:trigger>  (wrapped in a button when it is not one)

    Props
      label        the button text (with icon-only: its accessible name and tooltip)
      icon, icon-trailing (default chevron-down), variant (outline), size, icon-only
      align        start (default) | end — which edge of the button the menu lines up with
      position     bottom (default) | top — flips by itself when there is no room
      width        classes for the menu width (default min-w-48)

    Keyboard: Enter/Space/↓ open on the first item, ↑ on the last; ↑ ↓ Home
    End move; a letter jumps to the next item starting with it; Escape closes.
--}}
@props([
    'label' => null,
    'icon' => null,
    'iconTrailing' => 'chevron-down',
    'variant' => 'outline',
    'size' => 'md',
    'iconOnly' => false,
    'align' => 'start',
    'position' => 'bottom',
    'width' => 'min-w-48',
])

@php
    $placement = ($position === 'top' ? 'top' : 'bottom').($align === 'end' ? '-end' : '-start');
@endphp

<div x-data="dropdown" data-placement="{{ $placement }}" data-offset="6" x-id="['overlay-trigger', 'overlay-panel']" x-on:keydown.escape="escape($event)" x-on:overlay-dismiss="close()" {{ $attributes->class('relative inline-flex') }}>
    @include('partials.overlays.trigger', ['trigger' => $trigger ?? null])

    <div x-ref="panel" x-show="open" x-cloak x-bind:style="panelStyle"
         x-bind:id="panelId" x-bind:aria-labelledby="triggerId" role="menu" tabindex="-1"
         x-on:keydown="onPanelKeydown($event)" x-on:click="onPanelClick($event)"
         x-on:pointermove="onPanelPointerMove($event)" x-on:pointerleave="onPanelPointerLeave"
         x-transition:enter="transition duration-moderate ease-out" x-transition:enter-start="scale-95 opacity-0"
         x-transition:leave="transition duration-fast ease-exit" x-transition:leave-end="scale-95 opacity-0"
         class="{{ $width }} z-(--z-dropdown) max-w-[calc(100vw-1rem)] overflow-y-auto overscroll-contain rounded-lg border bg-popover p-1 text-popover-foreground shadow-md focus:outline-none">
        {{ $slot }}
    </div>
</div>
