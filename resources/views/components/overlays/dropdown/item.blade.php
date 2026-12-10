{{--
    Dropdown item — an action (button) or a link in <x-overlays.dropdown>.

    <x-overlays.dropdown.item icon="pencil" wire:click="edit(3)">Edit</x-overlays.dropdown.item>
    <x-overlays.dropdown.item icon="external-link" href="/docs">Documentation</x-overlays.dropdown.item>
    <x-overlays.dropdown.item icon="trash" variant="danger" data-confirm="Delete Ana?">Delete</x-overlays.dropdown.item>

    Props: icon, href, type (submit inside a <form>), variant (default | danger), shortcut (shown as keys:
    "mod+e"), disabled, keep-open (choosing it leaves the menu open).
--}}
@props([
    'icon' => null,
    'href' => null,
    'variant' => 'default',
    'shortcut' => null,
    'disabled' => false,
    'keepOpen' => false,
    'type' => 'button',
])

@php($tag = $href && ! $disabled ? 'a' : 'button')

<{{ $tag }} role="menuitem" tabindex="-1"
    @if ($tag === 'a') href="{{ $href }}" {{ \App\Dashboard\Support\Navigate::attributes($href) }} @else type="{{ $type }}" @endif
    @if ($disabled) disabled aria-disabled="true" @endif
    @if ($keepOpen) data-keep-open @endif
    {{ $attributes->class([
        'flex w-full cursor-default select-none items-center gap-2 rounded-md px-2 py-1.5 text-start outline-none',
        'transition-colors duration-instant disabled:opacity-50',
        'focus:bg-subtle' => $variant !== 'danger',
        'text-danger-ink focus:bg-danger-soft' => $variant === 'danger',
    ]) }}>
    @if ($icon)
        <x-ui.icon :name="$icon" size="sm" :class="$variant === 'danger' ? 'shrink-0' : 'shrink-0 text-muted-foreground'" />
    @endif
    <span class="min-w-0 flex-1 truncate">{{ $slot }}</span>
    @if ($shortcut)
        <x-ui.kbd :keys="$shortcut" class="ps-4" />
    @endif
</{{ $tag }}>
