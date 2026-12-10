{{--
    Code input — a one-time code (two-step sign-in, email check, invite).
    One real input, invisible over the slots, so the phone's code
    suggestion, paste and the numeric keypad work as usual; the slots only
    draw it: each character pops in, the caret glides along, a pasted code
    cascades in. When it is complete the code is checked — a wrong one
    turns red, shakes and drains away; a right one sweeps green and locks.

    <x-micro.code-input label="Verification code" verify="verify" wire:model="code" />
        public function verify(string $code): bool { … return true; }   // false: wrong (addError() to say why)
    <x-micro.code-input label="Invite code" :length="8" type="alphanumeric" name="invite" />

    Props
      length     slots (default 6; 6 are shown as 3 + 3)
      type       numeric (default) | alphanumeric (letters are upper-cased)
      verify     the Livewire method called with the complete code; it returns true or false
      label, hint, error   as for other fields
      disabled   nothing can be typed
    Without verify, a `code-complete` event (detail: the code) is dispatched.
--}}
@props([
    'length' => 6,
    'type' => 'numeric',
    'verify' => null,
    'label' => null,
    'hint' => null,
    'error' => null,
    'disabled' => false,
])

@php
    $field = \App\Dashboard\Forms\Field::for($attributes, $error);
    $length = max(1, min(12, (int) $length));
    $numeric = $type !== 'alphanumeric';
@endphp

<x-forms.field :$label :for="$field->id" :$hint :error="$field->error" :attributes="$attributes->only('class')">
    <div x-data="codeInput" x-modelable="value" data-length="{{ $length }}" data-type="{{ $numeric ? 'numeric' : 'alphanumeric' }}"
         @if ($verify) data-verify="{{ $verify }}" @endif
         data-text-accepted="{{ __('dashboard.micro.code_accepted') }}" data-text-rejected="{{ __('dashboard.micro.code_rejected') }}"
         x-bind:data-state="state" data-state="idle" style="--n: {{ $length }}"
         {{ $attributes->except(['class', 'id', 'name', 'autofocus']) }}
         class="code-input relative inline-flex max-w-full items-center gap-1.5 sm:gap-2 has-disabled:opacity-60 has-disabled:*:cursor-not-allowed">
        <input x-ref="input" id="{{ $field->id }}" type="text" autocomplete="one-time-code"
               inputmode="{{ $numeric ? 'numeric' : 'text' }}" @if ($numeric) pattern="[0-9]*" @endif
               maxlength="{{ $length }}" spellcheck="false" autocapitalize="characters"
               @if ($attributes->get('name')) name="{{ $attributes->get('name') }}" @endif
               @if ($attributes->has('autofocus')) autofocus @endif
               x-on:input="onInput($event)" x-on:focus="focused = true" x-on:blur="focused = false"
               x-bind:readonly="locked" @disabled($disabled)
               {{ (new \Illuminate\View\ComponentAttributeBag($field->aria((bool) $hint)))->class('absolute inset-0 z-10 size-full cursor-text opacity-0') }}>

        @for ($i = 0; $i < $length; $i++)
            @if ($length === 6 && $i === 3)
                <span aria-hidden="true" class="h-0.5 w-2 shrink-0 rounded-full bg-border"></span>
            @endif
            <span aria-hidden="true" data-slot="{{ $i }}" x-bind="slot" style="--i: {{ $i }}"
                  class="code-slot relative grid h-12 w-10 shrink-0 place-items-center overflow-hidden rounded-lg border border-input bg-card text-xl font-semibold tabular-nums shadow-xs sm:w-11">
                <span class="code-fill absolute inset-0 rounded-[inherit]"></span>
                <span class="code-char relative" x-bind="char"></span>
            </span>
        @endfor

        <span aria-hidden="true" class="code-caret pointer-events-none absolute top-1/2 h-6 w-0.5 -translate-y-1/2 rounded-full bg-foreground" x-show="caretShown" x-bind:style="caretStyle"></span>
        <span aria-hidden="true" class="code-check pointer-events-none absolute start-full top-1/2 ms-2 grid size-7 -translate-y-1/2 place-items-center rounded-full bg-success text-success-foreground">
            <x-ui.icon name="check" size="sm" />
        </span>
    </div>
</x-forms.field>
