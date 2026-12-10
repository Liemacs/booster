{{--
    Description list — pairs of term and value (the details of a record).

    <x-data-display.description-list :items="[
        'Email' => 'ana@example.com',
        'Role' => 'Administrator',
        'Joined' => '12 March 2024',
    ]" />

    <x-data-display.description-list layout="grid">
        <x-data-display.description-item term="Status"><x-feedback.status status="active" /></x-data-display.description-item>
        …
    </x-data-display.description-list>

    Props
      items    term => value (plain text); or use description-item children for rich values
      layout   inline (default: term beside value from tablets up) | stacked | grid (2–3 columns)
      divided  lines between the rows (inline layout, default true)
--}}
@props([
    'items' => [],
    'layout' => 'inline',
    'divided' => true,
])

<dl {{ $attributes->class([
    'text-sm',
    'divide-y' => $layout === 'inline' && $divided,
    'space-y-4' => $layout === 'stacked',
    'grid gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-3' => $layout === 'grid',
]) }} data-layout="{{ $layout }}">
    @foreach ($items as $term => $value)
        <x-data-display.description-item :$term>{{ $value }}</x-data-display.description-item>
    @endforeach
    {{ $slot }}
</dl>
