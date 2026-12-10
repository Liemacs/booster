{{-- Cardul mare al unui serviciu, în pagina „Servicii": titlul, canalele, butoanele și „Sună cunoscut?". --}}
@props(['service', 'number'])

@php
    use App\Site\Display;
    use App\Site\SiteUrl;

    $id = 'service-'.$service->getKey();
    $case = $service->highlightedCase;
@endphp

<article class="service-block service-tint--{{ $service->tint->value }}" id="{{ $service->slug() }}" aria-labelledby="{{ $id }}" data-reveal>
    <x-site.img name="icons/{{ $service->icon->value }}" class="service-block__icon" :data-ve-slot="\App\Site\VisualEdit::slot($service, ['icon'])" :width="150" :height="150" />

    <div class="service-block__head">
        <div class="service-block__intro">
            <h2 class="service-block__title" id="{{ $id }}"><span class="service-block__tag">{{ sprintf('%02d', $number) }} · {{ $service->tr('name') }}</span> {{ Display::title($service->tr('headline')) }}</h2>
            <p class="service-block__lead">{{ $service->tr('lead') }}</p>
            <ul class="service-block__chips" aria-label="{{ __('front.services.channels') }}">
                @foreach ($service->rowsOf('formats') as $format)
                    <li>{{ $format['name'] ?? '' }}</li>
                @endforeach
            </ul>
            <div class="service-block__actions">
                <x-site.button :href="SiteUrl::to($service)">{{ __('front.services.open') }}</x-site.button>
                <x-site.case-button :$case />
            </div>
        </div>

        <div class="service-pains">
            <h3 class="service-pains__label">{{ __('front.services.pains') }}</h3>
            <ul class="service-pains__list">
                @foreach ($service->rowsOf('problems') as $row)
                    <li>{{ $row['problem'] ?? '' }}</li>
                @endforeach
            </ul>
        </div>
    </div>
</article>
