{{--
    One event of <x-data-display.timeline>.

    Props
      actor      who did it (initials avatar and a bold name before the text)
      icon       instead of the avatar, an icon in a small circle
      tone       neutral (default) | primary | success | warning | danger | info — the icon's colour
      time       when (short text; put the full date in `datetime`)
      datetime   machine-readable time for <time>
    Slot: what happened; `details` slot: a quoted block under it (a comment, a diff).
--}}
@props([
    'actor' => null,
    'icon' => null,
    'tone' => 'neutral',
    'time' => null,
    'datetime' => null,
])

@php
    $tones = [
        'neutral' => 'bg-subtle text-muted-foreground', 'primary' => 'bg-primary-soft text-primary-ink',
        'success' => 'bg-success-soft text-success-ink', 'warning' => 'bg-warning-soft text-warning-ink',
        'danger' => 'bg-danger-soft text-danger-ink', 'info' => 'bg-info-soft text-info-ink',
    ];
@endphp

<li {{ $attributes->class('relative flex gap-3 pb-5 last:pb-0') }}>
    {{-- The line between markers; the last item has none. --}}
    <span aria-hidden="true" class="absolute top-8 bottom-0 left-[15.5px] w-px bg-border [li:last-child>&]:hidden"></span>

    @if ($icon)
        <span @class(['relative grid size-8 shrink-0 place-items-center rounded-full ring-4 ring-card', $tones[$tone] ?? $tones['neutral']])>
            <x-ui.icon :name="$icon" size="sm" />
        </span>
    @elseif ($actor)
        <x-ui.avatar :name="$actor" size="md" decorative class="relative ring-4 ring-card" />
    @else
        <span class="relative grid size-8 shrink-0 place-items-center"><span class="size-2.5 rounded-full bg-control ring-4 ring-card"></span></span>
    @endif

    <div class="min-w-0 flex-1 pt-1.5">
        <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-0.5 text-sm">
            <p class="min-w-0">
                @if ($actor)
                    <span class="font-medium">{{ $actor }}</span>
                @endif
                <span class="text-muted-foreground [&_strong]:font-medium [&_strong]:text-foreground">{{ $slot }}</span>
            </p>
            @if ($time)
                <time @if ($datetime) datetime="{{ $datetime }}" @endif class="shrink-0 text-xs text-muted-foreground tabular-nums">{{ $time }}</time>
            @endif
        </div>
        @isset($details)
            <div class="mt-2 rounded-md border bg-muted/60 px-3 py-2 text-sm">{{ $details }}</div>
        @endisset
    </div>
</li>
