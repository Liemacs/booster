{{--
    Dropdown checkbox item — an on/off option; the menu stays open.

    <x-overlays.dropdown.checkbox-item wire:model.live="showArchived">Show archived</x-overlays.dropdown.checkbox-item>
    <x-overlays.dropdown.checkbox-item checked x-model="compact">Compact rows</x-overlays.dropdown.checkbox-item>

    Props: checked (initial state without a model), disabled.
--}}
@props([
    'checked' => false,
    'disabled' => false,
])

<button type="button" role="menuitemcheckbox" tabindex="-1" data-keep-open
        x-data="menuCheckbox" x-modelable="checked" data-checked="{{ $checked ? 'true' : 'false' }}"
        x-bind:aria-checked="ariaChecked" x-on:click="toggle"
        @if ($disabled) disabled aria-disabled="true" @endif
        {{ $attributes->class('flex w-full cursor-default select-none items-center gap-2 rounded-md px-2 py-1.5 text-start outline-none transition-colors duration-instant focus:bg-subtle disabled:opacity-50') }}>
    <span class="grid size-4 shrink-0 place-items-center text-primary-ink">
        <span x-show="checked" @if (! $checked) x-cloak @endif><x-ui.icon name="check" size="sm" /></span>
    </span>
    <span class="min-w-0 flex-1 truncate">{{ $slot }}</span>
</button>
