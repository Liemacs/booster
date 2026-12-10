{{-- Cardul pătrat al unui caz, cu fotografia pe tot fondul: în lista cazurilor și la „Alte studii de caz". --}}
@props(['case'])

<article class="case-card">
    <span class="case-art" aria-hidden="true">
        <x-site.picture :media="$case->photoImage" class="case-art__shot" :data-ve-slot="\App\Site\VisualEdit::slot($case, ['photo_image_id'])" alt="" sizes="(max-width: 767px) 80vw, 440px" :fallback="640" />
    </span>
    <span class="case-card__shade" aria-hidden="true"></span>
    <div class="case-card__top">
        <p class="case-brand"><span class="case-brand__badge" aria-hidden="true">{{ $case->badge }}</span>{{ $case->label() }}</p>
        <h3 class="case-card__title"><a class="case-link" href="{{ \App\Site\SiteUrl::to($case) }}">{{ $case->tr('summary') }}</a></h3>
    </div>
    <div class="case-card__bottom">
        <p class="case-tags">{{ $case->tr('channels') }}</p>
    </div>
</article>
