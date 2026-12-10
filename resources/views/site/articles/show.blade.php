{{-- Un articol: coperta, cuprinsul alături, textul, cazul din proiecte, lista de verificare, încheierea. --}}
@extends('site.layouts.app')

@section('css', 'articles')
@section('body-class', 'page-blog page-article')

@php
    use App\Site\Rich;
    use App\Site\SiteUrl;

    $category = $article->category;
    $case = $article->caseStudy?->is_published ? $article->caseStudy : null;
    $checklist = $article->trList('checklist');
@endphp

@section('content')
    <nav class="article-top container" aria-label="{{ SiteUrl::pageTitle('articles') }}">
        <a class="article-back" href="{{ SiteUrl::page('articles') }}"><x-site.icon name="arrow-left" :size="16" />{{ __('front.blog.all_articles') }}</a>
        <span>{{ implode(' · ', array_filter([$category?->tr('name'), __('front.blog.minutes', ['count' => $article->readingMinutes()])])) }}</span>
    </nav>

    <article class="article" aria-labelledby="article-title">
        <header class="article-hero container">
            @if ($category)
                <span class="post__tag">{{ $category->tr('name') }}</span>
            @endif
            <h1 class="article-hero__title" id="article-title">{{ $article->tr('title') }}</h1>
            <p class="article-hero__lead">{{ $article->tr('excerpt') }}</p>
        </header>

        @if ($article->coverImage?->isReady())
            <figure class="article-cover container">
                <x-site.picture :media="$article->coverImage" class="article-cover__photo" :data-ve-slot="\App\Site\VisualEdit::slot($article, ['cover_image_id'])" sizes="(max-width: 1464px) calc(100vw - 64px), 1400px" :fallback="1280" priority />
            </figure>
        @endif

        <div class="article-layout container">
            @if ($body->items)
                <nav class="article-toc" aria-labelledby="article-toc-title">
                    <p class="article-toc__title" id="article-toc-title">{{ __('front.blog.toc') }}</p>
                    <ol>
                        @foreach ($body->items as $item)
                            <li><a href="#{{ $item['id'] }}">{{ $item['label'] }}</a></li>
                        @endforeach
                    </ol>
                </nav>
            @endif

            <div class="article-body">
                {{ $body->html }}

                @if ($case && ($text = $article->tr('case_text')))
                    <aside class="article-case" aria-labelledby="article-case-title">
                        <p class="article-case__label">{{ __('front.blog.from_projects') }}</p>
                        <p class="article-case__title" id="article-case-title">{{ $article->tr('case_title') ?? $case->marketLabel() }}</p>
                        <p>{{ $text }}</p>
                        <dl class="article-case__stats">
                            @foreach ($article->rowsOf('case_stats') as $stat)
                                <div><dt>{{ $stat['label'] ?? '' }}</dt><dd>{{ $stat['value'] ?? '' }}</dd></div>
                            @endforeach
                        </dl>
                        <a class="article-case__link" href="{{ SiteUrl::to($case) }}">{{ __('front.cases.read') }} <x-site.icon name="arrow-up-right" :size="18" /></a>
                    </aside>
                @endif

                @if ($checklist)
                    <section class="article-check" aria-labelledby="article-check-title">
                        <h2 class="article-check__title" id="article-check-title">{{ $article->tr('checklist_title') }}</h2>
                        <ol>
                            @foreach ($checklist as $point)
                                <li>{{ $point }}</li>
                            @endforeach
                        </ol>
                    </section>
                @endif

                {{ Rich::html($article->tr('closing')) }}
            </div>
        </div>
    </article>

    @if ($more->isNotEmpty())
        <section class="article-more container" aria-labelledby="article-more-title">
            <div class="article-more__head">
                <h2 class="article-more__title" id="article-more-title">{{ __('front.blog.more') }}</h2>
                <x-site.button variant="ghost" :href="SiteUrl::page('articles')">{{ __('front.blog.all_articles') }}</x-site.button>
            </div>
            <div class="blog-list">
                @foreach ($more as $item)
                    <x-site.post-card :article="$item" />
                @endforeach
            </div>
        </section>
    @endif

    <x-site.cta :$page field="article_cta" id="article-cta-title" />
@endsection
