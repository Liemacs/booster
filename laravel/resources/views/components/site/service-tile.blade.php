{{-- Plăcuța colorată a unui serviciu: în cuprinsul paginii „Servicii" și la „Alte servicii". --}}
@props(['service', 'number' => null])

<li>
    <a class="services-index__item service-tint--{{ $service->tint->value }}" href="{{ \App\Site\SiteUrl::to($service) }}">
        <x-site.img name="icons/{{ $service->icon->value }}" class="services-index__icon" :data-ve-slot="\App\Site\VisualEdit::slot($service, ['icon'])" :width="84" :height="84" />
        <span class="services-index__tag">@if ($number){{ sprintf('%02d', $number) }} · @endif{{ $service->tr('tag') }}</span>
        <span class="services-index__name">{{ $service->tr('name') }}</span>
    </a>
</li>
