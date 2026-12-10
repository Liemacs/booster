{{--
    List item — one row of <x-data-display.list>.

    Props
      title, description   the main line and a quieter one
      avatar               a person's name (initials avatar) · or icon: an icon name
      meta                 short text on the right (a time, a count)
      href                 the row links (the title carries the link; actions stay separate)
      current              marks the current user / item: "(you)" after the title
    Slots: leading (instead of avatar / icon), actions (buttons at the end), default (extra content under the text).
--}}
@aware(['variant' => 'lines'])
@props([
    'title',
    'description' => null,
    'avatar' => null,
    'icon' => null,
    'meta' => null,
    'href' => null,
    'current' => false,
])

<li {{ $attributes->class([
    'relative flex items-center gap-3',
    'py-3 first:pt-0 last:pb-0' => $variant === 'lines',
    'rounded-lg bg-muted/70 px-3 py-2.5' => $variant === 'bands',
    'transition-colors duration-fast hover:bg-muted' => $href && $variant === 'bands',
]) }}>
    @isset($leading)
        {{ $leading }}
    @elseif ($avatar)
        <x-ui.avatar :name="$avatar" size="sm" decorative />
    @elseif ($icon)
        <span class="grid size-8 shrink-0 place-items-center rounded-md bg-subtle text-muted-foreground"><x-ui.icon :name="$icon" size="sm" /></span>
    @endisset

    <div class="min-w-0 flex-1">
        <p class="truncate text-sm font-medium">
            @if ($href)
                <a href="{{ $href }}" class="after:absolute after:inset-0 focus-visible:outline-none">{{ $title }}</a>
            @else
                {{ $title }}
            @endif
            @if ($current)
                <span class="font-normal text-muted-foreground">{{ __('dashboard.data.you') }}</span>
            @endif
        </p>
        @if ($description)
            <p class="truncate text-xs text-muted-foreground">{{ $description }}</p>
        @endif
        {{ $slot }}
    </div>

    @if ($meta)
        <span class="shrink-0 text-xs text-muted-foreground tabular-nums">{{ $meta }}</span>
    @endif
    @isset($actions)
        <div class="relative z-10 flex shrink-0 items-center gap-1">{{ $actions }}</div>
    @endisset
</li>
