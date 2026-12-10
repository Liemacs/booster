{{-- Contact: antetul cu stickere, canalele, formularul cu pașii și întrebările. --}}
@extends('site.layouts.app')

@section('css', 'contact')
@section('body-class', 'page-contact')

@php
    use App\Site\Display;

    $company = $chrome['company'];
@endphp

@section('content')
    <section class="contact-hero container" aria-labelledby="contact-title">
        <p class="eyebrow">{{ $page->text('hero.eyebrow') }}</p>
        <h1 class="contact-hero__title" id="contact-title">{{ Display::title($page->text('hero.title')) }}</h1>
        <p class="contact-hero__lead">{{ $page->text('hero.lead') }}</p>
        <div class="contact-hero__actions">
            <x-site.button :href="$chrome['whatsapp']" external>{{ $page->text('hero.button') }}</x-site.button>
            <x-site.button variant="ghost" href="#contact">{{ $page->text('hero.link') }}</x-site.button>
        </div>
        @foreach ($page->lines('hero.stickers') as $sticker)
            <x-site.sticker class="contact-hero__sticker contact-hero__sticker--{{ $loop->iteration }}">{{ $sticker }}</x-site.sticker>
        @endforeach
    </section>

    <section class="contact-channels container" aria-label="{{ __('front.contact.channels') }}">
        <x-site.channel icon="whatsapp" :icon-size="28" :href="$chrome['whatsapp']" external class="channel--whatsapp card-orange"
                        :label="$page->text('channels.whatsapp_label')" :title="__('front.whatsapp')" :text="$page->text('channels.whatsapp_text')" :cta="__('front.contact.open_whatsapp')">
            <x-site.img name="creators/wave" class="channel__memoji" :width="421" />
        </x-site.channel>
        @if ($company['phone'])
            <x-site.channel icon="phone" href="tel:{{ preg_replace('/[^\d+]/', '', $company['phone']) }}"
                            :label="__('front.contact.phone')" :title="$company['phone']" :text="$company['hours']" :cta="__('front.contact.call')" />
        @endif
        @if ($company['email'])
            <x-site.channel icon="mail" href="mailto:{{ $company['email'] }}"
                            :label="__('front.contact.email')" :title="$company['email']" :text="$page->text('channels.email_text')" :cta="__('front.contact.write')" />
        @endif
    </section>

    <section class="contact-form-section container" id="contact" aria-labelledby="contact-form-title">
        <div class="contact-intro">
            <p class="eyebrow">{{ $page->text('form.eyebrow') }}</p>
            <h2 class="section-title section-title--left" id="contact-form-title">{{ Display::title($page->text('form.title')) }}</h2>
            <p class="section-lead section-lead--left">{{ $page->text('form.lead') }}</p>
            <ol class="contact-steps">
                @foreach ($page->rows('form.steps') as $step)
                    <li>
                        <span class="contact-steps__tag">{{ __('front.step', ['number' => $loop->iteration]) }}</span>
                        <strong>{{ $step['title'] ?? '' }}</strong>
                        <span>{{ $step['text'] ?? '' }}</span>
                    </li>
                @endforeach
            </ol>
        </div>
        <x-site.contact-form :needs="$page->lines('form.needs')" :budgets="$page->lines('form.budgets')" />
    </section>

    <x-site.faq :faqs="$page->faqs" class="contact-faq" id="contact-faq-title" list-class="contact-faq__list" :eyebrow="$page->text('faq.eyebrow')" :title="$page->text('faq.title')" />
@endsection
