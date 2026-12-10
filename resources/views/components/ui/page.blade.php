{{--
    Page — the frame of a page's content: its width, its header, and an
    optional side column that stays in view while the page scrolls.

    <x-ui.page>                                  title and description from the navigation registry
        …content…
    </x-ui.page>

    <x-ui.page title="Ana Popescu" description="ana@example.com" width="narrow" back="/users" back-label="Users">
        <x-slot:actions><x-ui.button icon="pencil">Edit</x-ui.button></x-slot:actions>
        <x-slot:aside>…summary, help, related links…</x-slot:aside>
        …content…
    </x-ui.page>

    Props
      width        default (80rem) · wide (the whole width: dense tables, boards) · narrow (48rem: forms, reading)
      title, description, back, back-label   the page header (<x-ui.page-header>)
    Slots: actions, meta, leading (the page header's), aside (a column beside the
    content on large screens, sticky under the header; below it on small
    ones), header (replaces the page header).
--}}
@props([
    'width' => 'default',
    'title' => null,
    'description' => null,
    'back' => null,
    'backLabel' => null,
])

<x-ui.container :$width :attributes="$attributes">
    @isset($header)
        {{ $header }}
    @else
        <x-ui.page-header :$title :$description :$back :$backLabel>
            @isset($actions)
                <x-slot:actions>{{ $actions }}</x-slot:actions>
            @endisset
            @isset($meta)
                <x-slot:meta>{{ $meta }}</x-slot:meta>
            @endisset
            @isset($leading)
                <x-slot:leading>{{ $leading }}</x-slot:leading>
            @endisset
        </x-ui.page-header>
    @endisset

    @isset($aside)
        <div class="grid gap-6 @4xl/main:grid-cols-[minmax(0,1fr)_18rem] @4xl/main:gap-8">
            <div class="min-w-0">{{ $slot }}</div>
            <aside class="min-w-0 space-y-4 @4xl/main:sticky @4xl/main:top-20 @4xl/main:self-start">{{ $aside }}</aside>
        </div>
    @else
        {{ $slot }}
    @endisset
</x-ui.container>
