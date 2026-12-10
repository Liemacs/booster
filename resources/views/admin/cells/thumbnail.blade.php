{{-- Miniatura unei imagini în lista bibliotecii media; până sunt gata variantele, un loc gol. --}}
@if ($value)
    <img src="{{ $value }}" alt="" loading="lazy" class="size-12 rounded-md border bg-subtle object-contain">
@else
    <span aria-hidden="true" class="grid size-12 place-items-center rounded-md border bg-subtle text-muted-foreground">
        <x-ui.icon name="image" size="sm" />
    </span>
@endif
