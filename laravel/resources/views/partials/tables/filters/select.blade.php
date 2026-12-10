{{-- A single-choice filter in the toolbar: a select menu ("Role: All"), as tall as the buttons beside it. Vars: $filter (SelectFilter). --}}
<x-micro.select-menu :label="$filter->label" size="md" wire:model.live="filters.{{ $filter->name }}"
                     :options="['' => __('dashboard.tables.all')] + $filter->options" />
