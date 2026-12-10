{{--
    Popover — a small panel next to its button, for content that is more
    than a menu: filters, a quick form, details. The page stays usable.

    <x-overlays.popover label="Filters" icon="filter" title="Filter users">
        …fields…
        <div class="mt-4 flex justify-end gap-2">
            <x-ui.button size="sm" variant="ghost" wire:click="resetFilters">Reset</x-ui.button>
            <x-ui.button size="sm" wire:click="applyFilters">Apply</x-ui.button>
        </div>
    </x-overlays.popover>

    Props
      label, icon, icon-trailing, variant (outline), size, icon-only   the built-in button
      title        heading inside; it names the panel
      align        start (default) | end;  position: bottom (default) | top
      width        classes for the panel width (default w-72)
      trap         keep focus inside until it is closed (for small forms)
      padded       inner padding (default true; false for lists with their own header and footer)
    Slot: trigger (own button, as for dropdowns).

    Escape, a press outside or tabbing away closes it; opened from the
    keyboard, focus moves to its first control ([autofocus] wins).
--}}
@props([
    'label' => null,
    'icon' => null,
    'iconTrailing' => null,
    'variant' => 'outline',
    'size' => 'md',
    'iconOnly' => false,
    'title' => null,
    'align' => 'start',
    'position' => 'bottom',
    'width' => 'w-72',
    'trap' => false,
    'padded' => true,
])

@php
    $placement = ($position === 'top' ? 'top' : 'bottom').($align === 'end' ? '-end' : '-start');
    $titleId = $title ? 'popover-'.Str::random(8) : null;
@endphp

<div x-data="popover" data-placement="{{ $placement }}" data-offset="8" x-id="['overlay-trigger', 'overlay-panel']" x-on:keydown.escape="escape($event)" x-on:focusout="focusOut($event)" x-on:overlay-dismiss="close()" @if ($trap) data-trap @endif
     {{ $attributes->class('relative inline-flex') }}>
    @include('partials.overlays.trigger', ['trigger' => $trigger ?? null])

    <div x-ref="panel" x-show="open" x-cloak x-bind:style="panelStyle"
         x-bind:id="panelId" role="dialog" tabindex="-1"
         @if ($titleId) aria-labelledby="{{ $titleId }}" @else x-bind:aria-labelledby="triggerId" @endif
         @if ($trap) x-trap="open" @endif
         x-transition:enter="transition duration-moderate ease-out" x-transition:enter-start="scale-95 opacity-0"
         x-transition:leave="transition duration-fast ease-exit" x-transition:leave-end="scale-95 opacity-0"
         class="{{ $width }} z-(--z-dropdown) max-w-[calc(100vw-1rem)] overflow-y-auto overscroll-contain rounded-lg border bg-popover {{ $padded ? 'p-4' : '' }} text-popover-foreground shadow-md focus:outline-none">
        @if ($title)
            <h3 id="{{ $titleId }}" class="mb-3 text-sm font-semibold">{{ $title }}</h3>
        @endif
        {{ $slot }}
    </div>
</div>
