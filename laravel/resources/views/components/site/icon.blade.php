{{-- O pictogramă din sprite-ul paginii (App\Site\Svg), colorată cu currentColor. --}}
@props(['name', 'size' => 24])
<svg {{ $attributes->merge(['width' => $size, 'height' => $size, 'aria-hidden' => 'true', 'focusable' => 'false']) }}><use href="#{{ \App\Site\Svg::use($name) }}"/></svg>
