{{--
    Overlapping avatars with a "+N" counter for the rest.

    <x-ui.avatar-group :people="[
        ['name' => 'Maria Ionescu'],
        ['name' => 'Alex Morgan', 'src' => '/avatars/alex.jpg'],
        …
    ]" :max="4" size="sm" />

    Each person is ['name' => …, 'src' => …]; the group is announced as a
    list of names.
--}}
@props([
    'people' => [],
    'max' => 4,
    'size' => 'sm',
])

@php
    $people = collect($people);
    $shown = $people->take($max);
    $rest = $people->count() - $shown->count();
    $counterSizes = ['xs' => 'size-5 text-4xs', 'sm' => 'size-6 text-3xs', 'md' => 'size-8 text-xs', 'lg' => 'size-10 text-sm', 'xl' => 'size-14 text-base'];
@endphp

<div role="img" aria-label="{{ $people->pluck('name')->join(', ') }}"
     {{-- Overlap small enough that centred initials stay whole. --}}
     {{ $attributes->class(['flex items-center', match ($size) {
         'xs', 'sm' => '-space-x-1',
         'md' => '-space-x-1.5',
         default => '-space-x-2.5',
     }]) }}>
    @foreach ($shown as $person)
        <x-ui.avatar :name="$person['name']" :src="$person['src'] ?? null" :$size decorative
                     class="rounded-full ring-2 ring-card" x-tooltip="{{ $person['name'] }}" />
    @endforeach

    @if ($rest > 0)
        <span aria-hidden="true" @class(['relative grid shrink-0 place-items-center rounded-full bg-subtle font-medium text-muted-foreground ring-2 ring-card', $counterSizes[$size] ?? $counterSizes['sm']])>
            +{{ $rest }}
        </span>
    @endif
</div>
