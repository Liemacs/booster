{{-- A date range filter. Vars: $filter (DateRangeFilter). --}}
<x-forms.date-range-picker wire:model.live="filters.{{ $filter->name }}" :presets="$filter->presets"
                           :placeholder="$filter->label" aria-label="{{ $filter->label }}" class="w-auto" />
