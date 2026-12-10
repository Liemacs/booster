{{--
    Button — the one button of the system (links look like buttons through it too).

    <x-ui.button>Save</x-ui.button>
    <x-ui.button variant="outline" icon="plus">New user</x-ui.button>
    <x-ui.button wire:click="save">Save</x-ui.button>                 spinner while `save` runs
    <x-ui.button type="submit" loading="save">Save</x-ui.button>      form submitted with wire:submit="save"
    <x-ui.button href="/users" variant="ghost" icon-trailing="arrow-right">All users</x-ui.button>

    Props
      variant        primary | secondary | outline | ghost | danger | danger-ghost (quiet, for a
                     destructive action beside others) | link
      size           xs | sm | md | lg (control heights, compact-density aware)
      icon           leading icon name;  icon-trailing: trailing icon name
      href           renders an <a>; internal links use wire:navigate when enabled
      loading        auto (follows this button's wire:click) | a Livewire method name |
                     true (always busy) | false
      disabled, full (full width), square (icon-only, width = height)

    While loading the label stays in place (transparent, so it still names the
    button for screen readers) and a spinner sits on top: the width never changes.
--}}
@props([
    'variant' => 'primary',
    'size' => 'md',
    'icon' => null,
    'iconTrailing' => null,
    'href' => null,
    'type' => 'button',
    'loading' => 'auto',
    'disabled' => false,
    'full' => false,
    'square' => false,
    'navigate' => null,
])

@php
    $variants = [
        'primary' => 'bg-primary text-primary-foreground shadow-xs hover:bg-primary-hover',
        'secondary' => 'bg-subtle text-foreground hover:bg-subtle-hover',
        'outline' => 'border border-input bg-card text-foreground shadow-xs hover:bg-muted',
        'ghost' => 'text-foreground hover:bg-subtle',
        'danger' => 'bg-danger text-danger-foreground shadow-xs hover:bg-danger-hover',
        'danger-ghost' => 'text-danger-ink hover:bg-danger-soft',
        'link' => 'text-primary-ink underline-offset-4 hover:underline',
    ];
    $sizes = [
        'xs' => ['h-control-xs gap-1 px-2 text-xs rounded-sm', 'size-control-xs rounded-sm', 'xs'],
        'sm' => ['h-control-sm gap-1.5 px-3 rounded-md', 'size-control-sm rounded-md', 'sm'],
        'md' => ['h-control-md gap-2 px-3.5 rounded-md', 'size-control-md rounded-md', 'md'],
        'lg' => ['h-control-lg gap-2 px-4 rounded-md', 'size-control-lg rounded-md', 'md'],
    ];
    [$sizeClasses, $squareClasses, $iconSize] = $sizes[$size] ?? $sizes['md'];
    $isLink = $variant === 'link';

    // Livewire action this button waits for: its own wire:click, or an explicit method name.
    $target = match (true) {
        $loading === 'auto' => $attributes->wire('click')->value() ?: null,
        is_string($loading) => $loading,
        default => null,
    };
    $busy = $loading === true;

    $tag = $href ? 'a' : 'button';
    $navigate ??= \App\Dashboard\Support\Navigate::enabled() && \App\Dashboard\Support\Navigate::internal($href);

    $attrs = $href
        ? array_filter([
            'href' => $disabled ? null : $href,
            'aria-disabled' => $disabled ? 'true' : null,
            'tabindex' => $disabled ? '-1' : null,
            'wire:navigate' => $navigate && ! $disabled,
        ])
        : array_filter([
            'type' => $type,
            'disabled' => $disabled || $busy,
            'aria-busy' => $busy ? 'true' : null,
        ]);
@endphp

<{{ $tag }} @if ($target) wire:loading.attr="disabled" wire:target="{{ $target }}" @endif
    {{ $attributes->merge($attrs)->class([
        'relative inline-flex shrink-0 select-none items-center justify-center whitespace-nowrap font-medium',
        'transition-[background-color,border-color,color,transform] duration-fast ease-out',
        'motion-safe:pointer-fine:active:scale-97 disabled:cursor-not-allowed',
        $variants[$variant] ?? $variants['primary'],
        $isLink ? 'min-h-6 gap-1.5' : ($square ? $squareClasses : $sizeClasses),
        'w-full' => $full,
        'pointer-events-none opacity-50' => $disabled,
    ]) }}>
    <span @class(['inline-flex items-center', $isLink ? 'gap-1.5' : 'gap-[inherit]', 'opacity-0' => $busy])
          @if ($target) wire:loading.class="opacity-0" wire:target="{{ $target }}" @endif>
        @if ($icon)
            <x-ui.icon :name="$icon" :size="$iconSize" />
        @endif
        {{ $slot }}
        @if ($iconTrailing)
            <x-ui.icon :name="$iconTrailing" :size="$iconSize" />
        @endif
    </span>

    @if ($target || $busy)
        <span @if ($target) wire:loading.flex wire:target="{{ $target }}" @endif
              @class(['absolute inset-0 items-center justify-center', 'hidden' => ! $busy, 'flex' => $busy])>
            <x-feedback.spinner :size="$iconSize" />
        </span>
    @endif
</{{ $tag }}>
