{{-- Subsolul: firma, serviciile, paginile, contactul și rândul cu politicile și limbile. Butonul plutitor WhatsApp. --}}
@php
    $company = $chrome['company'];
    $page = static fn (string $key): ?array => collect($chrome['menu'])->firstWhere('key', $key);
    $agency = array_filter([$page('cases'), ['label' => __('front.footer.process'), 'url' => $chrome['home'].'#proces'], $page('articles'), $page('contact')]);
@endphp

<footer class="site-footer">
    <div class="site-footer__inner">
        <div class="site-footer__grid">
            <div class="site-footer__brand">
                <img class="site-footer__logo" src="{{ Vite::asset('resources/images/logo-booster.svg') }}" width="152" height="33" alt="{{ $company['name'] }}" loading="lazy">
                <p>{{ $company['about'] }}</p>
            </div>
            <nav class="site-footer__col" aria-labelledby="footer-services">
                <h2 id="footer-services">{{ __('front.footer.services') }}</h2>
                @foreach ($chrome['services'] as $link)
                    <a href="{{ $link['url'] }}">{{ $link['label'] }}</a>
                @endforeach
            </nav>
            <nav class="site-footer__col" aria-labelledby="footer-agency">
                <h2 id="footer-agency">{{ __('front.footer.agency') }}</h2>
                @foreach ($agency as $link)
                    <a href="{{ $link['url'] }}">{{ $link['label'] }}</a>
                @endforeach
            </nav>
            <div class="site-footer__col">
                <h2>{{ __('front.footer.contact') }}</h2>
                @if ($company['phone'])
                    <a href="tel:{{ preg_replace('/[^\d+]/', '', $company['phone']) }}">{{ $company['phone'] }}</a>
                @endif
                @if ($company['email'])
                    <a href="mailto:{{ $company['email'] }}">{{ $company['email'] }}</a>
                @endif
                <span>{{ $company['address'] }}</span>
            </div>
        </div>
        <div class="site-footer__bottom">
            <p>© {{ date('Y') }} {{ implode(' · ', array_filter([$company['name'], $company['legalName']])) }}</p>
            <div class="site-footer__legal">
                @forelse ($chrome['policies'] as $link)
                    <a href="{{ $link['url'] }}">{{ $link['label'] }}</a>
                @empty
                    <a href="#contact">{{ __('front.footer.privacy') }}</a>
                @endforelse
                @foreach ($chrome['languages'] as $language)
                    <a href="{{ $language['url'] ?? '#top' }}" @if ($language['current']) aria-current="true" @else lang="{{ $language['code'] }}" @endif>{{ mb_strtoupper($language['code']) }}</a>
                @endforeach
            </div>
        </div>
    </div>
</footer>

<a class="whatsapp-float" href="{{ $chrome['whatsapp'] }}" target="_blank" rel="noopener" aria-label="{{ __('front.whatsapp_write') }}">
    <x-site.icon name="whatsapp" :size="32" />
</a>
