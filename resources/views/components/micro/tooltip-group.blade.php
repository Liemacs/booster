{{--
    Tooltip group — a toolbar, a row of icon buttons, a collapsed sidebar:
    once one tooltip in it has shown, the next opens at once and the label
    glides from trigger to trigger instead of popping again.

    <x-micro.tooltip-group class="flex gap-1" role="toolbar" aria-label="Formatting">
        <x-ui.icon-button icon="bold" label="Bold" />
        <x-ui.icon-button icon="italic" label="Italic" />
    </x-micro.tooltip-group>

    Any element with data-tooltip-group does the same.
--}}
<div data-tooltip-group {{ $attributes }}>{{ $slot }}</div>
