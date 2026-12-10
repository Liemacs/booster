{{--
    The button that opens a dropdown or a popover (see App\Dashboard\Support\Trigger).
    Either the author's `trigger` slot, bound in place, or a button built from props.
--}}
@php
    $bound = $trigger ? \App\Dashboard\Support\Trigger::bind($trigger) : null;
    // The root's attributes (class, disabled, href…) belong to the root, not to this button.
    $attributes = new \Illuminate\View\ComponentAttributeBag;
@endphp

@if ($bound)
    {{ $bound }}
@elseif ($trigger)
    <button type="button" x-bind="trigger" class="inline-flex rounded-md">{{ $trigger }}</button>
@elseif ($iconOnly)
    <x-ui.icon-button x-bind="trigger" :icon="$icon" :label="$label" :variant="$variant" :size="$size" />
@else
    <x-ui.button x-bind="trigger" :icon="$icon" :icon-trailing="$iconTrailing" :variant="$variant" :size="$size">{{ $label }}</x-ui.button>
@endif
