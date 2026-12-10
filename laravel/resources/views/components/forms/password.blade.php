{{--
    Password input with a show/hide toggle and an optional strength hint.

    <x-forms.password label="Password" wire:model="password" required />
    <x-forms.password label="New password" wire:model="new_password" strength autocomplete="new-password" />

    Accepts every <x-forms.input> prop. `strength` shows a four-step meter
    (weak → strong) as the user types — a hint only; validate on the server
    with Laravel's Password rule.
--}}
@props([
    'strength' => false,
])

<div x-data="passwordField"
     data-show-label="{{ __('dashboard.forms.show_password') }}"
     data-hide-label="{{ __('dashboard.forms.hide_password') }}"
     @if ($strength)
         data-strength
         data-level1="{{ __('dashboard.forms.strength.weak') }}"
         data-level2="{{ __('dashboard.forms.strength.fair') }}"
         data-level3="{{ __('dashboard.forms.strength.good') }}"
         data-level4="{{ __('dashboard.forms.strength.strong') }}"
     @endif>
    <x-forms.input type="password" :attributes="$attributes->merge(['x-ref' => 'password', 'autocomplete' => 'current-password'])">
        <x-slot:trailing>
            <button type="button" x-on:click="toggle" x-bind:aria-pressed="visible" x-bind:aria-label="toggleLabel"
                    aria-label="{{ __('dashboard.forms.show_password') }}"
                    class="me-1.5 grid size-7 shrink-0 place-items-center rounded-sm text-muted-foreground transition-colors hover:bg-subtle hover:text-foreground">
                <x-ui.icon name="eye" size="sm" x-show="hidden" />
                <x-ui.icon name="eye-off" size="sm" x-show="visible" x-cloak />
            </button>
        </x-slot:trailing>

        @if ($strength)
            <x-slot:after>
                <div class="flex items-center gap-3" x-show="level" x-cloak>
                    <div class="h-1 flex-1 overflow-hidden rounded-full bg-subtle">
                        <div x-bind:style="strengthWidth" x-bind:data-level="level"
                             class="h-full rounded-full bg-danger transition-[width,background-color] duration-base ease-out data-[level=2]:bg-warning data-[level=3]:bg-info data-[level=4]:bg-success"></div>
                    </div>
                    <span class="w-14 text-end text-xs text-muted-foreground" x-text="strengthLabel"></span>
                </div>
            </x-slot:after>
        @endif
    </x-forms.input>
</div>
