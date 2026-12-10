{{--
    O imagine fixă a site-ului (config/site-images.php): AVIF și WebP cu rezervă PNG, cu dimensiunile scrise.
    Se încarcă abia când se apropie de ecran, dacă nu e `eager`.
--}}
@props(['name', 'width' => null, 'height' => null, 'sizes' => null, 'alt' => '', 'eager' => false])

@php
    $image = \App\Site\StaticImage::find($name);
    $sizes ??= $width !== null ? $width.'px' : '100vw';
    $w = $width ?? $image->width;
    $h = $height ?? (int) round($image->height * $w / $image->width);
@endphp

<picture>
    <source type="image/avif" srcset="{{ $image->srcset('avif') }}" sizes="{{ $sizes }}">
    <source type="image/webp" srcset="{{ $image->srcset('webp') }}" sizes="{{ $sizes }}">
    <img {{ $attributes }} src="{{ $image->fallback() }}" width="{{ $w }}" height="{{ $h }}" alt="{{ $alt }}" decoding="async"@unless ($eager) loading="lazy"@endunless>
</picture>
