{{--
    Chenarul punctat de la sfârșitul paginilor: titlul, textul, butonul spre WhatsApp și diezul 3D.
    Textele vin dintr-o secțiune a paginii (title, text, button).
--}}
@props(['page', 'field' => 'cta', 'id' => 'cta-title', 'reveal' => true])

@if ($title = $page->text($field.'.title'))
    <section {{ $attributes->class('cta container') }} id="contact" aria-labelledby="{{ $id }}">
        <div class="cta__box" @if ($reveal) data-reveal @endif>
            <div class="cta__copy">
                <h2 class="section-title section-title--left" id="{{ $id }}">{{ \App\Site\Display::title($title) }}</h2>
                @if ($text = $page->text($field.'.text'))
                    <p class="section-lead section-lead--left">{{ $text }}</p>
                @endif
            </div>
            <div class="cta__actions">
                <x-site.button :href="\App\Site\SiteUrl::whatsapp()" external>{{ $page->text($field.'.button') }}</x-site.button>
                <x-site.button variant="ghost" :href="\App\Site\SiteUrl::whatsapp()" external>{{ __('front.whatsapp') }}</x-site.button>
            </div>
            <x-site.img name="icons/hashtag" class="cta__hashtag" :width="147" :height="147" />
        </div>
    </section>
@endif
