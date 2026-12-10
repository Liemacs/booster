{{--
    Card — a bordered surface for a group of content. Cards sit on the page
    with a border, not a shadow.

    <x-ui.card title="Team" description="People with access to this workspace.">
        <x-slot:actions><x-ui.button size="sm" variant="outline">Invite</x-ui.button></x-slot:actions>
        …
        <x-slot:footer><x-ui.button size="sm">Save</x-ui.button></x-slot:footer>
    </x-ui.card>

    <x-ui.card :padded="false" title="Recent orders"> …table or list… </x-ui.card>
    <x-ui.card href="/reports/monthly"> …the whole card is a link… </x-ui.card>

    Props
      title, description   header text (the card becomes a labelled region)
      size                 md (default) | sm (compact: drawer sections, sidebars)
      padded               false for edge-to-edge content (tables, lists); the
                           header then gets a divider
      variant              default | muted (quiet background) | ghost (no border)
      href                 makes the whole card a link
      level                heading level of the title (default 2)
    Slots: header (replaces the title block), actions, footer.
--}}
@props([
    'title' => null,
    'description' => null,
    'size' => 'md',
    'padded' => true,
    'variant' => 'default',
    'href' => null,
    'level' => 2,
])

@php
    $spacing = $size === 'sm' ? ['px-4', 'py-3', 'p-4'] : ['px-5', 'py-4', 'p-5'];
    [$padX, $padY, $pad] = $spacing;
    $headingId = $title ? 'card-'.Str::random(8) : null;
    $hasHeader = $title || $description || isset($header) || isset($actions);
    $tag = $href ? 'a' : ($title ? 'section' : 'div');
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif @if ($headingId && ! $href) aria-labelledby="{{ $headingId }}" @endif
    {{ $attributes->class([
        'block overflow-hidden rounded-lg text-card-foreground',
        'border bg-card' => $variant === 'default',
        'border bg-muted' => $variant === 'muted',
        'bg-transparent' => $variant === 'ghost',
        'transition-colors duration-fast hover:border-input hover:bg-muted/60' => $href,
    ]) }}>
    @if ($hasHeader)
        <header @class([
            'flex items-start justify-between gap-4',
            "$padX pt-4" => $padded && $size === 'md',
            "$padX pt-3" => $padded && $size === 'sm',
            "border-b $padX $padY" => ! $padded,
        ])>
            @isset($header)
                {{ $header }}
            @else
                <div class="min-w-0 space-y-0.5">
                    @if ($title)
                        <x-ui.heading :$level :size="$size === 'sm' ? 'sm' : 'md'" :id="$headingId">{{ $title }}</x-ui.heading>
                    @endif
                    @if ($description)
                        <p class="text-muted-foreground">{{ $description }}</p>
                    @endif
                </div>
            @endisset

            @isset($actions)
                <div class="flex shrink-0 items-center gap-2">{{ $actions }}</div>
            @endisset
        </header>
    @endif

    <div @class([$pad => $padded, 'pt-3' => $padded && $hasHeader])>
        {{ $slot }}
    </div>

    @isset($footer)
        <footer {{ $footer->attributes->class(['flex flex-wrap items-center justify-end gap-2 border-t bg-muted', "$padX py-3"]) }}>
            {{ $footer }}
        </footer>
    @endisset
</{{ $tag }}>
