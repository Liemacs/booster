{{--
    List — rows of records (recent items, people, files).

    <x-data-display.list>
        <x-data-display.list-item title="Ana Popescu" description="ana@example.com" avatar="Ana Popescu" href="/users/1" meta="2 min ago" />
        <x-data-display.list-item title="Monthly report" description="PDF · 2.4 MB" icon="file-text">
            <x-slot:actions><x-ui.icon-button icon="download" label="Download" size="sm" /></x-slot:actions>
        </x-data-display.list-item>
    </x-data-display.list>

    Props: variant — lines (default: dividers) | bands (rounded rows on a quiet
    background, spaced apart).
--}}
@props(['variant' => 'lines'])

<ul role="list" {{ $attributes->class([
    'divide-y' => $variant === 'lines',
    'space-y-1.5' => $variant === 'bands',
]) }} data-variant="{{ $variant }}">
    {{ $slot }}
</ul>
