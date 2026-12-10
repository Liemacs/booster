{{--
    Slug — an address made from another field as you type: lowercase, no
    diacritics, Cyrillic in Latin letters, words joined by dashes, spelled
    as Str::slug spells it (the server has the last word on saving). It
    follows its source instantly, in the browser, until it is written by
    hand; the button inside it then makes it from the source again.

    <x-forms.slug label="Address" wire:model.live.blur="form.slug" source="form.title.en" prefix="/blog/"
                  lock="form.slugLocked" :locked="$form->slugLocked" required />

    Props
      source   the wire:model path it is made from (read from $wire as you type — no request)
      lock     a Livewire property that remembers "written by hand", so the server stops following too
      locked   written by hand already (an existing record's address): it waits for the button
      again    the button's label (default "Make the address again")
    Everything else is <x-forms.input>'s: label, hint, required, prefix, maxlength…
--}}
@props([
    'source',
    'lock' => null,
    'locked' => false,
    'again' => null,
])

@php
    $config = [
        'source' => $source,
        'model' => $attributes->wire('model')->value(),
        'lock' => $lock,
        'locked' => (bool) $locked,
    ];
@endphp

<div x-data="slugField(@js($config))" {{ $attributes->only('class') }}>
    <x-forms.input :attributes="$attributes->except('class')->merge(['autocomplete' => 'off', 'spellcheck' => 'false', 'x-on:input' => 'typed()'])">
        <x-slot:trailing>
            <span x-show="locked" x-cloak class="me-1 flex">
                <x-ui.icon-button icon="refresh" size="sm" variant="ghost" :label="$again ?? __('dashboard.forms.slug_again')" x-on:click="again()" />
            </span>
        </x-slot:trailing>
    </x-forms.input>
</div>
