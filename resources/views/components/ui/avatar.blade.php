{{--
    Avatar — a photo, or the person's initials on a tint of their own hue
    (the same person always gets the same colour). If the photo fails to
    load, the initials underneath stay visible.

    <x-ui.avatar name="Maria Ionescu" />
    <x-ui.avatar name="Alex Morgan" src="/avatars/alex.jpg" size="lg" status="online" />
    <x-ui.avatar name="Acme Cloud" shape="square" />
    <x-ui.avatar name="Alex Morgan" decorative />   next to the visible name

    Props
      name        used for initials, colour and the accessible name
      src         photo URL (optional)
      size        xs 20 · sm 24 · md 32 · lg 40 · xl 56 (px)
      shape       circle | square (organisations, workspaces)
      status      online | busy | away | offline (dot in the corner)
      decorative  hide from assistive technology (the name is already shown)
--}}
@props([
    'name' => '',
    'src' => null,
    'size' => 'md',
    'shape' => 'circle',
    'status' => null,
    'decorative' => false,
])

@php
    $sizes = [
        'xs' => ['size-5', 'text-4xs', 'size-1.5'],
        'sm' => ['size-6', 'text-3xs', 'size-2'],
        'md' => ['size-8', 'text-xs', 'size-2.5'],
        'lg' => ['size-10', 'text-sm', 'size-3'],
        'xl' => ['size-14', 'text-lg', 'size-3.5'],
    ];
    [$box, $text, $dot] = $sizes[$size] ?? $sizes['md'];

    $statuses = [
        'online' => ['bg-success', __('dashboard.presence.online')],
        'busy' => ['bg-danger', __('dashboard.presence.busy')],
        'away' => ['bg-warning', __('dashboard.presence.away')],
        'offline' => ['bg-muted-foreground', __('dashboard.presence.offline')],
    ];
    [$statusColor, $statusLabel] = $statuses[$status] ?? [null, null];

    $label = $statusLabel ? "$name ($statusLabel)" : $name;
    $hue = crc32(mb_strtolower(trim($name))) % 360;
    $radius = $shape === 'square' ? 'rounded-md' : 'rounded-full';
@endphp

<span @if ($decorative) aria-hidden="true" @else role="img" aria-label="{{ $label }}" @endif
      {{ $attributes->class(['relative inline-flex shrink-0', $box]) }}>
    <span style="--avatar-hue: {{ $hue }}"
          @class(['avatar-tint grid size-full select-none place-items-center overflow-hidden font-semibold', $radius, $text])>
        {{ \App\Dashboard\Support\Initials::from($name) }}
        @if ($src)
            <img src="{{ $src }}" alt="" loading="lazy" x-data="imageFallback" @class(['absolute inset-0 size-full object-cover', $radius])>
        @endif
    </span>

    @if ($statusColor)
        <span @class(['absolute bottom-0 end-0 rounded-full ring-2 ring-card', $dot, $statusColor])></span>
    @endif
</span>
