{{--
    Buttons joined into one control (shared border, inner corners squared).
    Works best with outline or secondary buttons.

    <x-ui.button-group aria-label="Text alignment">
        <x-ui.button variant="outline">Day</x-ui.button>
        <x-ui.button variant="outline">Week</x-ui.button>
    </x-ui.button-group>
--}}
<div role="group" {{ $attributes->class([
    'isolate inline-flex',
    '*:rounded-none *:shadow-none *:focus-visible:z-10',
    '[&>*:first-child]:rounded-s-md [&>*:last-child]:rounded-e-md [&>*:not(:first-child)]:-ms-px',
]) }}>
    {{ $slot }}
</div>
