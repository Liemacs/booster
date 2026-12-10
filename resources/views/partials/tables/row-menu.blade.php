{{-- The table's shared row menu (resources/js/tables/row-menu.js): every menu action once, shown per row. Vars: $actions (RowAction, not inline). --}}
@php
    $ordered = collect($actions)->reject(fn ($action) => $action->inline)->sortBy(fn ($action) => $action->tone === 'danger')->values();
@endphp

<div x-ref="panel" x-show="open" x-cloak x-bind:style="panelStyle" x-bind:id="panelId" x-bind:aria-label="menuLabel" role="menu" tabindex="-1"
     x-on:keydown="onPanelKeydown($event)" x-on:click="onPanelClick($event)"
     x-on:pointermove="onPanelPointerMove($event)" x-on:pointerleave="onPanelPointerLeave"
     x-transition:enter="transition duration-moderate ease-out" x-transition:enter-start="scale-95 opacity-0"
     x-transition:leave="transition duration-fast ease-exit" x-transition:leave-end="scale-95 opacity-0"
     class="min-w-44 z-(--z-dropdown) max-w-[calc(100vw-1rem)] overflow-y-auto overscroll-contain rounded-lg border bg-popover p-1 text-popover-foreground shadow-md focus:outline-none">
    @foreach ($ordered as $action)
        @if ($action->tone === 'danger' && ! $loop->first && $ordered[$loop->index - 1]->tone !== 'danger')
            <x-overlays.dropdown.separator x-show="separated" />
        @endif
        <x-overlays.dropdown.item :icon="$action->icon" :variant="$action->tone === 'danger' ? 'danger' : 'default'"
                                  :href="$action->kind() === 'link' ? '#' : null" x-bind="rowItem"
                                  data-action="{{ $action->name }}" data-tone="{{ $action->tone }}"
                                  :data-open-overlay="$action->drawer" :data-link="$action->kind() === 'link' ? '' : null">
            {{ $action->label }}
        </x-overlays.dropdown.item>
    @endforeach
</div>
