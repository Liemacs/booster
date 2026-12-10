{{-- Pagina unui studiu de caz; o secțiune fără text nu apare. --}}
@extends('site.layouts.app')

@section('css', 'case')
@section('body-class', 'page-cases')

@php
    use App\Site\Display;
    use App\Site\Rich;
    use App\Site\SiteUrl;

    $columns = $case->trList('numbers_columns');
    $numbers = $case->rowsOf('numbers');
@endphp

@section('content')
    <nav class="case-top container" aria-label="{{ SiteUrl::pageTitle('cases') }}">
        <a class="case-back" href="{{ SiteUrl::page('cases') }}"><x-site.icon name="arrow-left" :size="16" />{{ __('front.cases.all') }}</a>
        <span class="case-count">{{ sprintf('%02d / %02d', $number, $total) }}</span>
    </nav>

    <section class="case-hero container" aria-labelledby="case-title">
        <h1 class="case-hero__title" id="case-title">{{ Display::title($case->tr('headline') ?? $case->tr('summary')) }}</h1>
        <p class="case-hero__lead">{{ $case->tr('lead') }}</p>
        <div class="case-hero__actions">
            <x-site.button :href="$chrome['whatsapp']" external>{{ __('front.services.audit') }}</x-site.button>
            @if ($host = $case->websiteHost())
                <x-site.button variant="ghost" :href="$case->website" external>{{ __('front.cases.website', ['host' => $host]) }}</x-site.button>
            @endif
        </div>
    </section>

    @if ($figures = $case->rowsOf('figures'))
        <section class="case-figures container" aria-label="{{ __('front.cases.figures') }}" data-reveal>
            <dl class="case-figures__list">
                @foreach ($figures as $figure)
                    <div class="case-figure"><dt>{{ $figure['label'] ?? '' }}</dt><dd @class(['is-text' => $figure['is_text'] ?? false])>{{ $figure['value'] ?? '' }}</dd></div>
                @endforeach
            </dl>
        </section>
    @endif

    @if ($case->heroImage?->isReady())
        <section class="case-shot container" aria-label="{{ __('front.cases.screenshot') }}" data-reveal>
            <x-site.picture :media="$case->heroImage" :data-ve-slot="\App\Site\VisualEdit::slot($case, ['hero_image_id'])" sizes="(max-width: 1464px) calc(100vw - 64px), 1400px" :fallback="1280" />
        </section>
    @endif

    @if ($context = Rich::html($case->tr('context')))
        <section class="case-split container" aria-labelledby="case-context-title" data-reveal>
            <h2 class="case-section-title" id="case-context-title">{{ Display::title($case->tr('context_title')) }}</h2>
            <div class="case-split__text">{{ $context }}</div>
        </section>
    @endif

    @if ($work = $case->rowsOf('work'))
        <section class="case-work container" aria-labelledby="case-work-title" data-reveal>
            <h2 class="case-section-title" id="case-work-title">{{ Display::title($case->tr('work_title')) }}</h2>
            <ol class="case-work__grid">
                @foreach ($work as $item)
                    <li class="case-step">
                        <span class="case-step__nr">{{ sprintf('%02d', $loop->iteration) }}</span>
                        <h3>{{ $item['title'] ?? '' }}</h3>
                        <p>{{ $item['text'] ?? '' }}</p>
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    @if ($numbers && $columns)
        <section class="case-numbers container" aria-labelledby="case-numbers-title" data-reveal>
            <h2 class="case-section-title" id="case-numbers-title">{{ Display::title($case->tr('numbers_title')) }}</h2>
            @if ($note = $case->tr('numbers_note'))
                <p class="case-numbers__note">{{ $note }}</p>
            @endif
            <div class="case-table-wrap">
                <table class="case-table">
                    <thead><tr><th scope="col">{{ __('front.cases.indicator') }}</th>@foreach ($columns as $column)<th scope="col">{{ $column }}</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach ($numbers as $row)
                            <tr><th scope="row">{{ $row['label'] ?? '' }}</th>@foreach (array_slice(['first', 'second', 'third'], 0, count($columns)) as $cell)<td>{{ $row[$cell] ?? '' }}</td>@endforeach</tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if ($quote = $case->tr('quote'))
        <section class="case-voice container" aria-labelledby="case-voice-title" data-reveal>
            <h2 class="case-section-title" id="case-voice-title">{{ __('front.cases.voice') }}</h2>
            <div class="case-voice__card">
                <span class="case-art" style="--tilt: {{ $case->tilt }}deg" aria-hidden="true">
                    <x-site.img name="card-texture" class="case-art__sky" sizes="960px" />
                    <span class="case-art__tone"></span>
                    @if ($case->memoji)
                        <x-site.img name="creators/{{ $case->memoji->value }}" class="case-art__memoji" :data-ve-slot="\App\Site\VisualEdit::slot($case, ['memoji'])" sizes="421px" />
                    @endif
                    <span class="case-art__glow"></span>
                </span>
                <span class="case-voice__shade" aria-hidden="true"></span>
                <figure class="case-voice__panel">
                    <figcaption class="case-voice__who">
                        <span class="case-voice__avatar" aria-hidden="true">{{ $case->badge }}</span>
                        <span class="case-voice__person"><span class="case-voice__name">{{ $case->quote_author }}</span><span class="case-voice__role">{{ $case->tr('quote_role') }}</span></span>
                    </figcaption>
                    <blockquote class="case-voice__quote"><p>„{{ $quote }}”</p></blockquote>
                </figure>
            </div>
        </section>
    @endif

    @if ($next = $case->trList('next'))
        <section class="case-next container" aria-labelledby="case-next-title" data-reveal>
            <h2 class="case-section-title" id="case-next-title">{{ __('front.cases.next') }}</h2>
            <ul class="case-next__list">
                @foreach ($next as $line)
                    <li>{{ $line }}</li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($others->isNotEmpty())
        <section class="case-others container" aria-labelledby="case-others-title">
            <div class="case-others__head" data-reveal>
                <h2 class="case-section-title" id="case-others-title">{{ __('front.cases.others') }}</h2>
                <x-site.button variant="ghost" :href="SiteUrl::page('cases')">{{ __('front.cases.all') }}</x-site.button>
            </div>
            <ul class="cases-rail" data-reveal>
                @foreach ($others as $other)
                    <li><x-site.case-card :case="$other" /></li>
                @endforeach
            </ul>
        </section>
    @endif

    <x-site.cta :$page field="case_cta" id="case-cta-title" />
@endsection
