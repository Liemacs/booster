{{--
    Chip radio — one choice from a few, as a row of chips. The chosen chip
    swells with a little jelly wobble and its neighbours make room for it;
    the others shrink back slightly. Native radio buttons underneath: arrow
    keys move the choice (at once, as keyboard commits are), Tab enters and
    leaves the group, wire:model and forms work as for any radio.

    <x-micro.chip-radio label="Priority" wire:model.live="priority" :options="[
        'low' => 'Low',
        'normal' => 'Normal',
        'high' => ['label' => 'High', 'tone' => 'warning'],
        'urgent' => ['label' => 'Urgent', 'tone' => 'danger', 'icon' => 'alert-triangle'],
    ]" />
    <x-micro.chip-radio label="Plan" name="plan" value="pro" :options="['free' => 'Free', 'pro' => 'Pro', 'team' => ['label' => 'Team', 'disabled' => true]]" />

    Props
      label        the group's name (shown; label-hidden keeps it for screen readers only)
      options      value => label, or value => [label, icon, tone (primary | success | warning | danger | info), disabled]
      value        the choice without Livewire
      hint, error  as for other fields (the error comes from the model's key by default)
    wire:model / name go to the radios (they share one name, so the browser groups them).
--}}
@props([
    'label' => null,
    'labelHidden' => false,
    'options' => [],
    'value' => null,
    'hint' => null,
    'error' => null,
])

@php
    $field = \App\Dashboard\Forms\Field::for($attributes, $error);
    $group = $attributes->get('name') ?? $field->model ?? $field->id;
    $controls = $attributes->except(['class', 'name', 'id']);
    $tones = [
        'primary' => 'has-checked:border-primary has-checked:bg-primary has-checked:text-primary-foreground',
        'success' => 'has-checked:border-success has-checked:bg-success has-checked:text-success-foreground',
        'warning' => 'has-checked:border-warning has-checked:bg-warning has-checked:text-warning-foreground',
        'danger' => 'has-checked:border-danger has-checked:bg-danger has-checked:text-danger-foreground',
        'info' => 'has-checked:border-info has-checked:bg-info has-checked:text-info-foreground',
    ];
    $describedBy = trim(($hint ? $field->hintId() : '').' '.($field->error ? $field->errorId() : ''));
@endphp

<fieldset x-data="chipRadio" x-on:pointerdown="remember($event)" x-on:change="changed($event)"
          @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
          @if ($field->error) aria-invalid="true" @endif
          {{ $attributes->only('class')->class('chip-radio min-w-0 space-y-2') }}>
    @if ($label)
        <legend @class(['text-sm font-medium text-foreground', 'sr-only' => $labelHidden, 'mb-2' => ! $labelHidden])>{{ $label }}</legend>
    @endif

    <div class="flex flex-wrap items-center gap-1.5">
        @foreach ($options as $optionValue => $option)
            @php
                $option = is_array($option) ? $option : ['label' => $option];
                $disabled = $option['disabled'] ?? false;
                $checked = $value !== null && (string) $value === (string) $optionValue;
            @endphp
            <label data-chip @class([
                'chip-radio-option group/chip relative inline-flex h-control-sm cursor-pointer select-none items-center gap-1.5 rounded-full border border-input bg-card px-3 text-sm font-medium text-foreground',
                'hover:border-control has-checked:px-3.5 has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-ring',
                'has-disabled:cursor-not-allowed has-disabled:opacity-50',
                $tones[$option['tone'] ?? 'primary'] ?? $tones['primary'],
            ])>
                <input type="radio" name="{{ $group }}" value="{{ $optionValue }}" class="sr-only"
                       @checked($checked) @disabled($disabled) {{ $controls }}>
                @if ($option['icon'] ?? null)
                    <x-ui.icon :name="$option['icon']" size="sm" />
                @endif
                <span>{{ $option['label'] }}</span>
                <x-ui.icon name="check" size="sm" class="hidden group-has-checked/chip:block" />
            </label>
        @endforeach
    </div>

    @if ($hint)
        <x-forms.hint :id="$field->hintId()">{{ $hint }}</x-forms.hint>
    @endif
    @if ($field->error)
        <x-forms.error :id="$field->errorId()">{{ $field->error }}</x-forms.error>
    @endif
</fieldset>
