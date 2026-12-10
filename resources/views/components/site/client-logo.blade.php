{{-- Logo-ul unui client: unul vectorial al proiectului sau o imagine încărcată în admin. --}}
@props(['client', 'hidden' => false])

@php
    $path = \App\Site\ClientLogos::path($client->logo);
    // Modul de editare: logo-ul vectorial și imaginea încărcată se schimbă din același loc.
    $editSlot = \App\Site\VisualEdit::slot($client, ['logo'], ['logo_image_id']);
@endphp

<li class="clients__item" @if ($hidden) aria-hidden="true" @endif>
    @if ($path)
        <img class="clients__logo" @if ($editSlot) data-ve-slot="{{ $editSlot }}" @endif style="--scale: {{ $client->scale }}" src="{{ Vite::asset($path) }}" width="165" height="40" alt="{{ $hidden ? '' : $client->name }}" loading="lazy" decoding="async" draggable="false">
    @elseif ($client->logoImage?->isReady())
        <x-site.picture :media="$client->logoImage" class="clients__logo" :data-ve-slot="$editSlot" style="--scale: {{ $client->scale }}" sizes="180px" :fallback="320" :alt="$hidden ? '' : $client->name" draggable="false" />
    @endif
</li>
