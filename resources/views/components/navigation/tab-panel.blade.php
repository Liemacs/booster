{{--
    Tab panel — the content of one tab, inside <x-navigation.tabs>.

    <x-navigation.tab-panel name="activity">…</x-navigation.tab-panel>

    Hidden panels stay in the page (their state is kept); with Livewire you
    can also render only the selected one with @if ($tab === 'activity').
--}}
@aware(['tabs' => [], 'selected' => null])
@props(['name'])

@php($initial = $selected ?? array_key_first($tabs))

<div role="tabpanel" data-panel="{{ $name }}" x-bind="panel" tabindex="0"
     @if ((string) $name !== (string) $initial) x-cloak @endif
     x-transition:enter="transition-opacity duration-base ease-out" x-transition:enter-start="opacity-0"
     {{ $attributes->class('rounded-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring') }}>
    {{ $slot }}
</div>
