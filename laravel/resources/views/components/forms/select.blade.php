{{--
    Select — a real <select>, styled like the other controls. Where the
    browser supports customizable selects its list is a styled popover too
    (resources/css/components/select.css); elsewhere the native picker
    opens. Best for plain lists; searchable/multi selects are separate.

    <x-forms.select label="Country" wire:model="form.country" placeholder="Choose a country"
                    :options="['md' => 'Moldova', 'ro' => 'Romania', 'ua' => 'Ukraine']" />

    <x-forms.select label="Timezone" :options="[
        'Europe' => ['Europe/Chisinau' => 'Chișinău', 'Europe/Bucharest' => 'Bucharest'],
        'America' => ['America/New_York' => 'New York'],
    ]" />                                                  (nested arrays become <optgroup>)

    Props: label, hint, required, optional, error, options (value => label),
    placeholder (empty first option), value (initial selection without
    Livewire), size (sm | md | lg). The slot can add <option>s by hand.
--}}
@props([
    'label' => null,
    'hint' => null,
    'required' => false,
    'optional' => false,
    'error' => null,
    'options' => [],
    'placeholder' => null,
    'value' => null,
    'size' => 'md',
])

@php
    $field = \App\Dashboard\Forms\Field::for($attributes, $error);
    $heights = ['sm' => 'h-control-sm', 'md' => 'h-control-md', 'lg' => 'h-control-lg'];
    $selected = fn ($option) => $value !== null && (string) $option === (string) $value;
@endphp

<x-forms.field :$label :for="$field->id" :$hint :error="$field->error" :$required :$optional :attributes="$attributes->only('class')">
    <div class="relative">
        {{-- data-ui-select: styled list where the browser supports it (resources/css/components/select.css). --}}
        <select id="{{ $field->id }}" data-ui-select
                @if ($field->name() && ! $attributes->has('name')) name="{{ $field->name() }}" @endif
                @if ($required) required @endif
                @if ($field->error) data-invalid @endif
                {{ $attributes->except('class')->merge($field->aria((bool) $hint))->class([
                    'w-full cursor-pointer appearance-none rounded-md border border-input bg-card ps-3 pe-9 text-foreground shadow-xs',
                    'transition-[border-color,box-shadow] duration-fast',
                    'focus:border-ring focus:ring-3 focus:ring-ring/20 focus-visible:outline-none',
                    'data-invalid:border-danger data-invalid:focus:ring-danger/20',
                    'disabled:cursor-not-allowed disabled:bg-muted disabled:opacity-60',
                    $heights[$size] ?? $heights['md'],
                ]) }}>
            @if ($placeholder)
                <option value="" disabled @selected($value === null || $value === '')>{{ $placeholder }}</option>
            @endif

            @foreach ($options as $optionValue => $optionLabel)
                @if (is_array($optionLabel))
                    <optgroup label="{{ $optionValue }}">
                        @foreach ($optionLabel as $groupValue => $groupLabel)
                            <option value="{{ $groupValue }}" @selected($selected($groupValue))>{{ $groupLabel }}</option>
                        @endforeach
                    </optgroup>
                @else
                    <option value="{{ $optionValue }}" @selected($selected($optionValue))>{{ $optionLabel }}</option>
                @endif
            @endforeach

            {{ $slot }}
        </select>

        <x-ui.icon name="chevron-up-down" size="sm" class="pointer-events-none absolute end-3 top-1/2 -translate-y-1/2 text-muted-foreground" />
    </div>
</x-forms.field>
