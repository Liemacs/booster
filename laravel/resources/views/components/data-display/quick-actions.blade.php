{{--
    Quick actions — the few things people do most, as tiles.

    <x-data-display.quick-actions :actions="[
        ['label' => 'Invite a user', 'icon' => 'user-plus', 'href' => '/users/invite', 'description' => 'Send an email invitation', 'shortcut' => 'mod+i'],
        ['label' => 'New report', 'icon' => 'file-text', 'attributes' => ['wire:click' => 'newReport']],
    ]" />

    Each action: label, icon, description, href (a link) or attributes (for a
    button: wire:click, data-open-overlay …), shortcut (shown as keys).
    Props: columns (the most per row: 2 | 3 | 4, default 4).
--}}
@props([
    'actions' => [],
    'columns' => 4,
])

@php
    $grid = [2 => '@md:grid-cols-2', 3 => '@md:grid-cols-3', 4 => '@md:grid-cols-2 @3xl:grid-cols-4'][$columns] ?? '@md:grid-cols-2 @3xl:grid-cols-4';
    $tile = 'group flex h-full items-start gap-3 rounded-lg border bg-card p-4 text-start transition-[background-color,border-color] duration-fast hover:border-input hover:bg-muted/60';
@endphp

<div class="@container">
    <ul role="list" {{ $attributes->class(['grid gap-3', $grid]) }}>
        @foreach ($actions as $action)
            @php
                $tag = isset($action['href']) ? 'a' : 'button';
                $extra = new \Illuminate\View\ComponentAttributeBag(isset($action['href']) ? ['href' => $action['href']] : ['type' => 'button', ...($action['attributes'] ?? [])]);
            @endphp
            <li>
                <{{ $tag }} {{ $extra->class([$tile, 'w-full']) }}>
                    @if ($action['icon'] ?? null)
                        <span class="grid size-9 shrink-0 place-items-center rounded-md bg-primary-soft text-primary-ink transition-transform duration-base ease-out motion-safe:group-hover:scale-105">
                            <x-ui.icon :name="$action['icon']" />
                        </span>
                    @endif
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-medium">{{ $action['label'] }}</span>
                        @if ($action['description'] ?? null)
                            <span class="block text-xs text-muted-foreground">{{ $action['description'] }}</span>
                        @endif
                    </span>
                    @if ($action['shortcut'] ?? null)
                        <x-ui.kbd :keys="$action['shortcut']" class="shrink-0" />
                    @endif
                </{{ $tag }}>
            </li>
        @endforeach
    </ul>
</div>
