{{-- A several-choice filter: a button with the number chosen, a list of checkboxes. Vars: $filter (SelectFilter), $value (list). --}}
<x-overlays.popover :title="$filter->label" width="w-60">
    <x-slot:trigger>
        <x-ui.button variant="outline" icon-trailing="chevron-down">
            {{ $filter->label }}
            @if ($value !== [])
                <x-ui.badge size="sm" tone="primary" class="tabular-nums">{{ count($value) }}</x-ui.badge>
            @endif
        </x-ui.button>
    </x-slot:trigger>

    <div class="max-h-72 space-y-2.5 overflow-y-auto">
        @foreach ($filter->options as $option => $label)
            <x-forms.checkbox :label="$label" value="{{ $option }}" wire:model.live="filters.{{ $filter->name }}" />
        @endforeach
    </div>
</x-overlays.popover>
