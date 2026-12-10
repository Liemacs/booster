{{--
    Shared body of <x-forms.checkbox-group> and <x-forms.radio-group>
    ($type = checkbox | radio). A <fieldset> whose <legend> names the
    group; hint and error are linked with aria-describedby; the group's
    wire:model is forwarded to every option.
--}}
@use('App\Dashboard\Forms\Field')

@php
    $model = Field::model($attributes);
    $groupId = 'group-'.Str::slug(str_replace(['.', '_'], '-', $model ?? Str::random(6)));
    $error ??= Field::errorFor($model);
    // Every option gets the group's binding: its wire:model, or its name (checkboxes post a list).
    $forward = $attributes->whereStartsWith('wire:model');
    if ($attributes->has('name')) {
        $forward = $forward->merge(['name' => $attributes->get('name').($type === 'checkbox' ? '[]' : '')]);
    }
    $grid = [2 => 'sm:grid-cols-2', 3 => 'sm:grid-cols-3'][$columns] ?? '';
    $describedBy = trim(($hint ? $groupId.'-hint' : '').' '.($error ? $groupId.'-error' : ''));
@endphp

<fieldset @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
          @if ($type === 'radio') role="radiogroup" @if ($required) aria-required="true" @endif @endif
          {{ $attributes->whereDoesntStartWith('wire:model')->except('name')->class('min-w-0') }}>
    @if ($label)
        <legend class="mb-2 text-sm font-medium text-foreground">
            {{ $label }}
            @if ($required)
                <span aria-hidden="true" class="text-danger-ink">*</span>
            @endif
        </legend>
    @endif

    @if ($hint)
        <x-forms.hint :id="$groupId.'-hint'" class="-mt-1 mb-2">{{ $hint }}</x-forms.hint>
    @endif

    <div @class(['grid', $variant === 'card' ? 'gap-3' : 'gap-2.5', $grid])>
        @foreach ($options as $value => $option)
            @php($option = is_array($option) ? $option : ['label' => $option])
            <x-dynamic-component :component="'forms.'.$type"
                                 :attributes="$forward->merge(['value' => $value, 'disabled' => $option['disabled'] ?? false])"
                                 :label="$option['label']"
                                 :description="$option['description'] ?? null"
                                 :reason="$option['reason'] ?? null"
                                 :$variant />
        @endforeach

        {{ $slot }}
    </div>

    @if ($error)
        <x-forms.error :id="$groupId.'-error'" class="mt-2">{{ $error }}</x-forms.error>
    @endif
</fieldset>
