{{--
    Alert — an inline message about the page or a part of it.

    <x-feedback.alert tone="warning" title="Payment method expires soon">
        Update it before 30 June to avoid an interruption.
        <x-slot:actions><x-ui.button size="sm" variant="outline">Update</x-ui.button></x-slot:actions>
    </x-feedback.alert>

    <x-feedback.alert tone="success" dismissible>Your changes were saved.</x-feedback.alert>

    Props
      tone         info (default) | success | warning | danger | neutral
      title        bold first line (optional)
      icon         overrides the tone's icon; false hides it
      dismissible  adds a close button (the alert fades out)
    Static alerts carry no live role; pass role="alert" (urgent) or
    role="status" when the alert appears in response to an action.
--}}
@props([
    'tone' => 'info',
    'title' => null,
    'icon' => null,
    'dismissible' => false,
])

@php
    $tones = [
        //           surface                                                    icon colour          default icon
        'info' => ['border-info/25 bg-info-soft', 'text-info-ink', 'info'],
        'success' => ['border-success/25 bg-success-soft', 'text-success-ink', 'check-circle'],
        'warning' => ['border-warning/40 bg-warning-soft', 'text-warning-ink', 'alert-triangle'],
        'danger' => ['border-danger/25 bg-danger-soft', 'text-danger-ink', 'alert-circle'],
        'neutral' => ['bg-muted', 'text-muted-foreground', 'info'],
    ];
    [$surface, $ink, $defaultIcon] = $tones[$tone] ?? $tones['info'];
    $icon = $icon === false ? null : ($icon ?? $defaultIcon);
@endphp

<div @if ($dismissible) x-data="dismissible" x-show="open" x-transition:leave="transition-opacity duration-base ease-exit" x-transition:leave-end="opacity-0" @endif
     {{ $attributes->class(['flex gap-3 rounded-lg border p-4 text-foreground', $surface]) }}>
    @if ($icon)
        <x-ui.icon :name="$icon" @class(['mt-px', $ink]) />
    @endif

    <div class="min-w-0 flex-1 space-y-1">
        @if ($title)
            <p @class(['font-medium', $ink])>{{ $title }}</p>
        @endif
        @if ($slot->isNotEmpty())
            <div>{{ $slot }}</div>
        @endif
        @isset($actions)
            <div class="flex flex-wrap items-center gap-2 pt-2">{{ $actions }}</div>
        @endisset
    </div>

    @if ($dismissible)
        <button type="button" x-on:click="dismiss" aria-label="{{ __('dashboard.feedback.dismiss') }}"
                class="-m-1 grid size-7 shrink-0 place-items-center rounded-sm text-muted-foreground transition-colors hover:bg-foreground/5 hover:text-foreground">
            <x-ui.icon name="x" size="sm" />
        </button>
    @endif
</div>
