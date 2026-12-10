{{--
    Modal — a dialog in the middle of the screen for a short, focused task:
    a small form, a decision, a detail. On phones it rises from the bottom.

    <x-ui.button data-open-overlay="invite">Invite</x-ui.button>

    <x-overlays.modal name="invite" title="Invite a teammate" description="They get an email with a link.">
        …fields…
        <x-slot:footer>
            <x-ui.button variant="ghost" data-close-overlay>Cancel</x-ui.button>
            <x-ui.button wire:click="invite">Send invite</x-ui.button>
        </x-slot:footer>
    </x-overlays.modal>

    Opening and closing
      markup      data-open-overlay="invite" (+ data-overlay-value="12") · data-close-overlay inside
      Livewire    $this->openOverlay('invite') · $this->closeOverlay('invite')      (InteractsWithOverlays)
                  or bind it to a boolean: <x-overlays.modal name="invite" wire:model="inviting">
      JavaScript  Dashboard.overlay.open('invite', value) · Dashboard.overlay.close('invite')
    Events on the component: overlay-opened / overlay-closed ({ name, value }),
      e.g. x-on:overlay-opened="$wire.load($event.detail.value)"

    Props
      name         required — what it is opened and closed by (unique on the page)
      title, description   header text; the title names the dialog
      label        accessible name when there is no visible title
      size         sm | md (default) | lg | xl
      persistent   Escape and the backdrop do not close it (it shakes instead)
      closeable    false hides the × button
      url          query-string key: open state (and value) survive a reload (?key=value)
      loading      Livewire method(s): the body shows a skeleton while they run
      guard        closing it by hand with unsaved changes inside asks first: an element
                   with data-dirty (wire:dirty.attr="data-dirty") or data-unsaved (the server says)
    Slots: footer (actions, right-aligned), header (replaces the title block).

    The dialog is moved to <body> (x-teleport), so it escapes clipping and
    stacking; wire: directives inside keep working.
--}}
@props([
    'name',
    'title' => null,
    'description' => null,
    'label' => null,
    'size' => 'md',
    'persistent' => false,
    'closeable' => true,
    'url' => null,
    'loading' => null,
    'guard' => false,
])

@php
    $widths = ['sm' => 'sm:max-w-sm', 'md' => 'sm:max-w-lg', 'lg' => 'sm:max-w-2xl', 'xl' => 'sm:max-w-4xl'];
    $titleId = "overlay-$name-title";
    $descriptionId = "overlay-$name-description";
    $hasHeader = $title || $description || isset($header) || $closeable;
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
                 x-transition:enter="transition-opacity duration-slow ease-out" x-transition:enter-start="opacity-0"
                 x-transition:leave="transition-opacity duration-glide ease-exit" x-transition:leave-end="opacity-0"></div>

            <div class="absolute inset-0 flex items-end justify-center p-2 sm:items-center sm:p-6"
                 x-on:pointerdown="pointerDown($event)" x-on:click="backdropClick($event)">
                <div x-show="open" x-ref="panel" x-trap.inert.noscroll.noreturn="trapped" role="dialog" aria-modal="true" tabindex="-1"
                     @if ($title) aria-labelledby="{{ $titleId }}" @else aria-label="{{ $label ?? $name }}" @endif
                     @if ($description) aria-describedby="{{ $descriptionId }}" @endif
                     x-transition:enter="transition duration-slow ease-out"
                     x-transition:enter-start="translate-y-4 opacity-0 sm:translate-y-0 sm:scale-95"
                     x-transition:leave="transition duration-glide ease-exit"
                     x-transition:leave-end="translate-y-4 opacity-0 sm:translate-y-0 sm:scale-95"
                     @class([
                         'relative flex max-h-full w-full flex-col overflow-hidden rounded-xl border bg-popover text-popover-foreground shadow-lg focus:outline-none',
                         $widths[$size] ?? $widths['md'],
                         $attributes->get('class'),
                     ])>
                    @if ($hasHeader)
                        <header class="flex shrink-0 items-start gap-4 px-5 pt-4 pb-3">
                            <div class="min-w-0 flex-1 space-y-1 pt-1">
                                @isset($header)
                                    {{ $header }}
                                @else
                                    @if ($title)
                                        <h2 id="{{ $titleId }}" class="text-base font-semibold leading-snug">{{ $title }}</h2>
                                    @endif
                                    @if ($description)
                                        <p id="{{ $descriptionId }}" class="text-muted-foreground">{{ $description }}</p>
                                    @endif
                                @endisset
                            </div>
                            @if ($closeable)
                                @include('partials.overlays.close-button')
                            @endif
                        </header>
                    @endif

                    <div @class(['min-h-0 flex-1 overflow-y-auto overscroll-contain px-5 pb-5', 'pt-5' => ! $hasHeader])>
                        @if ($loading)
                            <div wire:loading.block wire:target="{{ $loading }}" class="hidden">
                                <x-feedback.skeleton :lines="4" />
                            </div>
                            <div wire:loading.remove wire:target="{{ $loading }}">{{ $slot }}</div>
                        @else
                            {{ $slot }}
                        @endif
                    </div>

                    @isset($footer)
                        <footer {{ $footer->attributes->class('flex shrink-0 flex-wrap-reverse items-center justify-end gap-2 border-t bg-muted/60 px-5 py-3') }}>
                            {{ $footer }}
                        </footer>
                    @endisset
                </div>
            </div>
        </div>
    </template>
</div>
