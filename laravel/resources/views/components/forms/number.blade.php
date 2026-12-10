{{--
    Number input with − / + steppers. min, max and step are respected by the
    steppers, the arrow keys and the browser's validation; the mouse wheel
    never changes the value by accident.

    <x-forms.number label="Seats" wire:model.live="seats" min="1" max="50" />
    <x-forms.number label="Discount" suffix="%" step="0.5" min="0" max="100" />

    Accepts every <x-forms.input> prop.
--}}
<div x-data="numberField">
    <x-forms.input type="number"
                   :attributes="$attributes->merge(['x-ref' => 'number'])->class('[&_input]:[appearance:textfield] [&_input::-webkit-inner-spin-button]:appearance-none [&_input::-webkit-outer-spin-button]:appearance-none')">
        <x-slot:trailing>
            <div class="me-1 flex shrink-0 items-center gap-0.5">
                <button type="button" x-on:click="decrement" x-bind:disabled="atMin" aria-label="{{ __('dashboard.forms.decrease') }}" tabindex="-1"
                        class="grid size-7 place-items-center rounded-sm text-muted-foreground transition-colors hover:bg-subtle hover:text-foreground disabled:pointer-events-none disabled:opacity-40">
                    <x-ui.icon name="minus" size="sm" />
                </button>
                <button type="button" x-on:click="increment" x-bind:disabled="atMax" aria-label="{{ __('dashboard.forms.increase') }}" tabindex="-1"
                        class="grid size-7 place-items-center rounded-sm text-muted-foreground transition-colors hover:bg-subtle hover:text-foreground disabled:pointer-events-none disabled:opacity-40">
                    <x-ui.icon name="plus" size="sm" />
                </button>
            </div>
        </x-slot:trailing>
    </x-forms.input>
</div>
