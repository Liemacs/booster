{{-- „Servicii": cuprinsul cu plăcuțe, câte un card mare pe serviciu și „Cum se leagă". --}}
@extends('site.layouts.app')

@section('css', 'services')
@section('body-class', 'page-services')

@section('content')
    <x-site.page-head id="services-page-title" class="services-hero" :eyebrow="$page->text('hero.eyebrow')" :title="$page->text('hero.title')" :lead="$page->text('hero.lead')">
        <div class="services-hero__actions">
            <x-site.button :href="$chrome['whatsapp']" external>{{ $page->text('hero.button') }}</x-site.button>
            <x-site.button variant="ghost" :href="\App\Site\SiteUrl::page('cases')">{{ $page->text('hero.link') }}</x-site.button>
        </div>
        @if ($note = $page->text('hero.note'))
            <p class="services-hero__note">{{ $note }}</p>
        @endif
    </x-site.page-head>

    <nav class="services-index container" aria-label="{{ __('front.services.index') }}" data-reveal>
        <ul class="services-index__list">
            @foreach ($services as $service)
                <x-site.service-tile :$service :number="$loop->iteration" />
            @endforeach
        </ul>
    </nav>

    <div class="services-list container">
        @foreach ($services as $service)
            <x-site.service-block :$service :number="$loop->iteration" />
        @endforeach
    </div>

    @if ($items = $page->rows('chain.items'))
        <section class="services-chain container" aria-labelledby="services-chain-title" data-reveal>
            <x-site.section-head id="services-chain-title" :eyebrow="$page->text('chain.eyebrow')" :title="$page->text('chain.title')" />
            <ol class="services-chain__list">
                @foreach ($items as $item)
                    <li @class(['services-chain__step', 'card-orange' => $loop->last])>
                        <span class="services-chain__nr">{{ sprintf('%02d', $loop->iteration) }}</span>
                        <h3>{{ $item['title'] ?? '' }}</h3>
                        <p>{{ $item['text'] ?? '' }}</p>
                    </li>
                @endforeach
            </ol>
            <div class="services-chain__actions">
                <x-site.button :href="$chrome['home'].'#plan'">{{ $page->text('chain.button') }}</x-site.button>
            </div>
        </section>
    @endif

    <x-site.cta :$page />
@endsection
