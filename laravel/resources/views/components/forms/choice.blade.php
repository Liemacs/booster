{{--
    Layout shared by checkboxes and radios (internal building block): the
    control, its label, description and — when disabled — the reason. The
    whole row is the <label>, so clicking anywhere toggles the control; the
    card variant turns it into a bordered option that highlights when
    selected.

    Used by <x-forms.checkbox> and <x-forms.radio>; not meant to be used directly.
--}}
@props([
    'for',
    'label' => null,
    'description' => null,
    'reason' => null,
    'descriptionId' => null,
    'variant' => 'default',
    'disabled' => false,
])

<label for="{{ $for }}" {{ $attributes->class([
    'group/choice relative flex items-start gap-3',
    'cursor-pointer' => ! $disabled,
    'cursor-not-allowed' => $disabled,
    'rounded-lg border bg-card p-3.5 transition-colors duration-fast has-checked:border-primary has-checked:bg-primary-soft/50 has-[:focus-visible]:ring-3 has-[:focus-visible]:ring-ring/25' => $variant === 'card',
    'hover:bg-muted' => $variant === 'card' && ! $disabled,
    'opacity-60' => $disabled,
]) }}>
    <span class="flex h-5 shrink-0 items-center">{{ $control }}</span>

    @if ($label || $description || $reason)
        <span class="min-w-0 space-y-0.5">
            @if ($label)
                <span class="block font-medium leading-5 text-foreground">{{ $label }}</span>
            @endif
            @if ($description || $reason)
                <span id="{{ $descriptionId }}" class="block text-muted-foreground">
                    {{ $description }}
                    @if ($reason)
                        <span class="mt-0.5 flex items-center gap-1 text-xs">
                            <x-ui.icon name="lock" size="xs" />
                            {{ $reason }}
                        </span>
                    @endif
                </span>
            @endif
        </span>
    @endif
</label>
