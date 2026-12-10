{{--
    Tooltip — a short label for a control, shown on hover (after a moment,
    or at once while a neighbour's was just showing) and on keyboard focus.
    Wraps its trigger; any element can also take x-tooltip="Text" directly
    (icon buttons have one built in, from their label).

    <x-micro.tooltip text="Archive"><x-ui.button variant="ghost" icon="archive" square aria-label="Archive" /></x-micro.tooltip>
    <x-micro.tooltip text="Search" shortcut="mod+k" side="bottom"><button …>…</button></x-micro.tooltip>

    Props: text, shortcut ("mod+k": ⌘K / Ctrl K), side (top | bottom | left | right; it flips when there is no room).
    Group neighbours in <x-micro.tooltip-group> so the label glides between them.
--}}
@props([
    'text',
    'shortcut' => null,
    'side' => 'top',
])

<span x-tooltip{{ $side !== 'top' ? '.'.$side : '' }}="{{ $text }}" @if ($shortcut) data-tooltip-shortcut="{{ $shortcut }}" @endif
      {{ $attributes->class('inline-flex') }}>{{ $slot }}</span>
