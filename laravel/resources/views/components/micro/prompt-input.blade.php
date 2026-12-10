{{--
    Prompt input — a line to type a request or a command: it grows with the
    text (up to `rows`), "/" opens the commands and "@" the people, both
    filtered as you type, and the send tile turns into a stop square while
    the answer is on its way.

    <x-micro.prompt-input label="Ask" send="send" stop="stop" :busy="$busy" wire:model="draft"
                          :commands="[['value' => 'summarize', 'label' => 'Summarize', 'description' => 'A short summary', 'icon' => 'sparkles']]"
                          :mentions="[['value' => 'ana', 'label' => 'Ana Popescu', 'description' => 'Design']]" />

    Props
      label        the field's name (for screen readers; placeholder shows)
      placeholder  default: the keys to use
      send         the Livewire method called with the text (it is cleared at once)
      stop         the Livewire method called by the stop square
      busy         the server is working (the tile shows stop)
      commands, mentions   [value, label, description, icon] — picked as "/value " and "@label "
      rows         how many lines it grows to (default 5)
    Without send / stop: `prompt-send` (detail: the text) and `prompt-stop` events.
    Keys: Enter sends, Shift+Enter starts a new line; in a menu ↓ ↑ move, Enter / Tab pick, Escape closes.
--}}
@props([
    'label' => null,
    'placeholder' => null,
    'send' => null,
    'stop' => null,
    'busy' => false,
    'commands' => [],
    'mentions' => [],
    'rows' => 5,
])

@php
    $field = \App\Dashboard\Forms\Field::for($attributes);
    $listId = $field->id.'-menu';
    $options = array_merge(
        array_map(fn ($item) => $item + ['kind' => 'command', 'insert' => '/'.$item['value'].' '], $commands),
        array_map(fn ($item) => $item + ['kind' => 'mention', 'insert' => '@'.$item['label'].' '], $mentions),
    );
    $placeholder ??= __('dashboard.micro.prompt.placeholder');
@endphp

<div x-data="promptInput" x-modelable="draft" data-max-rows="{{ $rows }}"
     @if ($send) data-send="{{ $send }}" @endif @if ($stop) data-stop="{{ $stop }}" @endif @if ($busy) data-busy @endif
     data-text-send="{{ __('dashboard.micro.prompt.send') }}" data-text-stop="{{ __('dashboard.micro.prompt.stop') }}"
     {{ $attributes->except(['class', 'id', 'name'])->class(['prompt-input relative', $attributes->get('class')]) }}>
    @if ($label)
        <label for="{{ $field->id }}" class="sr-only">{{ $label }}</label>
    @endif

    <div class="flex items-end gap-2 rounded-xl border border-input bg-card p-1.5 shadow-xs transition-[border-color,box-shadow] duration-fast focus-within:border-ring focus-within:ring-3 focus-within:ring-ring/20">
        <textarea x-ref="input" id="{{ $field->id }}" rows="1" placeholder="{{ $placeholder }}"
                  @if ($attributes->get('name')) name="{{ $attributes->get('name') }}" @endif
                  @if ($options) aria-autocomplete="list" aria-controls="{{ $listId }}" @endif
                  x-bind:aria-activedescendant="activeDescendant"
                  x-on:input="onInput" x-on:keydown="onKeydown($event)" x-on:click="detect" x-on:blur="onBlur($event)"
                  class="max-h-40 min-h-9 flex-1 resize-none bg-transparent px-2.5 py-2 text-sm leading-5 text-foreground outline-none placeholder:text-muted-foreground"></textarea>
        <button type="button" x-on:click="onTile" x-bind:disabled="tileDisabled" x-bind:aria-label="tileLabel" x-bind:data-ready="readyAttr"
                class="prompt-tile grid size-9 shrink-0 place-items-center rounded-lg bg-subtle text-muted-foreground transition-[background-color,color,transform] duration-fast motion-safe:pointer-fine:active:scale-97 disabled:cursor-not-allowed data-ready:bg-primary data-ready:text-primary-foreground focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring">
            {{-- The shape belongs to prompt-input.js (a render would put the first points back). --}}
            <svg viewBox="0 0 24 24" aria-hidden="true" class="size-5" wire:ignore>
                <polygon x-ref="shape" fill="currentColor" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" points="{{ $busy ? '12,7 17,7 17,12 17,17 7,17 7,12 7,7' : '12,4 19,11 14.5,11 14.5,20 9.5,20 9.5,11 5,11' }}" />
            </svg>
        </button>
    </div>

    @if ($options)
        <div x-ref="panel" id="{{ $listId }}" role="listbox" aria-label="{{ $label ?? __('dashboard.micro.prompt.suggestions') }}"
             x-show="menuOpen" x-cloak
             x-transition:enter="transition duration-moderate ease-out" x-transition:enter-start="scale-95 opacity-0"
             x-transition:leave="transition duration-fast ease-exit" x-transition:leave-end="scale-95 opacity-0"
             class="absolute inset-x-0 bottom-full z-(--z-dropdown) mb-2 max-h-64 origin-bottom overflow-y-auto overscroll-contain rounded-lg border bg-popover p-1 text-popover-foreground shadow-md">
            <div class="relative">
                <span aria-hidden="true" x-bind:style="highlightStyle" x-bind:data-instant="highlightInstant"
                      class="select-menu-highlight pointer-events-none absolute inset-x-0 top-0 rounded-md bg-subtle"></span>
                @foreach ($options as $option)
                    <div role="option" id="{{ $listId }}-{{ $loop->index }}" x-bind="option"
                         data-kind="{{ $option['kind'] }}" data-value="{{ $option['value'] }}" data-label="{{ $option['label'] }}" data-insert="{{ $option['insert'] }}"
                         class="relative flex cursor-default select-none items-center gap-2.5 rounded-md px-2 py-1.5 text-sm">
                        @if ($option['kind'] === 'mention')
                            <x-ui.avatar :name="$option['label']" size="xs" decorative />
                        @else
                            <span class="grid size-5 shrink-0 place-items-center text-muted-foreground"><x-ui.icon :name="$option['icon'] ?? 'command'" size="sm" /></span>
                        @endif
                        <span class="min-w-0 flex-1 truncate">
                            <span class="font-medium">{{ $option['kind'] === 'command' ? '/'.$option['value'] : $option['label'] }}</span>
                            @if ($option['description'] ?? null)
                                <span class="ms-1.5 text-muted-foreground">{{ $option['description'] }}</span>
                            @endif
                        </span>
                    </div>
                @endforeach
                <p x-show="noMatches" class="px-2 py-1.5 text-sm text-muted-foreground">{{ __('dashboard.micro.prompt.no_matches') }}</p>
            </div>
        </div>
    @endif
</div>
