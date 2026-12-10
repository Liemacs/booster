{{--
    Multi-line text. Can grow with its content and count characters.

    <x-forms.textarea label="Bio" wire:model.live.blur="form.bio" maxlength="280" counter autosize />
    <x-forms.textarea label="Notes" rows="6" hint="Only visible to administrators." />

    Props: label, hint, required, optional, error, rows (3), autosize (grow
    with the text, up to max-rows), max-rows (10), counter (count / maxlength),
    value (the text without Livewire).
    `class` styles the textarea; other attributes go to it too.
--}}
@props([
    'label' => null,
    'hint' => null,
    'required' => false,
    'optional' => false,
    'error' => null,
    'rows' => 3,
    'autosize' => false,
    'maxRows' => 10,
    'counter' => false,
    'value' => null,
])

@php
    $field = \App\Dashboard\Forms\Field::for($attributes, $error);
    $interactive = $autosize || $counter;
@endphp

{{-- Always wrapped: the field shows label, hint and error only when there are any. --}}
<x-forms.field :$label :for="$field->id" :$hint :error="$field->error" :$required :$optional>
<div @if ($interactive) x-data="textArea" @if ($autosize) data-autosize data-max-rows="{{ $maxRows }}" @endif @endif class="space-y-1">
    <textarea id="{{ $field->id }}" rows="{{ $rows }}"
              @if ($field->name() && ! $attributes->has('name')) name="{{ $field->name() }}" @endif
              @if ($required) required @endif
              @if ($interactive) x-ref="input" @endif
              @if ($field->error) data-invalid @endif
              {{ $attributes->merge($field->aria((bool) $hint))->class([
                  'block w-full rounded-md border border-input bg-card px-3 py-2 text-foreground shadow-xs',
                  'placeholder:text-muted-foreground transition-[border-color,box-shadow] duration-fast',
                  'focus:border-ring focus:ring-3 focus:ring-ring/20 focus-visible:outline-none',
                  'data-invalid:border-danger data-invalid:focus:ring-danger/20',
                  'disabled:cursor-not-allowed disabled:bg-muted disabled:opacity-60',
                  $autosize ? 'resize-none overflow-hidden' : 'resize-y',
              ]) }}>{{ $value }}</textarea>

    @if ($counter)
        <p class="text-end text-xs text-muted-foreground data-[tone=near]:text-warning-ink data-[tone=full]:text-danger-ink"
           x-bind:data-tone="counterTone" x-text="counterText"></p>
    @endif
</div>
</x-forms.field>
