{{--
    Antetul: logoul, paginile, limba și butonul. Sub 1200 px navigația intră în meniul burger; pe telefon îl
    completează butonul din antet, care acolo e ascuns (resources/js/site/site-menu.js).
--}}
<header class="site-header">
    <a class="site-header__logo" href="{{ $chrome['home'] }}" aria-label="{{ __('front.menu.home', ['name' => $chrome['company']['name']]) }}">
        <img src="{{ Vite::asset('resources/images/logo-booster.svg') }}" width="152" height="33" alt="">
    </a>

    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-menu" aria-label="{{ __('front.menu.toggle') }}">
        <span class="nav-toggle__bar" aria-hidden="true"></span>
    </button>

    <div class="site-menu" id="site-menu">
        <nav class="site-nav" aria-label="{{ __('front.menu.label') }}">
            @foreach ($chrome['menu'] as $item)
                <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif>{{ $item['label'] }}</a>
            @endforeach
        </nav>
        <x-site.button href="#contact" class="site-menu__cta">{{ __('front.menu.cta') }}</x-site.button>
    </div>

    <div class="site-header__end">
        <details class="lang-menu" data-lang-menu>
            <summary class="lang-menu__toggle" aria-label="{{ __('front.language.current', ['language' => \App\Support\Locales::name(app()->getLocale())]) }}">
                <x-site.icon name="translate" :size="20" class="lang-menu__icon" />
                <span aria-hidden="true">{{ mb_strtoupper(app()->getLocale()) }}</span>
                <x-site.icon name="chevron" :size="14" class="lang-menu__chevron" />
            </summary>
            <ul class="lang-menu__list">
                @foreach ($chrome['languages'] as $language)
                    <li>
                        <a href="{{ $language['url'] ?? '#top' }}" hreflang="{{ $language['code'] }}" @if ($language['current']) aria-current="true" @else lang="{{ $language['code'] }}" @endif>{{ $language['name'] }}
                            @if ($language['current'])
                                <x-site.icon name="check" :size="18" class="lang-menu__check" />
                            @else
                                <span class="lang-menu__code" aria-hidden="true">{{ mb_strtoupper($language['code']) }}</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </details>

        <x-site.button href="#contact" class="btn--cta" label-class="btn__text">{{ __('front.menu.cta') }}</x-site.button>
    </div>
</header>
