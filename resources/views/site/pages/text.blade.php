{{-- O pagină de text (confidențialitate, cookie-uri): antetul și textul din admin, curățat la salvare. --}}
@extends('site.layouts.app')

@section('css', 'text')
@section('body-class', 'page-text')

@section('content')
    <x-site.page-head id="text-title" :eyebrow="$page->text('hero.eyebrow')" :title="$page->text('hero.title') ?? $page->tr('title')" :lead="$page->text('hero.lead')" />

    <div class="text-page container">
        {{ \App\Site\Rich::html($page->text('body.text')) }}
        @yield('after-text')
    </div>
@endsection
