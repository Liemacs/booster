{{--
    Heading with the type scale of the system. The level (h1–h6) is about
    document structure, the size about looks — they are chosen separately.

    <x-ui.heading level="1" size="xl">Users</x-ui.heading>
    <x-ui.heading size="micro">Overview</x-ui.heading>

    Sizes: xl (page title) · lg (section) · md (card title) · sm (group label)
           · label (a quiet section label above a group) · micro (small uppercase label)
--}}
@props([
    'level' => 2,
    'size' => 'lg',
])

@php
    $sizes = [
        'xl' => 'text-2xl font-semibold tracking-tight',
        'lg' => 'text-lg font-semibold tracking-tight',
        'md' => 'text-base font-medium',
        'sm' => 'text-sm font-semibold',
        'label' => 'text-sm font-medium text-muted-foreground',
        'micro' => 'text-xs font-semibold uppercase tracking-wide text-muted-foreground',
    ];
    $tag = 'h'.max(1, min(6, (int) $level));
@endphp

<{{ $tag }} {{ $attributes->class($sizes[$size] ?? $sizes['lg']) }}>{{ $slot }}</{{ $tag }}>
