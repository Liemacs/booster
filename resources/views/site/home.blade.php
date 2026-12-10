{{-- Prima pagină: fiecare secțiune e un fișier din site/home. --}}
@extends('site.layouts.app')

@section('css', 'home')

@section('content')
    @include('site.home.hero')
    @include('site.home.clients')
    @include('site.home.services')
    @include('site.home.process')
    @include('site.home.stats')
    @include('site.home.planner')
    @includeWhen($page->value('system.visible'), 'site.home.system')
    @include('site.home.dashboard')
    @include('site.home.rules')

    <x-site.cases-box :cases="$boxCases" anchor="cazuri" :eyebrow="$page->text('cases.eyebrow')" :title="$page->text('cases.title')" :button="$page->text('cases.button')" />

    <x-site.faq :faqs="$page->faqs" class="faq" anchor="faq" :eyebrow="$page->text('faq.eyebrow')" :title="$page->text('faq.title')" :columns="2" />

    <x-site.cta :$page :reveal="false" />
@endsection
