{{-- Procesul în pași, pe o pistă care se derulează (resources/js/site/step-slider.js). --}}
@php($steps = $page->rows('process.steps'))

<section class="process" id="proces" aria-labelledby="process-title">
    <x-site.section-head id="process-title" class="container" wide :eyebrow="$page->text('process.eyebrow')" :title="$page->text('process.title')" :lead="$page->text('process.lead')" />

    <div class="process__track" data-slider tabindex="0" role="group" aria-label="{{ __('front.process.label') }}">
        @foreach ($steps as $step)
            <article @class(['step', 'step--flip' => $loop->even, 'step--flip-up' => $loop->iteration === 4])>
                <span class="step__glow" aria-hidden="true"><span class="step__blob"><img src="{{ Vite::asset('resources/images/decor/step-glow.svg') }}" alt="" loading="lazy"></span></span>
                <div class="step__art" aria-hidden="true">
                    @includeIf('site.home.steps.step-'.$loop->iteration)
                </div>
                <div class="step__body">
                    <p class="step__text">{{ $step['text'] ?? '' }}</p>
                    <h3 @class(['step__title', 'spark' => $loop->iteration === 2])>{{ $step['title'] ?? '' }}</h3>
                </div>
                <p @class(['step__tag', 'step__tag--light' => $loop->odd])>{{ $step['tag'] ?? '' }}</p>
            </article>
        @endforeach
    </div>

    <div class="process__controls container">
        <x-site.button href="#plan">{{ $page->text('process.button') }}</x-site.button>
        <div class="slider-nav">
            <button class="slider-nav__btn" type="button" data-slider-prev aria-label="{{ __('front.process.previous') }}"><span aria-hidden="true">👈</span></button>
            <button class="slider-nav__btn" type="button" data-slider-next aria-label="{{ __('front.process.next') }}"><span aria-hidden="true">👉</span></button>
        </div>
    </div>
</section>
