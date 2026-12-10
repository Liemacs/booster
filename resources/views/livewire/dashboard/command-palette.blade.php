<div x-data="commandPalette" data-pages="{{ json_encode($pages) }}" data-actions="{{ json_encode($actions) }}"
     @if ($searches) data-searches @endif data-recent="{{ (int) config('dashboard.command_palette.recent', 5) }}"
     data-sprite="{{ \App\Dashboard\Support\IconSprite::url() }}"
     data-recent-label="{{ __('dashboard.palette.recent') }}" data-pages-label="{{ __('dashboard.palette.pages') }}"
     data-actions-label="{{ __('dashboard.palette.actions') }}" data-empty-label="{{ __('dashboard.palette.empty') }}"
     class="contents">
    <div x-show="open" x-cloak class="fixed inset-0 z-(--z-modal)" x-on:keydown.escape.prevent.stop="close">
        <div x-show="open" aria-hidden="true" x-on:click="close" class="absolute inset-0 bg-overlay backdrop-blur-2xs"
             x-transition:enter="transition-opacity duration-moderate ease-out" x-transition:enter-start="opacity-0"
             x-transition:leave="transition-opacity duration-fast ease-exit" x-transition:leave-end="opacity-0"></div>

        <div class="pointer-events-none relative flex justify-center px-3 pt-[12dvh] sm:px-6">
            <div x-show="open" x-trap.inert.noscroll="open" role="dialog" aria-modal="true" aria-label="{{ __('dashboard.palette.label') }}"
                 x-transition:enter="transition duration-moderate ease-out" x-transition:enter-start="-translate-y-2 scale-98 opacity-0"
                 x-transition:leave="transition duration-fast ease-exit" x-transition:leave-end="scale-98 opacity-0"
                 class="pointer-events-auto flex max-h-[min(34rem,76dvh)] w-full max-w-xl flex-col overflow-hidden rounded-xl border bg-popover text-popover-foreground shadow-lg">
                <div class="flex shrink-0 items-center gap-3 border-b px-4">
                    <x-ui.icon name="search" class="shrink-0 text-muted-foreground" />
                    <input x-ref="input" x-model="query" x-on:keydown="onInputKeydown($event)" type="text" autocomplete="off" spellcheck="false"
                           role="combobox" aria-expanded="true" aria-controls="command-palette-list" aria-autocomplete="list"
                           x-bind:aria-activedescendant="activeId" aria-label="{{ __('dashboard.palette.label') }}"
                           placeholder="{{ __('dashboard.palette.placeholder') }}"
                           class="h-14 min-w-0 flex-1 bg-transparent text-base outline-none placeholder:text-muted-foreground sm:text-sm">
                    <span x-show="loading" x-cloak class="shrink-0 text-muted-foreground"><x-feedback.spinner size="sm" /></span>
                    <x-ui.kbd class="hidden shrink-0 sm:inline-flex">Esc</x-ui.kbd>
                </div>

                <div x-ref="list" id="command-palette-list" role="listbox" aria-label="{{ __('dashboard.palette.label') }}"
                     class="min-h-0 flex-1 overflow-y-auto overscroll-contain p-2">
                    <template x-for="section in sections" :key="section.key">
                        <div role="group" x-bind:aria-label="section.label" class="pb-1">
                            <p aria-hidden="true" x-text="section.label" class="px-2 pt-2 pb-1 text-xs font-medium text-muted-foreground"></p>
                            <template x-for="entry in section.entries" :key="entry.key">
                                <div role="option" x-bind="option" x-bind:id="optionId(entry.index)" x-bind:data-index="entry.index"
                                     x-bind:aria-selected="isActive(entry.index)"
                                     class="group/option flex cursor-default items-center gap-3 rounded-md px-2 py-1.5 text-sm text-foreground/90 aria-selected:bg-subtle aria-selected:text-foreground">
                                    <template x-if="entry.initials">
                                        <span aria-hidden="true" x-bind:style="avatarStyle(entry)" x-text="entry.initials"
                                              class="avatar-tint grid size-7 shrink-0 place-items-center rounded-full text-3xs font-semibold"></span>
                                    </template>
                                    <template x-if="! entry.initials">
                                        <span aria-hidden="true" class="grid size-7 shrink-0 place-items-center rounded-md border bg-card text-muted-foreground group-aria-selected/option:text-foreground">
                                            <svg class="size-4" focusable="false"><use x-bind:href="iconHref(entry)"></use></svg>
                                        </span>
                                    </template>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate">
                                            <template x-for="(part, i) in entry.parts" :key="i">
                                                <span x-text="part.text" x-bind:class="part.hit ? 'font-semibold text-foreground' : ''"></span>
                                            </template>
                                        </span>
                                        <span x-show="entry.hint" x-text="entry.hint" class="block truncate text-xs text-muted-foreground"></span>
                                    </span>
                                    <kbd x-show="entry.shortcut" x-text="entry.shortcut"
                                         class="inline-grid h-5 min-w-5 shrink-0 place-items-center rounded-xs border bg-muted px-1 font-sans text-xs text-muted-foreground"></kbd>
                                    <x-ui.icon name="arrow-right" size="sm" class="invisible shrink-0 text-muted-foreground group-aria-selected/option:visible" />
                                </div>
                            </template>
                        </div>
                    </template>

                    {{-- The server is still looking. --}}
                    <div x-show="loading" x-cloak aria-hidden="true" class="space-y-1 px-2 pt-2">
                        <p class="pb-1 text-xs font-medium text-muted-foreground">{{ __('dashboard.palette.searching') }}</p>
                        @foreach ([60, 44] as $width)
                            <div class="flex items-center gap-3 py-1.5">
                                <span class="size-7 shrink-0 animate-pulse-soft rounded-full bg-muted"></span>
                                <span class="flex-1 space-y-1.5">
                                    <span class="block h-3 animate-pulse-soft rounded-xs bg-muted" style="width: {{ $width }}%"></span>
                                    <span class="block h-2.5 w-1/3 animate-pulse-soft rounded-xs bg-muted"></span>
                                </span>
                            </div>
                        @endforeach
                    </div>

                    <div x-show="empty" x-cloak role="status" class="px-4 py-10 text-center">
                        <p class="text-sm font-medium" x-text="emptyText()"></p>
                        <p class="mt-1 text-sm text-muted-foreground">{{ __('dashboard.palette.empty_hint') }}</p>
                    </div>
                </div>

                <div aria-hidden="true" class="hidden shrink-0 items-center gap-4 border-t px-4 py-2 text-xs text-muted-foreground sm:flex">
                    <span class="inline-flex items-center gap-1.5"><x-ui.kbd keys="up" /><x-ui.kbd keys="down" /> {{ __('dashboard.palette.navigate') }}</span>
                    <span class="inline-flex items-center gap-1.5"><x-ui.kbd keys="enter" /> {{ __('dashboard.palette.open') }}</span>
                    <span class="inline-flex items-center gap-1.5"><x-ui.kbd>Esc</x-ui.kbd> {{ __('dashboard.palette.close') }}</span>
                </div>
            </div>
        </div>
    </div>
</div>
