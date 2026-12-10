{{-- Un articol în blog. Cel recomandat are fotografia mare și eticheta portocalie; fără text, cardul nu este link. --}}
@props(['article', 'feature' => false])

@php
    $category = $article->category;
    $linked = $article->hasPage();
    $url = $linked ? \App\Site\SiteUrl::to($article) : null;
    $minutes = __('front.blog.minutes', ['count' => $article->readingMinutes()]);
@endphp

<article @class(['post', 'post--feature' => $feature, 'post--'.($category?->tone->value ?? 'ads') => ! $feature]) data-cat="{{ $category?->getKey() }}" data-reveal>
    <div class="post__media">
        <x-site.picture :media="$article->coverImage" class="post__photo" :data-ve-slot="\App\Site\VisualEdit::slot($article, ['cover_image_id'])" alt="" :priority="$feature"
                        :sizes="$feature ? '(max-width: 1023px) calc(100vw - 64px), 700px' : '(max-width: 640px) calc(100vw - 64px), (max-width: 1023px) calc(50vw - 56px), 420px'" :fallback="960" />
        @if ($feature)
            <span class="post__label">{{ __('front.blog.featured') }}</span>
        @elseif ($category)
            <span class="post__tag">{{ $category->tr('name') }}</span>
        @endif
    </div>
    <div class="post__body">
        @if ($feature)
            <p class="post__meta">{{ $category?->tr('name') }} · {{ $minutes }} · <x-site.date :date="$article->published_at" /></p>
        @endif
        <h3 class="post__title">@if ($url)<a class="post__link" href="{{ $url }}">{{ $article->tr('title') }}</a>@else{{ $article->tr('title') }}@endif</h3>
        <p class="post__text">{{ $article->tr('excerpt') }}</p>
        @if ($feature && $url)
            <span class="post__more" aria-hidden="true">{{ __('front.blog.read') }} <x-site.icon name="arrow-up-right" :size="18" /></span>
        @elseif (! $feature)
            <p class="post__meta">{{ $minutes }} · <x-site.date :date="$article->published_at" /></p>
        @endif
    </div>
</article>
