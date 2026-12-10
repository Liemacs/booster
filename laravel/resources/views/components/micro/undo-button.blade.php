{{--
    Undo button — an action that waits before it happens. Pressed, it turns
    into "Undo" and a fuse burns around its rim; pressing it again (or
    Escape) cancels. When the fuse is out the action runs — only then does
    the server hear of it, so there is nothing to roll back. The fuse waits
    while the pointer rests on the button (after it has left it once) and
    while the tab is hidden.

    <x-micro.undo-button method="revoke" :params="[$session->id]" label="Revoke" icon="log-out" done="Revoked" />
    <x-micro.undo-button method="archive" :params="[$id]" label="Archive" icon="archive" :window="6000" variant="ghost" />
    <x-micro.undo-button label="Delete draft" x-on:undo-commit="…" />        without Livewire: the undo-commit event

    Props
      method, params   the Livewire method to call when the fuse is out (params as a list)
      label, icon      the button at rest
      undo             the label while waiting (default "Undo")
      done             a label shown for a moment after it ran (optional)
      window           ms to change one's mind (default 4000)
      variant, size    as for <x-ui.button> (default outline, sm)
      compact          icons only (the label as a tooltip) — for table rows
    Screen readers hear what will happen and how to cancel it, then that it happened.
--}}
@props([
    'method' => null,
    'params' => [],
    'label',
    'icon' => null,
    'undo' => null,
    'done' => null,
    'window' => 4000,
    'variant' => 'outline',
    'size' => 'sm',
    'compact' => false,
])

@php
    $undo ??= __('dashboard.micro.undo');
@endphp

<x-ui.button :$variant :$size :square="$compact" data-state="idle" class="undo-button"
             :attributes="$attributes->merge([
                 'x-data' => 'undoButton',
                 'x-on:click' => 'press',
                 'x-on:keydown.escape' => 'escape($event)',
                 'x-on:pointerenter' => 'hold',
                 'x-on:pointerleave' => 'release',
                 'x-bind:data-state' => 'state',
                 'x-bind:aria-label' => 'ariaLabel',
                 'data-method' => $method,
                 'data-params' => json_encode(array_values($params)),
                 'data-window' => $window,
                 'data-label' => $label,
                 'data-done' => $done,
                 'data-text-pending' => __('dashboard.micro.undo_pending', ['action' => $label]),
                 'data-text-undone' => __('dashboard.micro.undo_cancelled', ['action' => $label]),
                 'data-text-done' => $done ?? __('dashboard.micro.undo_done', ['action' => $label]),
                 'data-text-undo' => __('dashboard.micro.undo_action', ['action' => $label]),
                 ...($compact ? ['x-bind:title' => 'ariaLabel'] : []),
             ])">
    <span class="undo-faces grid">
        <span data-face="idle" class="undo-face inline-flex items-center justify-center gap-1.5">
            @if ($icon)
                <x-ui.icon :name="$icon" size="sm" />
            @endif
            @if (! $compact || ! $icon)
                {{ $label }}
            @endif
        </span>
        <span data-face="pending" aria-hidden="true" class="undo-face inline-flex items-center justify-center gap-1.5">
            <x-ui.icon name="undo" size="sm" />
            @unless ($compact)
                {{ $undo }}
            @endunless
            <span class="tabular-nums text-muted-foreground" x-text="seconds"></span>
        </span>
        @if ($done)
            <span data-face="done" aria-hidden="true" class="undo-face inline-flex items-center justify-center gap-1.5 text-success-ink">
                <x-ui.icon name="check" size="sm" />
                @unless ($compact)
                    {{ $done }}
                @endunless
            </span>
        @endif
    </span>
    <svg aria-hidden="true" class="undo-rim pointer-events-none absolute inset-0 size-full overflow-visible">
        <rect x-ref="rim" pathLength="1" />
    </svg>
</x-ui.button>
