{{--
    Drawer — a floating panel that slides in from the edge. The main pattern
    for seeing and editing a record without leaving the list: header with a
    small title and a round ×, a scrolling body (usually <x-ui.section>s),
    a footer with the actions that stays in place.

    <x-ui.button data-open-overlay="user" data-overlay-value="12">Edit</x-ui.button>

    <x-overlays.drawer name="user" title="Edit user" url="user" loading="load"
                       x-on:overlay-opened="$wire.load($event.detail.value)">
        <x-ui.section title="Account">…fields…</x-ui.section>
        <x-ui.section title="Roles">…</x-ui.section>
        <x-slot:footer>
            <x-ui.button variant="ghost" data-close-overlay>Cancel</x-ui.button>
            <x-ui.button wire:click="save">Save</x-ui.button>
        </x-slot:footer>
    </x-overlays.drawer>

    It opens at once; with `loading`, the body shows a skeleton until the
    Livewire method has brought the data. Opening, closing, events and the
    `name`, `title`, `description`, `label`, `persistent`, `closeable`, `url`,
    `loading` and `guard` (ask before losing unsaved changes) props work as for
    <x-overlays.modal>.

    Props
      side         right (default) | left | bottom
      size         sm | md (default) | lg | xl — the width on tablets and up
    Slots: footer, header (replaces the title block), actions (buttons next to ×).

    Phones: the panel fills the screen but for a small margin.
--}}
@props([
    'name',
    'title' => null,
    'description' => null,
    'label' => null,
    'side' => 'right',
    'size' => 'md',
    'persistent' => false,
    'closeable' => true,
    'url' => null,
    'loading' => null,
    'guard' => false,
])

@php
    $widths = ['sm' => 'sm:max-w-sm', 'md' => 'sm:max-w-md', 'lg' => 'sm:max-w-xl', 'xl' => 'sm:max-w-3xl'];
    [$placement, $hidden] = match ($side) {
        'left' => ['inset-2 sm:inset-y-4 sm:left-4 sm:right-auto sm:w-full '.($widths[$size] ?? $widths['md']), '-translate-x-[calc(100%+1rem)]'],
        'bottom' => ['inset-x-2 bottom-2 max-h-[85dvh] sm:inset-x-4 sm:bottom-4 sm:mx-auto sm:max-w-3xl', 'translate-y-[calc(100%+1rem)]'],
        default => ['inset-2 sm:inset-y-4 sm:right-4 sm:left-auto sm:w-full '.($widths[$size] ?? $widths['md']), 'translate-x-[calc(100%+1rem)]'],
    };
    // Reduced motion: it fades in place instead of sliding.
    $hidden .= ' motion-reduce:opacity-0';
    $titleId = "overlay-$name-title";
    $descriptionId = "overlay-$name-description";
@endphp

<div x-data="overlay" x-modelable="open" data-overlay="{{ $name }}" class="contents"
     @if ($persistent) data-persistent @endif @if ($url) data-url="{{ $url }}" @endif
     @if ($guard) data-guard data-guard-title="{{ __('dashboard.overlays.discard_title') }}" data-guard-message="{{ __('dashboard.overlays.discard_message') }}"
         data-guard-discard="{{ __('dashboard.overlays.discard') }}" data-guard-keep="{{ __('dashboard.overlays.keep_editing') }}" @endif
     x-on:open-overlay.window="onOpen($event)" x-on:close-overlay.window="onClose($event)"
     {{ $attributes->except('class') }}>
    <template x-teleport="body">
        <div x-show="open" x-cloak data-overlay="{{ $name }}" x-bind:style="layer" class="fixed inset-0"
             x-on:keydown.escape.prevent.stop="escape">
            <div x-show="open" aria-hidden="true" class="absolute inset-0 bg-overlay backdrop-blur-2xs"
                 x-on:pointerdown="pointerDown($event)" x-on:click="backdropClick($event)"
                 x-transition:enter="transition-opacity duration-slow ease-out" x-transition:enter-start="opacity-0"
                 x-transition:leave="transition-opacity duration-glide ease-exit" x-transition:leave-end="opacity-0"></div>

            <div x-show="open" x-ref="panel" x-trap.inert.noscroll.noreturn="trapped" role="dialog" aria-modal="true" tabindex="-1"
                 @if ($title) aria-labelledby="{{ $titleId }}" @else aria-label="{{ $label ?? $name }}" @endif
                 @if ($description) aria-describedby="{{ $descriptionId }}" @endif
                 x-transition:enter="transition duration-slow ease-out" x-transition:enter-start="{{ $hidden }}"
                 x-transition:leave="transition duration-glide ease-exit" x-transition:leave-end="{{ $hidden }}"
                 @class([
                     'absolute flex flex-col overflow-hidden rounded-xl border bg-background text-foreground shadow-lg focus:outline-none',
                     $placement,
                     $attributes->get('class'),
                 ])>
                <header class="flex shrink-0 items-center gap-3 border-b bg-popover py-3 ps-5 pe-4">
                    <div class="min-w-0 flex-1">
                        @isset($header)
                            {{ $header }}
                        @else
                            @if ($title)
                                <h2 id="{{ $titleId }}" class="truncate text-sm font-semibold">{{ $title }}</h2>
                            @endif
                            @if ($description)
                                <p id="{{ $descriptionId }}" class="truncate text-xs text-muted-foreground">{{ $description }}</p>
                            @endif
                        @endisset
                    </div>
                    @isset($actions)
                        <div class="flex shrink-0 items-center gap-1">{{ $actions }}</div>
                    @endisset
                    @if ($closeable)
                        @include('partials.overlays.close-button')
                    @endif
                </header>

                <div class="min-h-0 flex-1 space-y-4 overflow-y-auto overscroll-contain p-4 sm:p-5">
                    @if ($loading)
                        <div wire:loading.block wire:target="{{ $loading }}" class="hidden space-y-4">
                            <x-feedback.skeleton preset="card" />
                            <x-feedback.skeleton preset="card" />
                        </div>
                        <div wire:loading.remove wire:target="{{ $loading }}" class="space-y-4">{{ $slot }}</div>
                    @else
                        {{ $slot }}
                    @endif
                </div>

                @isset($footer)
                    <footer {{ $footer->attributes->class('flex shrink-0 flex-wrap-reverse items-center justify-end gap-2 border-t bg-popover px-4 py-3') }}>
                        {{ $footer }}
                    </footer>
                @endisset
            </div>
        </div>
    </template>
</div>
