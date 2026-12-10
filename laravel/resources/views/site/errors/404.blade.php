{{-- 404 (sau 410): cifrele mari, cu un memoji trist în locul lui „0", mesajul și drumul înapoi. --}}
@extends('site.layouts.app')

@section('css', 'error')
@section('body-class', 'page-404')

@php
    $gone ??= false;
    $key = $gone ? 'front.gone' : 'front.not_found';
    $digits = $gone ? ['4', '1'] : ['4', '4'];
@endphp

@section('content')
    <section class="lost" aria-labelledby="lost-title">
        <span class="lost__bg" aria-hidden="true">
            <span class="lost__glow"><img src="{{ Vite::asset('resources/images/hero-glow.svg') }}" alt=""></span>
        </span>

        <div class="lost__copy container">
            <p class="lost__code" aria-hidden="true">
                <span>{{ $digits[0] }}</span>
                @if ($gone)<span>{{ $digits[1] }}</span>@endif
                <x-site.img name="creators/sad" class="lost__zero" :width="240" :height="307" eager />
                @unless ($gone)<span>{{ $digits[1] }}</span>@endunless
            </p>
            <h1 class="section-title" id="lost-title">{{ \App\Site\Display::title(__($key.'.heading')) }}</h1>
            <p class="section-lead">{{ __($key.'.text') }}</p>
            <div class="lost__actions">
                <x-site.button :href="$chrome['home'] ?? url('/')">{{ __('front.not_found.home') }}</x-site.button>
                @if ($cases = \App\Site\SiteUrl::page('cases'))
                    <x-site.button variant="ghost" :href="$cases">{{ __('front.cases.view_all') }}</x-site.button>
                @endif
            </div>
        </div>

        @foreach (__('front.not_found.stickers') as $sticker)
            <x-site.sticker class="lost__sticker lost__sticker--{{ $loop->first ? 'link' : 'moved' }}">{{ $sticker }}</x-site.sticker>
        @endforeach
    </section>
@endsection
