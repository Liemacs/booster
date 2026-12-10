{{-- Blogul: filtrele pe categorii apar doar cu JavaScript (resources/js/site/blog.js). --}}
@extends('site.layouts.app')

@section('css', 'articles')
@section('body-class', 'page-blog')

@section('content')
    <x-site.page-head id="blog-title" class="blog-hero" :eyebrow="$page->text('hero.eyebrow')" :title="$page->text('hero.title')" :lead="$page->text('hero.lead')" />

    <section class="blog container" aria-labelledby="blog-list-title">
        <h2 class="sr-only" id="blog-list-title">{{ __('front.blog.list') }}</h2>

        <fieldset class="blog-filters" data-blog-filters>
            <legend class="sr-only">{{ __('front.blog.filter') }}</legend>
            <x-site.chip name="category" value="" :label="__('front.blog.all')" checked />
            @foreach ($categories as $category)
                <x-site.chip name="category" :value="$category->getKey()" :label="$category->tr('name')" />
            @endforeach
        </fieldset>
        <p class="sr-only" aria-live="polite" data-blog-count data-one="{{ __('front.blog.count_one') }}" data-many="{{ __('front.blog.count_many') }}"></p>

        <div class="blog-list">
            @foreach ($articles as $article)
                <x-site.post-card :$article :feature="$article->is_featured && $articles->onFirstPage() && $loop->first" />
            @endforeach
        </div>

        @if ($articles->hasPages())
            <nav class="blog-pages" aria-label="{{ __('front.blog.pages') }}">
                @if ($url = $articles->previousPageUrl())
                    <x-site.button variant="ghost" :href="$url" rel="prev">{{ __('front.blog.newer') }}</x-site.button>
                @endif
                @if ($url = $articles->nextPageUrl())
                    <x-site.button variant="ghost" :href="$url" rel="next">{{ __('front.blog.older') }}</x-site.button>
                @endif
            </nav>
        @endif
    </section>

    <x-site.cta :$page id="blog-cta-title" />
@endsection
