{{--
    Empty state — what to show when there is nothing to show, and what to
    do about it. Say *why* it is empty: "no users yet" (invite the first
    one) is not the same as "no users match these filters" (clear them).

    <x-feedback.empty-state icon="users" title="No users yet" description="Invite people to collaborate.">
        <x-ui.button icon="user-plus">Invite user</x-ui.button>
    </x-feedback.empty-state>

    <x-feedback.empty-state icon="search" title="No results" description="Nothing matches “inv-2024”." variant="plain" size="sm">
        <x-ui.button variant="outline" size="sm" wire:click="clearFilters">Clear filters</x-ui.button>
    </x-feedback.empty-state>

    Props: icon, title, description, variant (dashed | plain), size (md | sm).
    The slot holds the actions.
--}}
@props([
    'icon' => 'inbox',
    'title',
    'description' => null,
    'variant' => 'dashed',
    'size' => 'md',
])

<div {{ $attributes->class([
    'flex flex-col items-center justify-center text-center',
    'rounded-lg border border-dashed border-input' => $variant === 'dashed',
    'gap-3 px-6 py-12' => $size === 'md',
    'gap-2 px-4 py-8' => $size === 'sm',
]) }}>
    @if ($icon)
        <span @class(['grid place-items-center rounded-full bg-subtle text-muted-foreground', 'size-12' => $size === 'md', 'size-10' => $size === 'sm'])>
            <x-ui.icon :name="$icon" :size="$size === 'md' ? 'lg' : 'md'" />
        </span>
    @endif

    <div class="max-w-sm space-y-1">
        <p @class(['font-medium text-foreground', 'text-base' => $size === 'md'])>{{ $title }}</p>
        @if ($description)
            <p class="text-muted-foreground">{{ $description }}</p>
        @endif
    </div>

    @if ($slot->isNotEmpty())
        <div class="flex flex-wrap items-center justify-center gap-2 pt-1">{{ $slot }}</div>
    @endif
</div>
