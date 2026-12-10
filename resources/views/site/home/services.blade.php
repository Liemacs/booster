{{-- Serviciile, în evantai (resources/js/site/service-cards.js). --}}
<section class="services container" id="servicii" aria-labelledby="services-title">
    <x-site.section-head id="services-title" :eyebrow="$page->text('services.eyebrow')" :title="$page->text('services.title')" :lead="$page->text('services.lead')">
        <x-site.button href="#plan">{{ $page->text('services.button') }}</x-site.button>
    </x-site.section-head>

    <ul class="services__cards" data-bounce-cards>
        {{-- Ordinea din evantai: CRM-ul închide rândul, ca în designul inițial. --}}
        @foreach ($services->sortBy(fn ($service) => [$service->tint === \App\Enums\Tint::Purple ? 1 : 0, $service->position]) as $service)
            <x-site.service-card :$service />
        @endforeach
    </ul>
</section>
