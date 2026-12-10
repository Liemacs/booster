{{-- Pagina unui serviciu. Textele lui vin din admin → Servicii; cele comune, din Pagini → Servicii. --}}
@extends('site.layouts.app')

@section('css', 'service')
@section('body-class', 'page-service')

@php
    use App\Site\Display;
    use App\Site\SiteUrl;

    $reasons = $service->rowsOf('reasons') ?: $page->rows('why.items');
@endphp

@section('content')
    <nav class="sp-path container" aria-label="{{ __('front.crumbs') }}">
        <ol>
            @foreach ($meta->breadcrumbs as $crumb)
                @if ($loop->last)
                    <li aria-current="page">{{ $crumb['label'] }}</li>
                @else
                    <li><a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a></li>
                @endif
            @endforeach
        </ol>
    </nav>

    <section class="sp-hero container" aria-labelledby="service-title">
        <div class="sp-hero__copy">
            <span class="sp-hero__tag service-tint--{{ $service->tint->value }}">{{ $service->tr('tag') }}</span>
            <h1 class="sp-hero__title" id="service-title">{{ Display::title($service->tr('headline')) }}</h1>
            <p class="sp-hero__lead">{{ $service->tr('lead') }}</p>
            <div class="sp-hero__actions">
                <x-site.button href="#contact">{{ __('front.services.audit') }}</x-site.button>
                <x-site.case-button :case="$service->highlightedCase" />
            </div>
            <ul class="sp-facts">
                @foreach ($service->trList('facts') as $fact)
                    <li>{{ $fact }}</li>
                @endforeach
            </ul>
        </div>

        <div class="sp-visual service-tint--{{ $service->tint->value }}" data-visual="{{ $service->visual->value }}" aria-hidden="true">
            <x-site.img name="icons/{{ $service->icon->value }}" class="sp-visual__icon" :data-ve-slot="\App\Site\VisualEdit::slot($service, ['icon'])" :width="188" :height="188" eager />
            <x-dynamic-component :component="'site.service-visuals.'.$service->visual->value" />
            @foreach ($service->trList('stickers') as $sticker)
                <x-site.sticker class="sp-sticker--{{ $loop->first ? 'a' : 'b' }}">{{ $sticker }}</x-site.sticker>
            @endforeach
        </div>
    </section>

    @if ($steps = $service->rowsOf('steps'))
        <section class="sp-how container" aria-labelledby="how-title">
            <div class="sp-how__intro">
                <p class="eyebrow">{{ __('front.services.how') }}</p>
                <h2 class="section-title section-title--left" id="how-title">{{ Display::title($service->tr('steps_title')) }}</h2>
                @if ($service->memoji)
                    <x-site.memoji-card :name="$service->memoji->value" :label="__('front.team')" :size="250" :data-ve-slot="\App\Site\VisualEdit::slot($service, ['memoji'])" />
                @endif
            </div>
            <div>
                <ol class="sp-how__list">
                    @foreach ($steps as $step)
                        <li>
                            <span class="sp-how__nr" aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</span>
                            <h3>{{ $step['title'] ?? '' }}</h3>
                            <p>{{ $step['text'] ?? '' }}</p>
                        </li>
                    @endforeach
                </ol>
                <div class="sp-how__action">
                    <x-site.button href="#contact">{{ __('front.menu.cta') }}</x-site.button>
                </div>
            </div>
        </section>
    @endif

    @if ($formats = $service->rowsOf('formats'))
        <section class="sp-formats container" aria-labelledby="formats-title" data-reveal>
            <x-site.section-head id="formats-title" :eyebrow="$service->tr('formats_eyebrow')" :title="$service->tr('formats_title')" :lead="$service->tr('formats_lead')" />
            <ul class="sp-formats__grid">
                @foreach ($formats as $format)
                    <li class="sp-format">
                        <x-site.icon-tile :icon="$format['icon'] ?? 'star'" :data-ve-slot="\App\Site\VisualEdit::rowSlot($format, 'icon')" />
                        <h3>{{ $format['name'] ?? '' }}</h3>
                        <p>{{ $format['text'] ?? '' }}</p>
                    </li>
                @endforeach
                <li>
                    <a class="sp-format card-orange" href="{{ $chrome['home'] }}#plan">
                        <span class="sp-format__arrow" aria-hidden="true"><x-site.icon name="arrow-up-right" /></span>
                        <h3>{{ $page->text('planner.title') }}</h3>
                        <p>{{ $page->text('planner.text') }}</p>
                    </a>
                </li>
            </ul>
        </section>
    @endif

    @if ($problems = $service->rowsOf('problems'))
        <section class="sp-solve container" aria-labelledby="solve-title" data-reveal>
            <x-site.section-head id="solve-title" :eyebrow="$page->text('solve.eyebrow')" :title="$page->text('solve.title')" />
            <ul class="sp-solve__grid">
                @foreach ($problems as $row)
                    <li class="sp-solve__card">
                        <p class="sp-solve__pain">{{ $row['problem'] ?? '' }}</p>
                        <h3>{{ $row['title'] ?? '' }}</h3>
                        <p class="sp-solve__text">{{ $row['text'] ?? '' }}</p>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($stages = $service->rowsOf('stages'))
        <section class="sp-stages container" aria-labelledby="stages-title" data-reveal>
            <x-site.section-head id="stages-title" :eyebrow="$page->text('stages.eyebrow')" :title="$page->text('stages.title')" />
            <ol class="sp-stages__list">
                @foreach ($stages as $stage)
                    <li @class(['sp-stage', 'card-orange' => $loop->last, 'card-dashed' => ! $loop->last])>
                        <div class="sp-stage__top"><span class="sp-stage__nr">{{ __('front.step', ['number' => $loop->iteration]) }}</span><span class="sp-stage__time">{{ $stage['time'] ?? '' }}</span></div>
                        <h3>{{ $stage['title'] ?? '' }}</h3>
                        <ul>
                            @foreach (Display::lines($stage['points'] ?? null) as $point)
                                <li>{{ $point }}</li>
                            @endforeach
                        </ul>
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    <section class="sp-why container" aria-labelledby="why-title" data-reveal>
        <div class="sp-why__head">
            <p class="eyebrow">{{ $page->text('why.eyebrow') }}</p>
            <h2 class="section-title section-title--left" id="why-title">{{ Display::title($page->text('why.title')) }}</h2>
        </div>
        @foreach ($reasons as $reason)
            <x-site.rule :icon="$reason['icon'] ?? null" :icon-slot="\App\Site\VisualEdit::rowSlot($reason, 'icon')" :title="$reason['title'] ?? ''" :text="$reason['text'] ?? null" />
        @endforeach
    </section>

    <section class="contact-form-section container" id="contact" aria-labelledby="service-form-title">
        <div class="contact-intro">
            <p class="eyebrow">{{ $page->text('form.eyebrow') }}</p>
            <h2 class="section-title section-title--left" id="service-form-title">{{ Display::title($page->text('form.title')) }}</h2>
            <p class="section-lead section-lead--left">{{ $page->text('form.lead') }}</p>
            <x-site.img name="creators/wave" class="sp-form__memoji" :width="250" />
        </div>
        <x-site.contact-form :$service />
    </section>

    @if ($clients->isNotEmpty())
        <section class="sp-clients container" aria-labelledby="service-clients-title" data-reveal>
            <p class="eyebrow" id="service-clients-title">{{ __('front.clients') }}</p>
            <ul class="sp-clients__list">
                @foreach ($clients as $client)
                    <x-site.client-logo :$client />
                @endforeach
            </ul>
        </section>
    @endif

    <x-site.cases-box :cases="$service->cases" id="service-cases-title" :eyebrow="SiteUrl::pageTitle('cases')" :title="__('front.cases.box')" :button="__('front.cases.all')" />

    <x-site.faq :$faqs class="sp-faq" id="service-faq-title" eyebrow="FAQ" :title="__('front.faq')" />

    <section class="sp-others container" aria-labelledby="service-others-title" data-reveal>
        <x-site.section-head id="service-others-title" :eyebrow="__('front.services.linked')" :title="__('front.services.others')" />
        <ul class="services-index__list">
            @foreach ($others as $other)
                <x-site.service-tile :service="$other" />
            @endforeach
        </ul>
    </section>
@endsection
