{{-- „Studii de caz": cazul recomandat pe tot rândul, apoi cazurile pe grupuri. --}}
@extends('site.layouts.app')

@section('css', 'cases')
@section('body-class', 'page-cases')

@section('content')
    <x-site.page-head id="cases-page-title" :title="$page->text('hero.title')" :lead="$page->text('hero.lead')" />

    @if ($featured)
        <section class="cases-featured container" aria-label="{{ __('front.cases.featured') }}">
            <article class="case-feature" data-reveal>
                <span class="case-art case-art--wide" aria-hidden="true">
                    <x-site.picture :media="$featured->heroImage" class="case-art__shot" :data-ve-slot="\App\Site\VisualEdit::slot($featured, ['hero_image_id'])" alt="" sizes="(max-width: 1464px) calc(100vw - 64px), 1400px" :fallback="1280" priority />
                </span>
                <span class="case-feature__shade" aria-hidden="true"></span>
                <span class="case-feature__top-shade" aria-hidden="true"></span>
                <div class="case-feature__top">
                    <p class="case-brand"><span class="case-brand__badge case-brand__badge--large" aria-hidden="true">{{ $featured->badge }}</span>{{ $featured->tr('feature_label') ?? $featured->label() }}</p>
                    <span class="case-more case-more--top" aria-hidden="true">{{ __('front.cases.read') }} <x-site.icon name="arrow-up-right" :size="16" /></span>
                </div>
                <div class="case-feature__bottom">
                    <div class="case-feature__copy">
                        <p class="case-kicker">{{ $featured->tr('channels') }}</p>
                        <h2 class="case-feature__title"><a class="case-link" href="{{ \App\Site\SiteUrl::to($featured) }}">{{ $featured->tr('summary') }}</a></h2>
                    </div>
                    <dl class="case-stats case-stats--large">
                        @foreach ($featured->rowsOf('feature_stats') as $stat)
                            <div><dt>{{ $stat['label'] ?? '' }}</dt><dd>{{ $stat['value'] ?? '' }}</dd></div>
                        @endforeach
                    </dl>
                </div>
            </article>
        </section>
    @endif

    @foreach ($groups as $name => $cases)
        <section class="cases-group" aria-labelledby="group-{{ $loop->iteration }}">
            <div class="container">
                <h2 class="cases-group__title" id="group-{{ $loop->iteration }}" data-reveal>{{ $name }}</h2>
                <ul class="cases-rail" data-reveal>
                    @foreach ($cases as $case)
                        <li><x-site.case-card :$case /></li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endforeach

    <x-site.cta :$page id="cases-cta-title" />
@endsection
