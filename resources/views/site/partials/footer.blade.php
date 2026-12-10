{{-- Subsolul: firma, serviciile, paginile, contactul și rândul cu politicile și limbile. Butonul plutitor și fereastra cu formularul scurt. --}}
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

{{-- Butonul plutitor deschide formularul scurt (site.js); fără JavaScript duce la formularul de pe pagina de contact. --}}
<a class="contact-float" href="{{ $page('contact')['url'] ?? $chrome['home'] }}#contact" data-contact-open aria-haspopup="dialog" aria-controls="contact-dialog" aria-label="{{ __('front.contact.dialog.open') }}">
    <x-site.icon name="chat-dots" :size="30" />
</a>

<dialog class="form-dialog" id="contact-dialog" aria-labelledby="contact-dialog-title" data-contact-dialog>
    <div class="form-dialog__head">
        <div class="form-dialog__intro">
            <h2 class="form-dialog__title" id="contact-dialog-title">{{ __('front.contact.dialog.title') }}</h2>
            <p class="form-dialog__lead">{{ __('front.contact.dialog.lead') }}</p>
        </div>
        <button class="form-dialog__close" type="button" data-contact-close aria-label="{{ __('front.contact.dialog.close') }}">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
        </button>
    </div>
    <x-site.contact-form quick />

    {{-- După trimitere: confirmarea, mare, în locul formularului (site.js). La închidere fereastra revine la formular. --}}
    <div class="form-dialog__done" data-contact-done aria-live="polite"
         data-title="{{ __('front.contact.dialog.done_title') }}" data-title-plain="{{ __('front.contact.dialog.done_title_plain') }}">
        <span class="form-dialog__done-icon" aria-hidden="true"><x-site.icon name="check" :size="40" /></span>
        <h2 class="form-dialog__done-title" tabindex="-1" data-contact-done-title>{{ __('front.contact.dialog.done_title_plain') }}</h2>
        <p class="form-dialog__done-text">{{ __('front.contact.dialog.done_text') }}</p>
        <x-site.button type="button" class="form-dialog__done-button" data-contact-close>{{ __('front.contact.dialog.done_close') }}</x-site.button>
    </div>
</dialog>
