{{-- Cardul alb al unui studiu de caz, în cutia cu fundalul hero-ului: captura, clientul și rezultatul. --}}
@props(['case'])

<article class="case">
    <div class="case__media">
        <x-site.picture :media="$case->cardImage" class="case__shot" :data-ve-slot="\App\Site\VisualEdit::slot($case, ['card_image_id'])" alt="" sizes="(max-width: 640px) calc(100vw - 92px), (max-width: 1100px) 44vw, 420px" :fallback="640" />
    </div>
    <h3 class="case__title"><a class="case__link" href="{{ \App\Site\SiteUrl::to($case) }}">{{ $case->marketLabel() }}</a></h3>
    @if ($meta = $case->tr('card_meta'))
        <p class="case__meta">{{ $meta }}</p>
    @endif
</article>
