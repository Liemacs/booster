{{--
    O imagine din biblioteca media: AVIF și WebP cu rezervă JPEG / PNG, la
    lățimile generate, cu dimensiunile scrise (fără salturi de layout).
    Se încarcă abia când se apropie de ecran; imaginea principală a paginii
    (`priority`) se încarcă prima.
--}}
@props([
    'media' => null,
    'sizes' => '100vw',
    'priority' => false,
    'alt' => null,
    'fallback' => 960,
])

@if ($media?->isReady())
    @php($fallbackFormat = $media->fallbackFormat())
    <picture>
        @foreach (['avif', 'webp'] as $format)
            @if (($srcset = $media->srcset($format)) !== '')
                <source type="image/{{ $format }}" srcset="{{ $srcset }}" sizes="{{ $sizes }}">
            @endif
        @endforeach
        <img {{ $attributes }}
             src="{{ $media->fallbackUrl($fallback) }}"
             srcset="{{ $media->srcset($fallbackFormat) }}"
             sizes="{{ $sizes }}"
             width="{{ $media->width }}"
             height="{{ $media->height }}"
             alt="{{ $alt ?? $media->tr('alt', fallback: true) ?? '' }}"
             decoding="async"
             @if ($priority) fetchpriority="high" @else loading="lazy" @endif>
    </picture>
@endif
