{{--
    The options of a listbox (multi-select, combobox). Each option is
    value => label, or value => ['label' => …, 'description' => …].
    Vars: $options, $listId, $search (server search property or null).
--}}
@forelse ($options as $optionValue => $option)
    @php([$optionLabel, $description] = is_array($option) ? [$option['label'], $option['description'] ?? null] : [$option, null])
    <li role="option" id="{{ $listId }}-{{ $loop->index }}" wire:key="{{ $listId }}-{{ $optionValue }}"
        data-value="{{ $optionValue }}" data-label="{{ $optionLabel }}" x-bind="option"
        class="group flex cursor-default select-none items-center gap-2 rounded-md px-2 py-1.5 data-active:bg-subtle">
        <span class="min-w-0 flex-1">
            <span class="block truncate">{{ $optionLabel }}</span>
            @if ($description)
                <span class="block truncate text-xs text-muted-foreground">{{ $description }}</span>
            @endif
        </span>
        <x-ui.icon name="check" size="sm" class="invisible shrink-0 text-primary-ink group-aria-selected:visible" />
    </li>
@empty
    @if ($search)
        <li role="presentation" class="px-2 py-1.5 text-muted-foreground">{{ __('dashboard.forms.no_results') }}</li>
    @endif
@endforelse

@if ($search)
    <li role="presentation" wire:loading.flex wire:target="{{ $search }}" class="hidden items-center gap-2 px-2 py-1.5 text-muted-foreground">
        <x-feedback.spinner size="sm" /> {{ __('dashboard.forms.searching') }}
    </li>
@else
    <li role="presentation" x-show="noResults" x-cloak class="px-2 py-1.5 text-muted-foreground">{{ __('dashboard.forms.no_results') }}</li>
@endif
