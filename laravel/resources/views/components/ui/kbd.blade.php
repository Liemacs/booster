{{--
    Keyboard shortcut. `mod` is shown as ⌘ on Apple devices and Ctrl elsewhere.

    <x-ui.kbd keys="mod+k" />
    <x-ui.kbd keys="shift+enter" />
    <x-ui.kbd>Esc</x-ui.kbd>
--}}
@props([
    'keys' => null,
])

@php
    $names = ['shift' => '⇧', 'enter' => '↵', 'alt' => 'Alt', 'esc' => 'Esc', 'up' => '↑', 'down' => '↓', 'left' => '←', 'right' => '→', 'tab' => 'Tab'];
    $parts = $keys ? explode('+', strtolower($keys)) : [];
@endphp

<kbd {{ $attributes->class('inline-flex items-center gap-0.5 font-sans text-xs text-muted-foreground') }}>
    @forelse ($parts as $key)
        <span @class(['inline-grid h-5 min-w-5 place-items-center rounded-xs border bg-muted px-1 leading-none', 'font-medium' => strlen($key) === 1])
              @if ($key === 'mod') x-data="platformKey" @endif>{{ $key === 'mod' ? 'Ctrl' : ($names[$key] ?? strtoupper($key)) }}</span>
    @empty
        <span class="inline-grid h-5 min-w-5 place-items-center rounded-xs border bg-muted px-1 leading-none">{{ $slot }}</span>
    @endforelse
</kbd>
