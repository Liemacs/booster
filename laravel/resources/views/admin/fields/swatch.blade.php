{{--
    Imaginea unei opțiuni dintr-o alegere vizuală (App\Admin\Fields\Swatch): o culoare, o imagine sau o
    pictogramă a site-ului pe fondul ei închis, ca pe site. Fără imagine: un pătrat gol, tăiat.
    Variabile: $swatch (Swatch|null), $size ('lg' în pătrățelele de ales, 'wide' pentru desene și logo-uri,
    'sm' în butoane și în liste).
--}}
@php
    $box = match ($size ?? 'lg') {
        'sm' => 'size-7 rounded-sm',
        'wide' => 'aspect-[4/3] w-full rounded-md',
        default => 'size-14 rounded-md',
    };
@endphp

@if ($swatch === null)
    <span @class([$box, 'grid shrink-0 place-items-center border border-dashed bg-card text-muted-foreground']) aria-hidden="true">
        <x-ui.icon name="x" size="sm" />
    </span>
@elseif ($swatch->kind === 'color')
    <span @class([$box, 'block shrink-0 border border-black/10']) style="background: {{ $swatch->value }}" aria-hidden="true"></span>
@elseif ($swatch->kind === 'icon')
    <span @class([$box, 'grid shrink-0 place-items-center bg-site-tile text-white']) aria-hidden="true">
        <svg class="size-1/2" focusable="false"><use href="#site-icon-{{ $swatch->value }}" /></svg>
    </span>
@else
    <span @class([$box, 'grid shrink-0 place-items-center overflow-hidden', 'bg-site-tile' => $swatch->dark, 'border bg-white' => ! $swatch->dark]) aria-hidden="true">
        <img src="{{ $swatch->value }}" alt="" loading="lazy" decoding="async" @class(['object-contain', 'size-full p-[22%]' => $swatch->dark, 'max-h-full max-w-full p-0.5' => ! $swatch->dark])>
    </span>
@endif
