{{-- Cardul unui serviciu din evantaiul primei pagini. --}}
@props(['service'])

<li class="service-card service-card--{{ $service->tint->value }}">
    @if ($service->tint === \App\Enums\Tint::Peach)
        <span class="service-card__glow" aria-hidden="true">
            <span class="service-card__glow-fill"><span class="service-card__glow-shape"><img src="{{ Vite::asset('resources/images/card-glow.svg') }}" width="428" height="244" alt="" loading="lazy"></span></span>
        </span>
    @endif
    <x-site.img name="icons/{{ $service->icon->value }}" class="service-card__icon" :data-ve-slot="\App\Site\VisualEdit::slot($service, ['icon'])" :width="112" :height="112" />
    <span class="service-card__tag">{{ $service->tr('tag') }}</span>
    <h3 class="service-card__title"><a class="service-card__link" href="{{ \App\Site\SiteUrl::to($service) }}">{{ $service->shortName() }}</a></h3>
    <p class="service-card__text">{{ $service->tr('card_text') }}</p>
    <img class="service-card__rule" src="{{ Vite::asset('resources/images/decor/divider.svg') }}" width="290" height="1" alt="" loading="lazy">
    <ul class="service-card__list">
        @foreach ($service->trList('card_items') as $item)
            <li>{{ $item }}</li>
        @endforeach
    </ul>
</li>
