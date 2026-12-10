{{--
    O alegere vizuală (App\Admin\Fields\Field::pick): fiecare opțiune este un pătrățel cu imaginea ei (culoarea,
    pictograma, memoji-ul, desenul) și numele dedesubt. Puține opțiuni stau la vedere; multe (pictogramele) se
    deschid dintr-un buton care arată alegerea de acum. Opțiunile sunt butoane radio: tastatura și cititoarele
    de ecran le folosesc ca pe orice grup de opțiuni.
--}}
@php
    $model ??= 'state.'.$field->name;
    $options = $field->resolvedOptions();
    $current = data_get($this, $model);
    $current = $current === null || $current === '' ? null : (string) $current;
    $id = 'pick-'.substr(md5($model), 0, 10);
    $compact = count($options) > 10;
    $hint = $field->displayHint();
    $error = $errors->first($model);
    $icons = array_filter(array_map(static fn ($swatch) => $swatch?->kind === 'icon' ? $swatch->value : null, array_map(fn ($value) => $field->swatchFor((string) $value), array_keys($options))));
@endphp

@if ($icons !== [])
    @once
        {{-- Pictogramele site-ului, o singură dată pe pagină: pătrățelele le folosesc cu <use>. --}}
        {{ \App\Site\Svg::symbols(array_values($icons), 'site-icon-') }}
    @endonce
@endif

<fieldset class="min-w-0 space-y-2" @if ($compact) x-data="{ open: false, current: @js($current) }" x-on:keydown.escape.stop="open = false" @endif
          @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
    <legend class="mb-2 inline-flex items-baseline gap-1 text-sm font-medium text-foreground">
        {{ $field->displayLabel() }}
        @if ($field->required)
            <span aria-hidden="true" class="text-danger-ink">*</span>
        @else
            <span class="font-normal text-muted-foreground">({{ __('dashboard.forms.optional') }})</span>
        @endif
    </legend>

    @if ($hint)
        <x-forms.hint>{{ $hint }}</x-forms.hint>
    @endif

    @if ($compact)
        {{-- Butonul arată alegerea de acum; pătrățelele se deschid sub el. --}}
        <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-controls="{{ $id }}-options"
                class="flex h-11 w-full max-w-xs items-center gap-2.5 rounded-md border border-input bg-card ps-1.5 pe-3 text-start text-sm shadow-xs transition-[border-color,box-shadow] duration-fast hover:bg-muted focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/20 focus-visible:outline-none aria-expanded:border-ring">
            @foreach ($options as $value => $label)
                <span class="flex min-w-0 items-center gap-2.5" x-show="current === @js((string) $value)" @if ((string) $value !== $current) style="display: none" @endif>
                    @include('admin.fields.swatch', ['swatch' => $field->swatchFor((string) $value), 'size' => 'sm'])
                    <span class="truncate">{{ $label }}</span>
                </span>
            @endforeach
            <span class="flex items-center gap-2.5 text-muted-foreground" x-show="! current" @if ($current !== null) style="display: none" @endif>
                @include('admin.fields.swatch', ['swatch' => null, 'size' => 'sm'])
                {{ __('admin.pick.choose') }}
            </span>
            <x-ui.icon name="chevron-down" size="sm" class="ms-auto shrink-0 text-muted-foreground transition-transform" x-bind:class="open && 'rotate-180'" />
        </button>
    @endif

    <div id="{{ $id }}-options" role="radiogroup" aria-label="{{ $field->displayLabel() }}"
         @if ($compact) x-show="open" x-cloak @endif
         @class(['grid gap-2', 'grid-cols-[repeat(auto-fill,minmax(4.25rem,1fr))] rounded-lg border bg-card p-2 shadow-xs' => $compact, 'grid-cols-[repeat(auto-fill,minmax(4.75rem,1fr))]' => ! $compact && ! $field->wide, 'grid-cols-[repeat(auto-fill,minmax(7.5rem,1fr))]' => $field->wide])>
        @foreach (($field->required ? [] : ['' => __('admin.placeholders.none')]) + $options as $value => $label)
            <label class="group/pick relative flex min-w-0 cursor-pointer flex-col items-center gap-1.5 rounded-lg border border-transparent p-1.5 text-center transition-colors duration-fast hover:bg-muted has-checked:border-primary has-checked:bg-primary-soft/40 has-[:focus-visible]:ring-3 has-[:focus-visible]:ring-ring/25">
                <input type="radio" class="peer sr-only" name="{{ $id }}" value="{{ $value }}" wire:model="{{ $model }}"
                       @if ($compact) x-on:change="current = $event.target.value || null; open = false" @endif>
                @include('admin.fields.swatch', ['swatch' => $value === '' ? null : $field->swatchFor((string) $value), 'size' => $field->wide ? 'wide' : 'lg'])
                <span class="w-full truncate text-xs leading-4 text-muted-foreground group-has-checked/pick:font-medium group-has-checked/pick:text-foreground" x-tooltip="{{ $label }}">{{ $label }}</span>
                <span class="absolute end-1 top-1 hidden size-4 place-items-center rounded-full bg-primary text-primary-foreground peer-checked:grid" aria-hidden="true">
                    <x-ui.icon name="check" size="xs" />
                </span>
            </label>
        @endforeach
    </div>

    @if ($error)
        <x-forms.error id="{{ $id }}-error">{{ $error }}</x-forms.error>
    @endif
</fieldset>
