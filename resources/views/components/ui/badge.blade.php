{{--
    Badge — a short label: status, count, category.

    <x-ui.badge>Draft</x-ui.badge>
    <x-ui.badge tone="success" dot>Active</x-ui.badge>
    <x-ui.badge tone="danger" variant="solid">3</x-ui.badge>
    <x-ui.badge tone="info" icon="sparkles" variant="outline">New</x-ui.badge>

    Props
      tone      neutral | primary | success | warning | danger | info
      variant   soft (default) | solid | outline
      size      sm | md
      dot       leading dot in the tone colour
      icon      leading icon name
--}}
@props([
    'tone' => 'neutral',
    'variant' => 'soft',
    'size' => 'md',
    'dot' => false,
    'icon' => null,
])

@php
    $tones = [
        //          soft                                   solid                                        dot
        'neutral' => ['bg-subtle text-foreground', 'bg-foreground text-background', 'bg-muted-foreground'],
        'primary' => ['bg-primary-soft text-primary-ink', 'bg-primary text-primary-foreground', 'bg-primary'],
        'success' => ['bg-success-soft text-success-ink', 'bg-success text-success-foreground', 'bg-success'],
        'warning' => ['bg-warning-soft text-warning-ink', 'bg-warning text-warning-foreground', 'bg-warning'],
        'danger' => ['bg-danger-soft text-danger-ink', 'bg-danger text-danger-foreground', 'bg-danger'],
        'info' => ['bg-info-soft text-info-ink', 'bg-info text-info-foreground', 'bg-info'],
    ];
    [$soft, $solid, $dotColor] = $tones[$tone] ?? $tones['neutral'];
@endphp

<span {{ $attributes->class([
    'inline-flex max-w-full shrink-0 items-center whitespace-nowrap rounded-full font-medium',
    'h-5 gap-1 px-1.5 text-xs' => $size === 'sm',
    'h-6 gap-1.5 px-2 text-xs' => $size !== 'sm',
    $soft => $variant === 'soft',
    $solid => $variant === 'solid',
    'border bg-card text-foreground' => $variant === 'outline',
]) }}>
    @if ($dot)
        <span aria-hidden="true" @class(['size-1.5 shrink-0 rounded-full', $variant === 'solid' ? 'bg-current' : $dotColor])></span>
    @endif
    @if ($icon)
        <x-ui.icon :name="$icon" :size="$size === 'sm' ? 'xs' : 'sm'" />
    @endif
    <span class="truncate">{{ $slot }}</span>
</span>
