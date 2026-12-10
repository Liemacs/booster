{{--
    Error state — a part of the page could not load. Says what happened and
    offers a way forward instead of a dead end.

    <x-feedback.error-state retry="loadReport" />
    <x-feedback.error-state title="Charts are unavailable" description="The analytics service did not respond.">
        <x-ui.button variant="ghost" size="sm" href="/status">Service status</x-ui.button>
    </x-feedback.error-state>

    Props: title, description (sensible defaults), retry (Livewire method for
    a "Try again" button that shows its own loading state), size (md | sm).
    The slot adds further actions. Announced to screen readers (role=alert).
--}}
@props([
    'title' => null,
    'description' => null,
    'retry' => null,
    'size' => 'md',
])

<div role="alert" {{ $attributes->class([
    'flex flex-col items-center justify-center rounded-lg border border-danger/20 bg-danger-soft/40 text-center',
    'gap-3 px-6 py-12' => $size === 'md',
    'gap-2 px-4 py-8' => $size === 'sm',
]) }}>
    <span @class(['grid place-items-center rounded-full bg-danger-soft text-danger-ink', 'size-12' => $size === 'md', 'size-10' => $size === 'sm'])>
        <x-ui.icon name="alert-triangle" :size="$size === 'md' ? 'lg' : 'md'" />
    </span>

    <div class="max-w-sm space-y-1">
        <p @class(['font-medium text-foreground', 'text-base' => $size === 'md'])>{{ $title ?? __('dashboard.feedback.error_title') }}</p>
        <p class="text-muted-foreground">{{ $description ?? __('dashboard.feedback.error_description') }}</p>
    </div>

    @if ($retry || $slot->isNotEmpty())
        <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
            @if ($retry)
                <x-ui.button variant="outline" size="sm" icon="refresh" wire:click="{{ $retry }}">{{ __('dashboard.feedback.retry') }}</x-ui.button>
            @endif
            {{ $slot }}
        </div>
    @endif
</div>
