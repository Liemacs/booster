{{--
    One term and its value inside <x-data-display.description-list>.

    <x-data-display.description-item term="Status"><x-feedback.status status="active" /></x-data-display.description-item>
--}}
@aware(['layout' => 'inline'])
@props(['term'])

<div {{ $attributes->class([
    'grid gap-1 py-3 first:pt-0 last:pb-0 sm:grid-cols-[minmax(0,12rem)_1fr] sm:gap-4' => $layout === 'inline',
    'space-y-1' => $layout !== 'inline',
]) }}>
    <dt class="text-muted-foreground">{{ $term }}</dt>
    <dd class="min-w-0 break-words text-foreground">{{ $slot }}</dd>
</div>
