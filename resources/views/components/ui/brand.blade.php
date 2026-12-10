{{--
    Brand mark: the configured logo (light/dark variants), or a monogram tile
    with the brand name when no logo is set (config('dashboard.brand')).
    Where only a square fits (:name="false", the collapsed sidebar) it shows
    the brand's mark — or the monogram — never the wide logo.

    <x-ui.brand />                       logo, or mark / monogram + name
    <x-ui.brand :name="false" />         mark only (collapsed sidebar)
    <x-ui.brand href="/" />              as a link
--}}
@props([
    'name' => true,
    'href' => null,
])

@php
    $brand = config('dashboard.brand');
    $tag = $href ? 'a' : 'div';
    $logo = $name ? ($brand['logo'] ?? null) : null;
    $mark = $brand['mark'] ?? null;
@endphp
<{{ $tag }} {{ $attributes->merge(array_filter(['href' => $href]))->merge(\App\Dashboard\Support\Navigate::attributes($href)->getAttributes())->class('inline-flex min-w-0 items-center gap-2.5') }}>
    @if ($logo)
        <img src="{{ asset($logo) }}" alt="{{ $brand['name'] }}" @class(['h-7 w-auto max-w-40 object-contain object-left', 'dark:hidden' => $brand['logo_dark'] ?? null])>
        @if ($brand['logo_dark'] ?? null)
            <img src="{{ asset($brand['logo_dark']) }}" alt="{{ $brand['name'] }}" class="hidden h-7 w-auto max-w-40 object-contain object-left dark:block">
        @endif
    @else
        @if ($mark)
            <img src="{{ asset($mark) }}" alt="" class="size-7 shrink-0 rounded-md object-contain">
        @else
            <span aria-hidden="true" class="grid size-7 shrink-0 place-items-center rounded-md bg-primary text-xs font-semibold text-primary-foreground">
                {{ \App\Dashboard\Support\Initials::from($brand['name']) }}
            </span>
        @endif
        @if ($name)
            <span class="truncate text-sm font-semibold tracking-tight text-foreground">{{ $brand['name'] }}</span>
        @else
            <span class="sr-only">{{ $brand['name'] }}</span>
        @endif
    @endif
</{{ $tag }}>
